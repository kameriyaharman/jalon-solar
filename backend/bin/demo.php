<?php
/**
 * Demo data so the CRM, app and website can be tried end-to-end.
 * Everything created here is tracked in settings.demo_ids and can be removed from Admin → Settings.
 */
function seed_demo(): void
{
    $ids = ['dealers' => [], 'users' => [], 'serials' => [], 'wr' => [], 'orders' => [], 'complaints' => [], 'ledger' => [], 'quotations' => [], 'surveys' => []];

    $dealers = [
        ['Kumar Electricals', 'Ramesh Kumar', 'Greater Noida', '201310', '9810004471', 28.4744, 77.5040, [['Amit', '9810011001'], ['Sunil', '9810011002'], ['Deepak', '9810011003']]],
        ['Sharma Solar', 'Vinod Sharma', 'Meerut', '250002', '9711008810', 28.9845, 77.7064, [['Rohit', '9711011001'], ['Manoj', '9711011002']]],
        ['Gupta Traders', 'Pankaj Gupta', 'Noida', '201301', '9911005512', 28.5355, 77.3910, [['Vikas', '9911011001'], ['Arun', '9911011002']]],
        ['Raj Power', 'Raj Singh', 'Lucknow', '226010', '9611002203', 26.8467, 80.9462, [['Sachin', '9611011001']]],
    ];
    $installersByDealer = [];
    foreach ($dealers as [$name, $owner, $city, $pin, $wa, $lat, $lng, $installers]) {
        $did = DB::insert('dealers', ['business_name' => $name, 'owner_name' => $owner, 'place' => $city, 'city' => $city, 'pincode' => $pin, 'whatsapp' => $wa, 'lat' => $lat, 'lng' => $lng, 'status' => 'active', 'lang' => 'hi']);
        $ids['dealers'][] = $did;
        $ids['users'][] = DB::insert('users', ['role' => 'dealer', 'name' => $owner, 'mobile' => $wa, 'dealer_id' => $did, 'city' => $city, 'pincode' => $pin]);
        foreach ($installers as [$iname, $imob]) {
            $uid = DB::insert('users', ['role' => 'installer', 'name' => $iname, 'mobile' => $imob, 'dealer_id' => $did, 'city' => $city, 'pincode' => $pin]);
            $ids['users'][] = $uid;
            $installersByDealer[$did][] = $uid;
        }
    }
    $ids['users'][] = DB::insert('users', ['role' => 'verifier', 'name' => 'Verifier — Head office', 'email' => 'verifier@jalonsolarenergy.com', 'password_hash' => password_hash('verify123', PASSWORD_DEFAULT), 'lang' => 'en']);

    // Serial master
    $prods = DB::all("SELECT id, serial_prefix, capacity, volt, item_type FROM products WHERE serial_prefix IN ('JSE25','JSE40','JSE55','JSE65','OVP')");
    $n = 0;
    foreach ($prods as $p) {
        for ($i = 1; $i <= 40; $i++) {
            $n++;
            $v = preg_replace('/\D/', '', (string)$p['volt']);
            $sn = $p['serial_prefix'] === 'OVP' ? sprintf('OVP-2610-%04d', 1100 + $i) : sprintf('%s-%s-2612-%04d', $p['serial_prefix'], str_pad($v, 2, '0', STR_PAD_LEFT), 800 + $i);
            $ids['serials'][] = DB::insert('serials', ['serial_no' => $sn, 'product_id' => $p['id'], 'capacity' => $p['capacity'], 'volt' => $p['volt'], 'batch' => 'Nov 26', 'dealer_id' => $ids['dealers'][$i % 4], 'invoice_no' => 'JSE/' . (1000 + $i), 'sold_at' => date('Y-m-d', strtotime('-' . (10 + $i) . ' days')), 'status' => 'sold']);
        }
    }

    // demo video (65 s, tiny) so "Watch & verify" works — needs ffmpeg
    $videoRel = null;
    $bin = trim((string)@shell_exec('command -v ffmpeg 2>/dev/null'));
    if ($bin) {
        $videoRel = 'videos/demo/install_demo.mp4';
        $dest = STORAGE . '/uploads/' . $videoRel;
        @mkdir(dirname($dest), 0775, true);
        @shell_exec(escapeshellarg($bin) . ' -y -f lavfi -i "testsrc=size=640x360:rate=15" -f lavfi -i "sine=frequency=440:sample_rate=22050" -t 65 -vf "drawtext=text=\'Jalon demo installation video %{pts\\:hms}\':fontcolor=white:fontsize=22:x=20:y=20:box=1:boxcolor=black@0.5" -c:v libx264 -preset veryfast -crf 35 -c:a aac -b:a 32k -shortest ' . escapeshellarg($dest) . ' 2>/dev/null');
        if (!file_exists($dest) || filesize($dest) < 1000) {
            @shell_exec(escapeshellarg($bin) . ' -y -f lavfi -i "testsrc=size=640x360:rate=15" -t 65 -c:v libx264 -preset veryfast -crf 35 ' . escapeshellarg($dest) . ' 2>/dev/null');
        }
        if (!file_exists($dest)) $videoRel = null;
    }

    $customers = [['Rajesh Kumar', '9810002190', 'House 24, Sector Alpha 2, Greater Noida', '201310'], ['Anil Gupta', '9810003301', '12 Shastri Nagar, Meerut', '250004'], ['Vikas Jain', '9810004412', 'B-44 Sector 36, Greater Noida', '201308'],
        ['Sunita Devi', '9810005523', 'Gomti Nagar, Lucknow', '226016'], ['Neha Arora', '9810006634', 'Sector 15, Noida', '201303'], ['S. Yadav', '9711001120', 'Knowledge Park, Greater Noida', '201310'],
        ['M. Khan', '9810007745', 'Pallavpuram, Meerut', '250110'], ['P. Singh', '9910007781', 'Sector 62, Noida', '201309'], ['R. Verma', '9810000042', 'Aliganj, Lucknow', '226024'], ['K. Lal', '9410003310', 'Civil Lines, Meerut', '250001']];
    $serialRows = DB::all('SELECT s.*, p.item_type, p.warranty_months FROM serials s JOIN products p ON p.id = s.product_id WHERE s.id IN (' . implode(',', $ids['serials']) . ') ORDER BY RAND() LIMIT 40');
    $admin = DB::one("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
    $reasons = ['earthing_not_visible', 'earthing_not_visible', 'sn_mismatch', 'acdb_dcdb_missing', 'video_unclear'];
    $plan = array_merge(array_fill(0, 6, 'pending'), array_fill(0, 14, 'verified'), array_fill(0, 4, 'invalid'));
    foreach ($plan as $i => $status) {
        $s = $serialRows[$i];
        $c = $customers[$i % count($customers)];
        $dealer = DB::one('SELECT * FROM dealers WHERE id = ?', [$s['dealer_id']]);
        $inst = $installersByDealer[$dealer['id']][$i % count($installersByDealer[$dealer['id']])];
        $daysAgo = $status === 'pending' ? 0 : rand(1, 25);
        $submitted = date('Y-m-d H:i:s', strtotime("-$daysAgo days -" . rand(10, 600) . ' minutes'));
        $row = [
            'wr_no' => next_number('WR', 'warranty_registrations', 'wr_no'), 'source' => 'installer', 'lang' => $i % 3 === 1 ? 'en' : 'hi',
            'serial_id' => $s['id'], 'serial_no' => $s['serial_no'], 'product_id' => $s['product_id'], 'item_name' => 'Jalon ' . $s['item_type'], 'capacity' => $s['capacity'], 'volt' => $s['volt'],
            'warranty_months' => $s['warranty_months'], 'dealer_id' => $dealer['id'], 'dealer_name_place' => $dealer['business_name'] . ', ' . $dealer['place'], 'dealer_pincode' => $dealer['pincode'], 'dealer_whatsapp' => $dealer['whatsapp'],
            'installer_id' => $inst, 'submitted_by' => $inst, 'customer_name' => $c[0], 'customer_address' => $c[2], 'customer_pincode' => $c[3], 'customer_whatsapp' => $c[1],
            'chk_acdb' => 1, 'chk_dcdb' => 1, 'chk_protector' => 1, 'chk_dc_mcb' => 1, 'chk_earthing' => 1,
            'video_path' => $videoRel, 'video_original_name' => 'install_' . substr($s['serial_no'], -4) . '.mp4', 'video_duration_sec' => rand(62, 140), 'video_size' => rand(20, 60) * 1048576,
            'sn_check' => 'valid', 'status' => $status, 'submitted_at' => $submitted, 'created_at' => $submitted,
        ];
        if ($status === 'verified') {
            $row['verified_by'] = $admin['id'];
            $row['decided_at'] = date('Y-m-d H:i:s', strtotime($submitted . ' +3 hours'));
            $row['warranty_start'] = date('Y-m-d', strtotime($submitted));
            $row['warranty_end'] = date('Y-m-d', strtotime($submitted . ' +' . $s['warranty_months'] . ' months'));
            $row['card_token'] = random_token(16);
        } elseif ($status === 'invalid') {
            $r = DB::one('SELECT * FROM invalid_reasons WHERE code = ?', [$reasons[$i % count($reasons)]]);
            $row += ['verified_by' => $admin['id'], 'decided_at' => date('Y-m-d H:i:s', strtotime($submitted . ' +2 hours')), 'invalid_reason_code' => $r['code'], 'invalid_reason_en' => $r['label_en'], 'invalid_reason_hi' => $r['label_hi'], 'resubmit_allowed' => 1];
        }
        $wid = DB::insert('warranty_registrations', $row);
        $ids['wr'][] = $wid;
        Warranty::event($wid, $s['serial_no'], 'factory', 'Serial imported · factory batch ' . $s['batch'], null);
        Warranty::event($wid, $s['serial_no'], 'sold', 'Sold to ' . $dealer['business_name'] . ' · invoice ' . $s['invoice_no'], null);
        Warranty::event($wid, $s['serial_no'], 'registered', 'Installed + registered · video ' . duration_fmt($row['video_duration_sec']), $inst);
        if ($status !== 'pending') {
            Warranty::event($wid, $s['serial_no'], $status, ($status === 'verified' ? 'Verified OK · Admin' : 'Invalid · ' . $row['invalid_reason_en']), $admin['id']);
            $wr = Warranty::find($wid);
            $tk = $status === 'verified' ? 'verified' : 'invalid';
            foreach ([['customer', $c[1], $c[0]], ['dealer', $dealer['whatsapp'], $dealer['business_name']]] as [$type, $to, $nm]) {
                $body = WhatsApp::render((WhatsApp::template($type === 'dealer' ? 'dealer_' . $tk : $tk, 'hi')['body'] ?? '') . "\n\n" . (WhatsApp::template($type === 'dealer' ? 'dealer_' . $tk : $tk, 'en')['body'] ?? ''), Warranty::vars($wr));
                DB::insert('whatsapp_log', ['wr_id' => $wid, 'to_number' => $to, 'to_name' => $nm, 'recipient_type' => $type, 'tkey' => $tk, 'lang' => 'hi+en', 'body' => $body, 'status' => ['read', 'delivered', 'read', 'sent'][rand(0, 3)], 'created_at' => $row['decided_at']]);
            }
            Warranty::event($wid, $s['serial_no'], 'whatsapp', 'WhatsApp delivered customer + dealer ✓✓', null);
        }
        if ($status === 'verified') {
            DB::run("UPDATE serials SET status = 'registered' WHERE id = ?", [$s['id']]);
        }
    }
    // one duplicate in the queue
    $dupSrc = DB::one("SELECT * FROM warranty_registrations WHERE id IN (" . implode(',', $ids['wr']) . ") AND status = 'verified' LIMIT 1");
    $dup = $dupSrc;
    unset($dup['id'], $dup['created_at'], $dup['updated_at'], $dup['installer_name'], $dup['verifier_name']);
    $dup = array_merge($dup, ['wr_no' => next_number('WR', 'warranty_registrations', 'wr_no'), 'status' => 'pending', 'sn_check' => 'duplicate', 'customer_name' => 'Sunita Devi', 'customer_whatsapp' => '9810005523',
        'verified_by' => null, 'decided_at' => null, 'warranty_start' => null, 'warranty_end' => null, 'card_token' => null, 'submitted_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))]);
    $ids['wr'][] = DB::insert('warranty_registrations', $dup);

    // Ledger for Kumar Electricals
    $k = $ids['dealers'][0];
    foreach ([['opening', '2026-11-01', 'Opening', 104200], ['invoice', '2026-11-28', 'JSE/0990', 111700], ['credit_note', '2026-11-25', 'CN-0021', -4200], ['payment', '2026-12-05', 'NEFT', -150000], ['invoice', '2026-12-08', 'JSE/1031', 124800]] as [$t, $d, $ref, $amt]) {
        $ids['ledger'][] = DB::insert('ledger_entries', ['dealer_id' => $k, 'entry_date' => $d, 'type' => $t, 'ref' => $ref, 'amount' => $amt]);
    }

    // Customer orders, complaint, quotation
    $cust = DB::one('SELECT * FROM users WHERE mobile = ?', ['9810002190']) ?: null;
    if (!$cust) {
        $cid = DB::insert('users', ['role' => 'customer', 'name' => 'Rajesh Kumar', 'mobile' => '9810002190', 'city' => 'Greater Noida', 'pincode' => '201310', 'property_type' => 'Ghar (2 BHK)', 'monthly_bill' => '₹2,500']);
        $ids['users'][] = $cid;
        $cust = DB::one('SELECT * FROM users WHERE id = ?', [$cid]);
    }
    DB::run('UPDATE warranty_registrations SET customer_user_id = ? WHERE customer_whatsapp = ?', [$cust['id'], '9810002190']);
    $p55 = DB::val("SELECT id FROM products WHERE slug = 'jse-5-5kw-24v'");
    $kit = DB::val("SELECT id FROM products WHERE slug = 'solar-earthing-kit'");
    $mcb = DB::val("SELECT id FROM products WHERE slug = 'dc-mcb'");
    $o = Store::createOrder($cust, [['product_id' => $p55, 'qty' => 1], ['product_id' => $kit, 'qty' => 1], ['product_id' => $mcb, 'qty' => 4]], ['name' => 'Rajesh Kumar', 'line' => 'House 24, Sector Alpha 2', 'city' => 'Greater Noida', 'pincode' => '201310', 'mobile' => '9810002190'], 'upi');
    $ids['orders'][] = $o['id'];
    DB::run("UPDATE orders SET status = 'shipped', payment_status = 'paid', awb = '77XX2190' WHERE id = ?", [$o['id']]);
    Store::assignInvoice((int)$o['id']);
    DB::insert('order_events', ['order_id' => $o['id'], 'status' => 'packed', 'note' => 'Packed']);
    DB::insert('order_events', ['order_id' => $o['id'], 'status' => 'shipped', 'note' => 'Shipped · AWB 77XX2190']);

    $wrR = DB::one("SELECT * FROM warranty_registrations WHERE customer_whatsapp = '9810002190' AND status = 'verified' LIMIT 1");
    $cid = DB::insert('complaints', ['ticket_no' => 'SR-0384', 'user_id' => $cust['id'], 'wr_id' => $wrR['id'] ?? null, 'name' => 'Rajesh Kumar', 'mobile' => '9810002190', 'serial_no' => $wrR['serial_no'] ?? null, 'product_name' => 'JSE 5.5 KW-24V',
        'problem' => 'Battery charge nahi ho raha', 'error_code' => 'E-04', 'details' => 'Subah se solar se charging band', 'visit_slot' => 'Kal 10 AM – 1 PM', 'status' => 'technician_assigned', 'technician_name' => 'Sunil', 'technician_mobile' => '9286800955', 'visit_at' => date('Y-m-d 11:00:00', strtotime('+1 day')), 'under_warranty' => 1]);
    $ids['complaints'][] = $cid;
    foreach ([['registered', 'Complaint registered'], ['remote_check', 'Remote check by support · call'], ['technician_assigned', 'Technician assigned Sunil']] as [$s, $n]) {
        DB::insert('complaint_events', ['complaint_id' => $cid, 'status' => $s, 'note' => $n]);
    }
    $ids['quotations'][] = DB::insert('quotations', ['qt_no' => 'QT-0214', 'user_id' => $cust['id'], 'customer_name' => 'Rajesh Kumar', 'mobile' => '9810002190', 'total' => 159400, 'valid_until' => date('Y-m-d', strtotime('+15 days')),
        'items' => json_encode([['JSE 5.5 KW-24V', 27000], ['Battery 150Ah × 2 (if needed)', 27000], ['Solar panels 3 kW', 72000], ['Structure & wiring', 18500], ['Accessories (ACDB, DCDB, earthing)', 8900], ['Installation', 6000]])]);
    $ids['surveys'][] = DB::insert('site_surveys', ['user_id' => $cust['id'], 'name' => 'Rajesh Kumar', 'mobile' => '9810002190', 'address' => 'House 24, Sector Alpha 2, Greater Noida', 'pincode' => '201310', 'monthly_bill' => '₹2,500', 'roof_space' => '350 sq ft', 'roof_type' => 'RCC flat roof', 'need' => 'Hybrid inverter + panels', 'preferred_slot' => '14 Dec · 11 AM–1 PM', 'status' => 'quoted']);

    Settings::set('demo_ids', json_encode($ids));
}

function remove_demo(): void
{
    $ids = json_decode((string)Settings::get('demo_ids', '{}'), true) ?: [];
    $del = function (string $table, array $list, string $col = 'id') {
        if ($list) DB::run("DELETE FROM $table WHERE $col IN (" . implode(',', array_map('intval', $list)) . ')');
    };
    DB::pdo()->exec('SET FOREIGN_KEY_CHECKS = 0');
    if (!empty($ids['wr'])) {
        $del('warranty_events', $ids['wr'], 'wr_id');
        $del('whatsapp_log', $ids['wr'], 'wr_id');
    }
    $del('warranty_registrations', $ids['wr'] ?? []);
    $del('complaint_events', $ids['complaints'] ?? [], 'complaint_id');
    $del('complaints', $ids['complaints'] ?? []);
    $del('order_items', $ids['orders'] ?? [], 'order_id');
    $del('order_events', $ids['orders'] ?? [], 'order_id');
    $del('orders', $ids['orders'] ?? []);
    $del('quotations', $ids['quotations'] ?? []);
    $del('site_surveys', $ids['surveys'] ?? []);
    $del('ledger_entries', $ids['ledger'] ?? []);
    $del('serials', $ids['serials'] ?? []);
    $del('api_tokens', $ids['users'] ?? [], 'user_id');
    $del('users', $ids['users'] ?? []);
    $del('dealers', $ids['dealers'] ?? []);
    DB::pdo()->exec('SET FOREIGN_KEY_CHECKS = 1');
    Settings::set('demo_ids', '');
    Settings::set('demo_seeded', 'removed');
}
