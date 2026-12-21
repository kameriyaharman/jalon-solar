<?php

/**
 * Warranty registration workflow — the heart of the system.
 *
 *  Installer / dealer app:  S.N. lookup → form (page 1) → check → mandatory checklist (5 × Yes)
 *                           → installation video (≥ 60 s, resumable upload) → submit  ⇒ status "pending"
 *  CRM verifier:            watch full video → Verify OK  ⇒ "verified" (+ warranty dates, PDF card, WhatsApp)
 *                                            → Invalid    ⇒ "invalid"  (+ reason, WhatsApp, optional resubmit)
 *  Installer:               resubmit video (if allowed) ⇒ back to "pending"
 */
final class Warranty
{
    public const CHECKS = [
        'chk_acdb' => ['ACDB box installed?', 'ACDB बॉक्स लगा हुआ है?'],
        'chk_dcdb' => ['DCDB box installed?', 'DCDB बॉक्स लगा हुआ है?'],
        'chk_protector' => ['Voltage protector or stabilizer installed?', 'वोल्टेज प्रोटेक्टर या स्टेबलाइज़र लगा हुआ है?'],
        'chk_dc_mcb' => ['DC MCB installed on battery?', 'बैटरी पर DC MCB लगा हुआ है?'],
        'chk_earthing' => ['Earthing kit installed?', 'अर्थिंग किट लगा हुआ है?'],
    ];

    public static function normalizeSerial(string $sn): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($sn)));
    }

    public const DEFAULT_SN_RULES = 'JSEHBD1248:60, JSEHBD6548:60, JSEHBD5524:60, JSEHDD5524:60, JSEHBD4224:60, JSEHBD3324:60, JSEHBD2512:60, JSEHBDIP6048:60, JSEHDDIP6048:60, JSEHBDP1248:60, JSEHBDP6548:60, JSEINV1248:24, JSEINV6548:24, JSEINV5524:24, JSEINV4224:24, JSEINV3324:24, JSEINV2512:24, JSEINVP6548:24, JSEINVP1248:24, JSEINVIP6048:24, JSESD10:12, JSESD15:12, JSESD25:12, JSESD30:12, JSESD40:12, JSESD50:12, JSESD100:12';
    /** Earlier defaults — migrate replaces these with the current list. */
    public const OLD_SN_RULES = ['JSEHBD1248:60,JSEHBD6548:60,JSEHBD5524:60,JSEHDD5524:60,JSEHBD4224:60,JSEHBD3324:60,JSEHBD2512:60,JSEHBDIP6048:60,JSEHBDP1248:60,JSEHBDP6548:60,JSEINV1248:24,JSEINV6548:24,JSEINV5524:24,JSEINV4224:24,JSEINV3324:24,JSEINV2512:24,JSEINVP6548:24,JSEINVP1248:24,JSEINVIP6048:24,JSESD10:12,JSESD15:12,JSESD25:12,JSESD30:12,JSESD40:12,JSESD50:12,JSESD100:12', 'JSEHBD:60,JSEINV:24,JSESD:12', 'JSEHBD1248:60,JSEHBD6548:60,JSEHBD5524:60,JSEHDD5524:60,JSEHBD4224:60,JSEHBD3324:60,JSEHBD2512:60,JSEHBDIP6048:60,JSEINV1248:24,JSEINV6548:24,JSEINV5524:24,JSEINV4224:24,JSEINV3324:24,JSEINV2512:24,JSEINVP6548:24,JSEINVP1248:24,JSEINVIP6048:24,JSESD10:12,JSESD15:12,JSESD25:12,JSESD40:12,JSESD50:12,JSESD100:12', 'JSEHBD1248:60,JSEHBD6548:60,JSEHBD5524:60,JSEHDD5524:60,JSEHBD4224:60,JSEHBD3324:60,JSEHBD2512:60,JSEINV1248:24,JSEINV6548:24,JSEINV5524:24,JSEINV4224:24,JSEINV3324:24,JSEINV2512:24,JSEINVP6548:24,JSEINVP1248:24,JSEHDDIP6048:60,JSEINVIP6048:24'];

    /**
     * Allowed S.N. model codes and their warranty months (client list, editable in CRM → Settings).
     * Matching ignores spaces, dots and hyphens, so "JSEINVP-6548…" matches JSEINVP6548.
     * Returns [code, months] for the longest matching code, or null.
     */
    public static function prefixRule(string $sn): ?array
    {
        $plain = preg_replace('/[^A-Z0-9]/', '', strtoupper($sn));
        $best = null;
        foreach (preg_split('/[\s,;]+/', strtoupper((string)setting('warranty_prefix_rules', self::DEFAULT_SN_RULES))) as $pair) {
            if (!preg_match('/^([A-Z0-9-]+):(\d{1,3})$/', $pair, $m)) {
                continue;
            }
            $code = str_replace('-', '', $m[1]);
            if (!str_starts_with($plain, $code)) {
                continue;
            }
            // A code followed by a separator (JSESD10-0001) beats a longer code that only matches without it (JSESD100…).
            $bounded = (bool)preg_match('/^' . implode('[^A-Z0-9]*', str_split($code)) . '(?![A-Z0-9])/', strtoupper(trim($sn)));
            if (!$best || [$bounded, strlen($code)] > [$best[2], strlen($best[0])]) {
                $best = [$code, (int)$m[2], $bounded];
            }
        }
        return $best ? [$best[0], $best[1]] : null;
    }

    /** Client (21 Dec): JSESD solar drives skip the mandatory checklist (ACDB / DCDB / protector / DC MCB / earthing are inverter checks). */
    public static function isSolarDrive(string $sn): bool
    {
        $rule = self::prefixRule($sn);
        return $rule !== null && str_starts_with($rule[0], 'JSESD');
    }

    /** Model-code master (CRM → Products): code => warranty months, in saved order. */
    public static function rulesList(): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', strtoupper((string)setting('warranty_prefix_rules', self::DEFAULT_SN_RULES))) as $pair) {
            if (preg_match('/^([A-Z0-9-]+):(\d{1,3})$/', $pair, $m)) {
                $out[str_replace('-', '', $m[1])] = (int)$m[2];
            }
        }
        return $out;
    }

    /** Saves the model-code master back to the warranty_prefix_rules setting. */
    public static function saveRules(array $rules): void
    {
        Settings::set('warranty_prefix_rules', implode(', ', array_map(fn($c, $m) => $c . ':' . (int)$m, array_keys($rules), $rules)));
    }

    /** JSESD solar drive: code → HP and drive rating (client list). */
    public const SOLAR_DRIVES = [
        '10' => ['10 HP', '5.5G / 7.5P'], '15' => ['15 HP', '7.5G / 11P'], '25' => ['25 HP', '15G / 18.5P'], '30' => ['30 HP', ''],
        '40' => ['40 HP', '22G / 30P'], '50' => ['50 HP', '30G / 37P'], '100' => ['100 HP', '55G / 75P'],
    ];

    /** Item / capacity / volt read from a model code like JSEHBD6548 (6.5 KW, 48V), JSEINVP1248 or JSESD25. */
    public static function decodeModel(string $code): array
    {
        $out = ['item_name' => null, 'capacity' => null, 'volt' => null];
        if (preg_match('/^JSESD(\d+)$/', $code, $m) && isset(self::SOLAR_DRIVES[$m[1]])) {
            // Client: show only HP and volt (no G / P kW rating).
            return ['item_name' => 'Jalon Solar Drive', 'capacity' => self::SOLAR_DRIVES[$m[1]][0], 'volt' => '415V'];
        }
        if (preg_match('/^JSE([A-Z]+?)(\d{2})(\d{2})$/', $code, $m)) {
            $series = $m[1];
            $kw = (int)$m[2] === 12 ? 12 : (int)$m[2] / 10;
            $out['capacity'] = rtrim(rtrim(number_format($kw, 1, '.', ''), '0'), '.') . ' KW';
            $out['volt'] = (int)$m[3] . 'V';
            $ip = str_ends_with($series, 'IP');
            $base = $ip ? substr($series, 0, -2) : $series;
            // Client: every inverter code (HBD, HDD, INV) is "Jalon Solar Hybrid Inverter"; INVP / HBDP add "Parallel", IP codes add "IP65".
            $out['item_name'] = 'Jalon Solar Hybrid Inverter' . (in_array($base, ['INVP', 'HBDP'], true) ? ' Parallel' : '') . ($ip ? ' IP65' : '');
        }
        return $out;
    }

    /** Looks up a serial in the factory master and checks for an earlier registration. */
    public static function lookupSerial(string $sn, ?int $ignoreWrId = null): array
    {
        $sn = self::normalizeSerial($sn);
        if ($sn === '') {
            return ['ok' => false, 'check' => 'empty', 'message' => 'Serial number required'];
        }
        $serial = DB::one('SELECT s.*, p.name_en AS product_name, p.item_type, p.capacity AS p_capacity, p.volt AS p_volt, p.warranty_months
                           FROM serials s LEFT JOIN products p ON p.id = s.product_id WHERE s.serial_no = ?', [$sn]);
        $existing = DB::one("SELECT id, wr_no, status, customer_name FROM warranty_registrations
                             WHERE serial_no = ? AND status IN ('pending','verified') " . ($ignoreWrId ? 'AND id <> ' . (int)$ignoreWrId : '') . ' ORDER BY id DESC LIMIT 1', [$sn]);

        $result = ['ok' => true, 'serial_no' => $sn, 'check' => 'valid', 'in_master' => (bool)$serial, 'product' => null];

        if ($serial) {
            $result['product'] = [
                'product_id' => $serial['product_id'] ? (int)$serial['product_id'] : null,
                'item_name' => $serial['item'] ?: ($serial['item_type'] ? 'Jalon ' . $serial['item_type'] : $serial['product_name']),
                'model' => $serial['product_name'],
                'capacity' => $serial['capacity'] ?: $serial['p_capacity'],
                'volt' => $serial['volt'] ?: $serial['p_volt'],
                'warranty_months' => (int)($serial['warranty_months'] ?: 12),
                'batch' => $serial['batch'],
                'dealer_id' => $serial['dealer_id'] ? (int)$serial['dealer_id'] : null,
            ];
        } else {
            // Try to guess the product from the serial prefix (e.g. JSE55-…) so the form can still prefill.
            $p = DB::one("SELECT * FROM products WHERE serial_prefix IS NOT NULL AND serial_prefix <> '' AND ? LIKE CONCAT(serial_prefix, '%') ORDER BY LENGTH(serial_prefix) DESC LIMIT 1", [$sn]);
            if ($p) {
                $result['product'] = [
                    'product_id' => (int)$p['id'],
                    'item_name' => 'Jalon ' . ($p['item_type'] ?: $p['name_en']),
                    'model' => $p['name_en'],
                    'capacity' => $p['capacity'],
                    'volt' => $p['volt'],
                    'warranty_months' => (int)$p['warranty_months'],
                    'batch' => null,
                    'dealer_id' => null,
                ];
            }
            $result['check'] = 'not_in_master';
        }

        $rule = self::prefixRule($sn);
        if ($rule) {
            $result['product'] = ($result['product'] ?? ['product_id' => null, 'item_name' => null, 'model' => null, 'capacity' => null, 'volt' => null, 'batch' => null, 'dealer_id' => null]);
            $result['product']['warranty_months'] = $rule[1];
            $result['product']['model'] = $result['product']['model'] ?: $rule[0];
            // The model code decides item name / capacity / volt (client names), over the product master's text.
            foreach (self::decodeModel($rule[0]) as $k => $v) {
                if ($v !== null) {
                    $result['product'][$k] = $v;
                }
            }
            $result['series'] = $rule[0];
            // Client (18 Dec): an S.N. that starts with a code from the model-code master is valid, even if the factory serial list doesn't have it.
            if ($result['check'] === 'not_in_master') {
                $result['check'] = 'valid';
            }
        }

        if ($existing) {
            $result['check'] = 'duplicate';
            $result['existing'] = ['wr_no' => $existing['wr_no'], 'status' => $existing['status']];
        }

        $blockUnknown = setting('block_unknown_serial', '1') === '1';
        // A serial from a known series (prefix rule) is accepted even before the serial master is imported; the verifier still sees "not in master".
        $result['blocked'] = $result['check'] === 'duplicate' || ($result['check'] === 'not_in_master' && $blockUnknown && !$rule);
        // Client rule: only S.N.s that start with an allowed model code are valid — anything else is invalid.
        if (!$rule && setting('warranty_sn_strict', '1') === '1' && $result['check'] !== 'duplicate') {
            $result['check'] = 'invalid_series';
            $result['blocked'] = true;
        }
        $result['message'] = match ($result['check']) {
            'invalid_series' => 'Invalid S.N. — yeh model code company list me nahi hai (JSEHBD…, JSEINV…, JSEINVP…, JSEHBDIP…, JSEINVIP…, JSESD…)',
            'duplicate' => 'Yeh S.N. pehle se register hai (' . $existing['wr_no'] . ') / This S.N. is already registered',
            'not_in_master' => $rule ? 'Model ' . $rule[0] . ' ✓ · warranty ' . $rule[1] . ' months (' . rtrim(rtrim(number_format($rule[1] / 12, 1), '0'), '.') . ' yr)' : ($blockUnknown ? 'Yeh S.N. company ke serial master me nahi hai / S.N. not found in company records' : 'S.N. company master me nahi mila — verifier check karega'),
            default => 'S.N. valid ✓',
        };
        return $result;
    }

    /** Submit a new registration from the installer / dealer app (or website / customer). */
    public static function submit(array $user, array $d): array
    {
        $source = in_array($user['role'], ['installer', 'dealer'], true) ? $user['role'] : ($user['role'] === 'customer' ? 'customer' : 'admin');
        $needsVideo = in_array($source, ['installer', 'dealer'], true);

        foreach (['serial_no', 'customer_name', 'customer_whatsapp'] as $f) {
            if (empty($d[$f])) {
                throw new InvalidArgumentException("Field '$f' is required");
            }
        }
        if (!valid_mobile($d['customer_whatsapp'])) {
            throw new InvalidArgumentException('Customer WhatsApp number is not valid');
        }

        $lookup = self::lookupSerial($d['serial_no']);
        if ($lookup['blocked']) {
            throw new InvalidArgumentException($lookup['message']);
        }
        $prod = $lookup['product'] ?? [];

        // Dealer details: auto from dealer login / installer's dealer, else from form.
        $dealer = null;
        if (!empty($user['dealer_id'])) {
            $dealer = DB::one('SELECT * FROM dealers WHERE id = ?', [$user['dealer_id']]);
        } elseif (!empty($d['dealer_id'])) {
            $dealer = DB::one('SELECT * FROM dealers WHERE id = ?', [(int)$d['dealer_id']]);
        }

        $row = [
            'source' => $source,
            'lang' => ($d['lang'] ?? 'hi') === 'en' ? 'en' : 'hi',
            'serial_no' => $lookup['serial_no'],
            'serial_id' => DB::val('SELECT id FROM serials WHERE serial_no = ?', [$lookup['serial_no']]) ?: null,
            'product_id' => $prod['product_id'] ?? ($d['product_id'] ?? null) ?: null,
            'item_name' => trim($d['item_name'] ?? '') ?: ($prod['item_name'] ?? 'Jalon product'),
            'capacity' => trim($d['capacity'] ?? '') ?: ($prod['capacity'] ?? null),
            'volt' => trim($d['volt'] ?? '') ?: ($prod['volt'] ?? null),
            'warranty_months' => (int)($prod['warranty_months'] ?? ($d['warranty_months'] ?? 12)),
            'dealer_id' => $dealer['id'] ?? null,
            'dealer_name_place' => $dealer ? trim($dealer['business_name'] . ', ' . ($dealer['place'] ?: $dealer['city']), ', ') : (trim($d['dealer_name_place'] ?? '') ?: null),
            'dealer_pincode' => $dealer['pincode'] ?? ($d['dealer_pincode'] ?? null),
            'dealer_whatsapp' => $dealer ? clean_mobile($dealer['whatsapp']) : (clean_mobile($d['dealer_whatsapp'] ?? '') ?: null),
            'installer_id' => $user['role'] === 'installer' ? $user['id'] : null,
            'submitted_by' => $user['id'],
            'customer_user_id' => $user['role'] === 'customer' ? $user['id'] : null,
            'customer_name' => mb_substr(trim($d['customer_name']), 0, 120),
            'customer_address' => mb_substr(trim($d['customer_address'] ?? ''), 0, 255) ?: null,
            'customer_pincode' => preg_replace('/\D/', '', $d['customer_pincode'] ?? '') ?: null,
            'customer_whatsapp' => clean_mobile($d['customer_whatsapp']),
            'purchase_date' => !empty($d['purchase_date']) ? date('Y-m-d', strtotime($d['purchase_date'])) : null,
            'bill_photo' => $d['bill_photo'] ?? null,
            'sn_check' => $lookup['check'],
            'status' => 'pending',
            'submitted_at' => date('Y-m-d H:i:s'),
        ];

        if ($needsVideo && self::isSolarDrive($row['serial_no'])) {
            // Client (21 Dec): JSESD solar drive — no mandatory checklist and no installation video.
            if ($row['dealer_whatsapp'] && !valid_mobile($row['dealer_whatsapp'])) {
                throw new InvalidArgumentException('Dealer WhatsApp number is not valid');
            }
        } elseif ($needsVideo) {
            foreach (array_keys(self::CHECKS) as $c) {
                if ((int)($d[$c] ?? 0) !== 1) {
                    throw new InvalidArgumentException('Paanchon mandatory check "Yes" hone chahiye / All 5 mandatory checks must be Yes');
                }
                $row[$c] = 1;
            }
            if ($row['dealer_whatsapp'] && !valid_mobile($row['dealer_whatsapp'])) {
                throw new InvalidArgumentException('Dealer WhatsApp number is not valid');
            }
            $video = self::claimVideo($user, (string)($d['upload_id'] ?? ''));
            $row += $video;
        } elseif (empty($row['bill_photo'])) {
            throw new InvalidArgumentException('Bill photo is required');
        }

        $wr = DB::tx(function () use ($row, $user, $lookup) {
            $row['wr_no'] = next_number('WR', 'warranty_registrations', 'wr_no');
            $id = DB::insert('warranty_registrations', $row);
            self::event($id, $row['serial_no'], 'registered', 'Installed + registered · ' . ($row['video_duration_sec'] ?? null ? 'video ' . duration_fmt((int)$row['video_duration_sec']) : (empty($row['bill_photo']) ? 'solar drive (no video)' : 'bill photo')), $user['id']);
            if ($lookup['check'] === 'not_in_master') {
                self::event($id, $row['serial_no'], 'sn_warning', 'S.N. not found in serial master', null);
            }
            return self::find($id);
        });
        // Client (21 Dec): JSESD solar drive needs no checklist / video, so the warranty is registered (verified) straight away.
        if ($needsVideo && self::isSolarDrive($row['serial_no'])) {
            $wr = self::verify((int)$wr['id'], ['id' => $user['id'], 'name' => 'Auto · solar drive']);
        }
        return $wr;
    }

    /** Validates and attaches a finished upload (video ≥ min seconds). */
    private static function claimVideo(array $user, string $uploadId): array
    {
        $up = DB::one('SELECT * FROM uploads WHERE id = ? AND user_id = ?', [$uploadId, $user['id']]);
        if (!$up || $up['status'] !== 'complete') {
            throw new InvalidArgumentException('Installation video upload is not complete');
        }
        $min = (int)setting('min_video_seconds', 60);
        if ((int)$up['duration_sec'] < $min) {
            throw new InvalidArgumentException("Video kam se kam $min second ka hona chahiye / Video must be at least $min seconds");
        }
        DB::run("UPDATE uploads SET status = 'used' WHERE id = ?", [$uploadId]);
        return [
            'video_path' => $up['final_path'],
            'video_original_name' => $up['original_name'],
            'video_duration_sec' => (int)$up['duration_sec'],
            'video_size' => (int)$up['total_size'],
        ];
    }

    /** Installer re-sends video after an Invalid decision. */
    public static function resubmit(array $user, int $wrId, array $d): array
    {
        $wr = self::find($wrId);
        if (!$wr || !self::canAccess($user, $wr)) {
            throw new InvalidArgumentException('Registration not found');
        }
        if ($wr['status'] !== 'invalid' || !$wr['resubmit_allowed']) {
            throw new InvalidArgumentException('Is registration par video dobara bhejne ki permission nahi hai');
        }
        $upd = self::claimVideo($user, (string)($d['upload_id'] ?? ''));
        foreach (array_keys(self::CHECKS) as $c) {
            if (isset($d[$c]) && (int)$d[$c] !== 1) {
                throw new InvalidArgumentException('All 5 mandatory checks must be Yes');
            }
        }
        $lookup = self::lookupSerial($wr['serial_no'], $wrId);
        $upd += [
            'status' => 'pending',
            'is_resubmission' => 1,
            'resubmit_count' => $wr['resubmit_count'] + 1,
            'sn_check' => $lookup['check'],
            'video_timestamps' => null,
            'submitted_at' => date('Y-m-d H:i:s'),
            'decided_at' => null,
            'verified_by' => null,
        ];
        DB::update('warranty_registrations', $upd, 'id = ?', [$wrId]);
        self::event($wrId, $wr['serial_no'], 'resubmitted', 'Video resubmitted (' . duration_fmt($upd['video_duration_sec']) . ')', $user['id']);
        return self::find($wrId);
    }

    public static function verify(int $wrId, array $admin, array $opts = []): array
    {
        $wr = self::find($wrId);
        if (!$wr || $wr['status'] !== 'pending') {
            throw new InvalidArgumentException('Only pending registrations can be verified');
        }
        $start = !empty($opts['warranty_start']) ? date('Y-m-d', strtotime($opts['warranty_start'])) : date('Y-m-d', strtotime($wr['submitted_at'] ?: 'now'));
        $end = date('Y-m-d', strtotime($start . ' +' . (int)$wr['warranty_months'] . ' months'));
        $token = $wr['card_token'] ?: random_token(16);

        // Link to a customer account (create one so the customer sees the device in the app / website).
        $custId = $wr['customer_user_id'];
        if (!$custId) {
            $custId = DB::val('SELECT id FROM users WHERE mobile = ?', [$wr['customer_whatsapp']]);
            if (!$custId) {
                $custId = DB::insert('users', ['mobile' => $wr['customer_whatsapp'], 'name' => $wr['customer_name'], 'role' => 'customer', 'pincode' => $wr['customer_pincode'], 'lang' => $wr['lang']]);
            }
        }

        DB::tx(function () use ($wrId, $wr, $admin, $start, $end, $token, $custId) {
            DB::update('warranty_registrations', [
                'status' => 'verified', 'verified_by' => $admin['id'], 'decided_at' => date('Y-m-d H:i:s'),
                'warranty_start' => $start, 'warranty_end' => $end, 'card_token' => $token, 'customer_user_id' => $custId,
                'invalid_reason_code' => null, 'invalid_reason_en' => null, 'invalid_reason_hi' => null,
            ], 'id = ?', [$wrId]);
            if ($wr['serial_id']) {
                DB::run("UPDATE serials SET status = 'registered' WHERE id = ?", [$wr['serial_id']]);
            }
            self::event($wrId, $wr['serial_no'], 'verified', 'Verified OK · ' . ($admin['name'] ?: 'Admin'), $admin['id']);
        });

        $wr = self::find($wrId);
        $pdfUrl = null;
        try {
            WarrantyCard::generate($wr);
            $pdfUrl = url('/warranty/card/' . $wr['card_token'] . '.pdf');
        } catch (Throwable $e) {
            error_log('Warranty PDF failed: ' . $e->getMessage());
        }

        $sent = [];
        if ($opts['notify_customer'] ?? true) {
            $sent = array_merge($sent, WhatsApp::sendBilingual($wrId, $wr['customer_whatsapp'], $wr['customer_name'], 'customer', 'verified', self::vars($wr), $pdfUrl, $wr['lang']));
        }
        if (($opts['notify_dealer'] ?? true) && $wr['dealer_whatsapp']) {
            $sent = array_merge($sent, WhatsApp::sendBilingual($wrId, $wr['dealer_whatsapp'], $wr['dealer_name_place'] ?: 'Dealer', 'dealer', 'dealer_verified', self::vars($wr), $pdfUrl, $wr['lang']));
        }
        if ($sent) {
            self::event($wrId, $wr['serial_no'], 'whatsapp', 'WhatsApp sent · customer' . ($wr['dealer_whatsapp'] ? ' + dealer' : ''), $admin['id']);
        }
        self::notifyApp($wr, 'Warranty verified ✅', $wr['wr_no'] . ' · ' . $wr['customer_name'] . ' — valid till ' . fmt_date($wr['warranty_end']));
        return self::find($wrId);
    }

    public static function markInvalid(int $wrId, array $admin, string $reasonCode, string $otherText = '', bool $allowResubmit = true, array $opts = []): array
    {
        $wr = self::find($wrId);
        if (!$wr || $wr['status'] !== 'pending') {
            throw new InvalidArgumentException('Only pending registrations can be marked invalid');
        }
        $reason = DB::one('SELECT * FROM invalid_reasons WHERE code = ?', [$reasonCode]);
        if (!$reason) {
            throw new InvalidArgumentException('Choose a reason');
        }
        $en = $reason['label_en'];
        $hi = $reason['label_hi'];
        if ($reasonCode === 'other') {
            $otherText = trim($otherText);
            if ($otherText === '') {
                throw new InvalidArgumentException('Type the reason');
            }
            $en = $hi = mb_substr($otherText, 0, 250);
        }
        DB::update('warranty_registrations', [
            'status' => 'invalid', 'verified_by' => $admin['id'], 'decided_at' => date('Y-m-d H:i:s'),
            'invalid_reason_code' => $reasonCode, 'invalid_reason_en' => $en, 'invalid_reason_hi' => $hi,
            'resubmit_allowed' => $allowResubmit ? 1 : 0,
        ], 'id = ?', [$wrId]);
        self::event($wrId, $wr['serial_no'], 'invalid', 'Invalid · ' . $en, $admin['id']);

        $wr = self::find($wrId);
        $vars = self::vars($wr);
        if ($opts['notify_customer'] ?? true) {
            // reason must be in the matching language for each half of the bilingual message
            self::sendInvalidBilingual($wr, $wr['customer_whatsapp'], $wr['customer_name'], 'customer', 'invalid', $vars);
        }
        if (($opts['notify_dealer'] ?? true) && $wr['dealer_whatsapp']) {
            self::sendInvalidBilingual($wr, $wr['dealer_whatsapp'], $wr['dealer_name_place'] ?: 'Dealer', 'dealer', 'dealer_invalid', $vars);
        }
        self::event($wrId, $wr['serial_no'], 'whatsapp', 'WhatsApp sent (invalid) · customer' . ($wr['dealer_whatsapp'] ? ' + dealer' : ''), $admin['id']);
        self::notifyApp($wr, 'Warranty invalid ❌', $wr['wr_no'] . ' — ' . $en . ($allowResubmit ? ' · Video dobara bhejein' : ''));
        return $wr;
    }

    private static function sendInvalidBilingual(array $wr, string $to, string $name, string $type, string $tkey, array $vars): void
    {
        // Render each language with its own reason, then deliver as combined / separate per setting.
        if (setting('wa_mode', 'combined') === 'separate') {
            $order = $wr['lang'] === 'en' ? ['en', 'hi'] : ['hi', 'en'];
            foreach ($order as $lang) {
                WhatsApp::send((int)$wr['id'], $to, $name, $type, $tkey, $lang, ['reason' => $lang === 'hi' ? $wr['invalid_reason_hi'] : $wr['invalid_reason_en']] + $vars);
            }
            return;
        }
        $vars['reason'] = $wr['invalid_reason_hi'] . ' / ' . $wr['invalid_reason_en'];
        WhatsApp::sendBilingual((int)$wr['id'], $to, $name, $type, $tkey, $vars, null, $wr['lang']);
    }

    public static function resendCard(int $wrId, array $admin): void
    {
        $wr = self::find($wrId);
        if (!$wr || $wr['status'] !== 'verified') {
            throw new InvalidArgumentException('Only verified warranties have a card');
        }
        WarrantyCard::generate($wr);
        WhatsApp::sendBilingual($wrId, $wr['customer_whatsapp'], $wr['customer_name'], 'customer', 'verified', self::vars($wr), url('/warranty/card/' . $wr['card_token'] . '.pdf'), $wr['lang']);
        self::event($wrId, $wr['serial_no'], 'whatsapp', 'Warranty card re-sent', $admin['id']);
    }

    public static function vars(array $wr): array
    {
        return [
            'name' => $wr['customer_name'],
            'item' => $wr['item_name'],
            'capacity' => $wr['capacity'] ?: '',
            'volt' => $wr['volt'] ?: '',
            'sn' => $wr['serial_no'],
            'months' => $wr['warranty_months'],
            'till' => $wr['warranty_end'] ? fmt_date($wr['warranty_end']) : '',
            'from' => $wr['warranty_start'] ? fmt_date($wr['warranty_start']) : '',
            'dealer' => $wr['dealer_name_place'] ?: '-',
            'wr_no' => $wr['wr_no'],
            'reason' => $wr['invalid_reason_en'] ?? '',
            'helpline' => setting('toll_free', '1800 570 4555'),
            'card_url' => $wr['card_token'] ? url('/warranty/card/' . $wr['card_token'] . '.pdf') : '',
            'app_link' => config('app_download_url') ?: url('/app'),
        ];
    }

    private static function notifyApp(array $wr, string $title, string $body): void
    {
        foreach (array_unique(array_filter([$wr['installer_id'], $wr['submitted_by']])) as $uid) {
            DB::insert('notifications', ['user_id' => $uid, 'title' => $title, 'body' => mb_substr($body, 0, 255), 'link' => 'wr:' . $wr['id']]);
        }
    }

    public static function event(?int $wrId, string $sn, string $event, ?string $note, ?int $userId): void
    {
        DB::insert('warranty_events', ['wr_id' => $wrId, 'serial_no' => $sn, 'event' => $event, 'note' => $note ? mb_substr($note, 0, 255) : null, 'user_id' => $userId]);
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT w.*, u.name AS installer_name, v.name AS verifier_name
                        FROM warranty_registrations w
                        LEFT JOIN users u ON u.id = w.installer_id
                        LEFT JOIN users v ON v.id = w.verified_by
                        WHERE w.id = ?', [$id]);
    }

    public static function canAccess(array $user, array $wr): bool
    {
        return match ($user['role']) {
            'admin', 'verifier' => true,
            'dealer' => $user['dealer_id'] && (int)$wr['dealer_id'] === (int)$user['dealer_id'],
            'installer' => (int)$wr['installer_id'] === (int)$user['id'] || (int)$wr['submitted_by'] === (int)$user['id'],
            'customer' => (int)$wr['customer_user_id'] === (int)$user['id'] || $wr['customer_whatsapp'] === $user['mobile'],
            default => false,
        };
    }

    /** Active / Expiring · N days / Expired */
    public static function validity(array $wr): array
    {
        if ($wr['status'] !== 'verified' || !$wr['warranty_end']) {
            return ['key' => $wr['status'], 'label' => ucfirst($wr['status'])];
        }
        $days = (int)floor((strtotime($wr['warranty_end']) - strtotime('today')) / 86400);
        if ($days < 0) return ['key' => 'expired', 'label' => 'Expired', 'days' => $days];
        if ($days <= 30) return ['key' => 'expiring', 'label' => "Expiring · $days days", 'days' => $days];
        return ['key' => 'active', 'label' => 'Active', 'days' => $days];
    }

    /** Shape for API responses. */
    public static function toApi(array $wr, bool $full = false): array
    {
        $out = [
            'id' => (int)$wr['id'],
            'wr_no' => $wr['wr_no'],
            'status' => $wr['status'],
            'validity' => self::validity($wr),
            'serial_no' => $wr['serial_no'],
            'item_name' => $wr['item_name'],
            'capacity' => $wr['capacity'],
            'volt' => $wr['volt'],
            'warranty_months' => (int)$wr['warranty_months'],
            'customer_name' => $wr['customer_name'],
            'customer_whatsapp' => $wr['customer_whatsapp'],
            'dealer_name_place' => $wr['dealer_name_place'],
            'submitted_at' => $wr['submitted_at'],
            'decided_at' => $wr['decided_at'],
            'warranty_start' => $wr['warranty_start'],
            'warranty_end' => $wr['warranty_end'],
            'invalid_reason_en' => $wr['invalid_reason_en'],
            'invalid_reason_hi' => $wr['invalid_reason_hi'],
            'resubmit_allowed' => (bool)$wr['resubmit_allowed'] && $wr['status'] === 'invalid',
            'video_duration_sec' => $wr['video_duration_sec'] ? (int)$wr['video_duration_sec'] : null,
            'is_resubmission' => (bool)$wr['is_resubmission'],
            'card_url' => $wr['status'] === 'verified' && $wr['card_token'] ? url('/warranty/card/' . $wr['card_token'] . '.pdf') : null,
            'check_url' => url('/warranty-check?sn=' . rawurlencode($wr['serial_no'])),
        ];
        if ($full) {
            $out += [
                'lang' => $wr['lang'],
                'customer_address' => $wr['customer_address'],
                'customer_pincode' => $wr['customer_pincode'],
                'dealer_pincode' => $wr['dealer_pincode'],
                'dealer_whatsapp' => $wr['dealer_whatsapp'],
                'installer_name' => $wr['installer_name'] ?? null,
                'checklist' => array_map(fn($c) => (bool)$wr[$c], array_combine(array_keys(self::CHECKS), array_keys(self::CHECKS))),
                'sn_check' => $wr['sn_check'],
                'purchase_date' => $wr['purchase_date'],
            ];
        }
        return $out;
    }
}
