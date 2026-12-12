<?php

final class Otp
{
    /** Sends a 4-digit OTP. Returns the code only in dev mode (so the app/website can show it while no SMS provider is configured). */
    public static function send(string $mobile): array
    {
        $mobile = clean_mobile($mobile);
        $recent = (int)DB::val('SELECT COUNT(*) FROM otps WHERE mobile = ? AND created_at > (NOW() - INTERVAL 15 MINUTE)', [$mobile]);
        if ($recent >= 5) {
            throw new RuntimeException('Too many OTP requests. Please wait 15 minutes.');
        }
        $code = self::isTestNumber($mobile) ? (string)setting('test_otp', '1234') : (string)random_int(1000, 9999);
        DB::insert('otps', [
            'mobile' => $mobile,
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'expires_at' => date('Y-m-d H:i:s', time() + 600),
        ]);

        $delivered = false;
        $provider = setting('otp_provider', 'none');
        if ($provider === 'whatsapp' && WhatsApp::configured()) {
            $tpl = setting('wa_otp_template', 'otp_login');
            $r = WhatsApp::sendTemplateRaw($mobile, $tpl, 'en', [$code], true);
            $delivered = $r['ok'];
        } elseif ($provider === 'msg91' && setting('msg91_authkey')) {
            $delivered = self::sendMsg91($mobile, $code);
        }

        $dev = setting('otp_dev_mode', '1') === '1';
        return ['delivered' => $delivered, 'dev_otp' => $dev ? $code : null];
    }

    public static function verify(string $mobile, string $code): bool
    {
        $mobile = clean_mobile($mobile);
        $row = DB::one('SELECT * FROM otps WHERE mobile = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1', [$mobile]);
        if (!$row) {
            return false;
        }
        if ($row['attempts'] >= 5) {
            return false;
        }
        DB::run('UPDATE otps SET attempts = attempts + 1 WHERE id = ?', [$row['id']]);
        if (!password_verify(trim($code), $row['code_hash'])) {
            return false;
        }
        DB::run('UPDATE otps SET used_at = NOW() WHERE id = ?', [$row['id']]);
        return true;
    }

    /** Test / demo numbers (Settings → test_numbers) always get the fixed test OTP — for client testing and app-store review. */
    public static function isTestNumber(string $mobile): bool
    {
        $list = array_filter(array_map(fn($m) => clean_mobile(trim($m)), explode(',', (string)setting('test_numbers', ''))));
        return in_array($mobile, $list, true) && preg_match('/^\d{4}$/', (string)setting('test_otp', '1234'));
    }

    private static function sendMsg91(string $mobile, string $code): bool
    {
        $payload = json_encode(['template_id' => setting('msg91_template_id'), 'mobile' => '91' . $mobile, 'otp' => $code]);
        $ch = curl_init('https://control.msg91.com/api/v5/otp?' . http_build_query(['template_id' => setting('msg91_template_id'), 'mobile' => '91' . $mobile, 'otp' => $code]));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'authkey: ' . setting('msg91_authkey')],
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code === 200 && str_contains((string)$res, 'success');
    }

    /** Finds or creates the user after a successful OTP. Role is only applied to new users; dealer/installer accounts are created by admin. */
    public static function loginUser(string $mobile, string $roleWanted = 'customer'): array
    {
        $mobile = clean_mobile($mobile);
        $u = DB::one('SELECT * FROM users WHERE mobile = ?', [$mobile]);
        if (!$u) {
            // Dealer / installer self sign-up becomes a customer until head office approves them.
            $id = DB::insert('users', ['mobile' => $mobile, 'role' => 'customer']);
            $u = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
            $u['_new'] = true;
            $u['_role_wanted'] = $roleWanted;
        }
        if ($u['status'] !== 'active') {
            throw new RuntimeException('This account is blocked. Please call ' . setting('toll_free'));
        }
        return $u;
    }
}
