<?php

/**
 * WhatsApp Business (Meta Cloud API) sender + log.
 * When not configured, every message is still rendered and written to whatsapp_log
 * with status "not_configured" so the CRM shows exactly what would be sent.
 */
final class WhatsApp
{
    public static function configured(): bool
    {
        return setting('wa_provider') === 'meta' && setting('wa_token') && setting('wa_phone_number_id');
    }

    public static function template(string $tkey, string $lang): ?array
    {
        return DB::one('SELECT * FROM whatsapp_templates WHERE tkey = ? AND lang = ?', [$tkey, $lang]);
    }

    public static function render(string $body, array $vars): string
    {
        return preg_replace_callback('/\{\{\s*(\w+)\s*\}\}/u', fn($m) => (string)($vars[$m[1]] ?? ''), $body);
    }

    /** Variables in order of first appearance — used as positional params for Meta templates. */
    public static function varOrder(string $body): array
    {
        preg_match_all('/\{\{\s*(\w+)\s*\}\}/u', $body, $m);
        return array_values(array_unique($m[1]));
    }

    /**
     * Send a bilingual message (Hindi + English) according to setting wa_mode:
     *  combined = one message containing both languages, separate = two messages.
     * $primaryLang decides which language comes first.
     */
    public static function sendBilingual(?int $wrId, string $to, string $toName, string $recipientType, string $tkey, array $vars, ?string $mediaUrl = null, string $primaryLang = 'hi'): array
    {
        $langs = $primaryLang === 'en' ? ['en', 'hi'] : ['hi', 'en'];
        $mode = setting('wa_mode', 'combined');
        $results = [];
        if ($mode === 'separate') {
            foreach ($langs as $i => $lang) {
                $results[] = self::send($wrId, $to, $toName, $recipientType, $tkey, $lang, $vars, $i === 0 ? $mediaUrl : null);
            }
        } else {
            $bodies = [];
            $tplName = null;
            foreach ($langs as $lang) {
                $t = self::template($tkey, $lang);
                if ($t) {
                    $bodies[] = $t['body'];
                    $tplName = $tplName ?? ($t['meta_template_name'] ? $t['meta_template_name'] . '_bilingual' : null);
                }
            }
            $body = implode("\n\n", $bodies);
            $results[] = self::deliver($wrId, $to, $toName, $recipientType, $tkey, 'hi+en', $body, $vars, $tplName, $mediaUrl);
        }
        return $results;
    }

    public static function send(?int $wrId, string $to, string $toName, string $recipientType, string $tkey, string $lang, array $vars, ?string $mediaUrl = null): array
    {
        $t = self::template($tkey, $lang);
        if (!$t) {
            return ['ok' => false, 'error' => 'Template missing'];
        }
        return self::deliver($wrId, $to, $toName, $recipientType, $tkey, $lang, $t['body'], $vars, $t['meta_template_name'], $mediaUrl);
    }

    private static function deliver(?int $wrId, string $to, string $toName, string $recipientType, string $tkey, string $lang, string $body, array $vars, ?string $metaName, ?string $mediaUrl): array
    {
        $text = self::render($body, $vars);
        $logId = DB::insert('whatsapp_log', [
            'wr_id' => $wrId,
            'to_number' => clean_mobile($to),
            'to_name' => mb_substr($toName, 0, 150),
            'recipient_type' => $recipientType,
            'tkey' => $tkey,
            'lang' => $lang,
            'body' => $text,
            'media_url' => $mediaUrl,
            'status' => self::configured() ? 'queued' : 'not_configured',
        ]);
        if (!self::configured()) {
            return ['ok' => true, 'log_id' => $logId, 'status' => 'not_configured'];
        }

        $useTemplates = setting('wa_use_templates', '1') === '1' && $metaName;
        if ($useTemplates) {
            $params = array_map(fn($k) => (string)($vars[$k] ?? '-'), self::varOrder($body));
            $tplLang = $lang === 'en' ? 'en' : 'hi';
            $r = self::sendTemplateRaw($to, $metaName, $tplLang, $params, false, $mediaUrl);
        } else {
            $r = self::post(['messaging_product' => 'whatsapp', 'to' => self::intl($to), 'type' => 'text', 'text' => ['body' => $text, 'preview_url' => true]]);
            if ($r['ok'] && $mediaUrl) {
                self::post(['messaging_product' => 'whatsapp', 'to' => self::intl($to), 'type' => 'document', 'document' => ['link' => $mediaUrl, 'filename' => basename(parse_url($mediaUrl, PHP_URL_PATH))]]);
            }
        }
        DB::update('whatsapp_log', [
            'status' => $r['ok'] ? 'sent' : 'failed',
            'provider_msg_id' => $r['id'] ?? null,
            'error' => $r['ok'] ? null : mb_substr((string)($r['error'] ?? 'error'), 0, 250),
        ], 'id = ?', [$logId]);
        return $r + ['log_id' => $logId];
    }

    public static function sendTemplateRaw(string $to, string $name, string $lang, array $params, bool $isOtp = false, ?string $documentUrl = null): array
    {
        $components = [];
        if ($documentUrl) {
            $components[] = ['type' => 'header', 'parameters' => [['type' => 'document', 'document' => ['link' => $documentUrl, 'filename' => basename(parse_url($documentUrl, PHP_URL_PATH))]]]];
        }
        if ($params) {
            $components[] = ['type' => 'body', 'parameters' => array_map(fn($p) => ['type' => 'text', 'text' => $p], $params)];
        }
        if ($isOtp) {
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $params[0] ?? '']]];
        }
        return self::post([
            'messaging_product' => 'whatsapp',
            'to' => self::intl($to),
            'type' => 'template',
            'template' => ['name' => $name, 'language' => ['code' => $lang], 'components' => $components],
        ]);
    }

    private static function intl(string $n): string
    {
        $d = clean_mobile($n);
        return strlen($d) === 10 ? '91' . $d : $d;
    }

    private static function post(array $payload): array
    {
        $ver = setting('wa_api_version', 'v21.0');
        $ch = curl_init("https://graph.facebook.com/$ver/" . setting('wa_phone_number_id') . '/messages');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . setting('wa_token')],
        ]);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        $j = json_decode((string)$res, true);
        if (isset($j['messages'][0]['id'])) {
            return ['ok' => true, 'id' => $j['messages'][0]['id']];
        }
        return ['ok' => false, 'error' => $j['error']['message'] ?? $err ?: 'Unknown WhatsApp error'];
    }

    /** Meta webhook: delivery / read status updates. */
    public static function handleWebhook(array $payload): void
    {
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $ch) {
                foreach ($ch['value']['statuses'] ?? [] as $st) {
                    $map = ['sent' => 'sent', 'delivered' => 'delivered', 'read' => 'read', 'failed' => 'failed'];
                    $s = $map[$st['status'] ?? ''] ?? null;
                    if ($s && !empty($st['id'])) {
                        $err = $st['errors'][0]['title'] ?? null;
                        // never downgrade read → delivered
                        DB::run("UPDATE whatsapp_log SET status = ?, error = COALESCE(?, error) WHERE provider_msg_id = ? AND NOT (status = 'read' AND ? IN ('sent','delivered'))", [$s, $err, $st['id'], $s]);
                    }
                }
            }
        }
    }
}
