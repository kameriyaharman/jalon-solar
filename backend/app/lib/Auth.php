<?php

final class Auth
{
    private static $user = false;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            session_name('jalon_sid');
            session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secure]);
            $dir = STORAGE . '/sessions';
            if (!is_dir($dir)) @mkdir($dir, 0700, true);
            if (is_writable($dir)) session_save_path($dir);
            ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 30));
            session_start();
        }
    }

    public static function bearer(): ?string
    {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!$h && function_exists('apache_request_headers')) {
            $hs = array_change_key_case(apache_request_headers() ?: [], CASE_LOWER);
            $h = $hs['authorization'] ?? '';
        }
        if (preg_match('/Bearer\s+(\S+)/i', $h, $m)) {
            return $m[1];
        }
        return null;
    }

    public static function user(): ?array
    {
        if (self::$user !== false) {
            return self::$user;
        }
        self::$user = null;
        if ($t = self::bearer()) {
            $row = DB::one('SELECT u.*, t.id AS token_id FROM api_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ? AND u.status = "active"', [hash('sha256', $t)]);
            if ($row) {
                DB::run('UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?', [$row['token_id']]);
                self::$user = $row;
            }
        } elseif (!empty($_SESSION['uid'])) {
            self::$user = DB::one('SELECT * FROM users WHERE id = ? AND status = "active"', [$_SESSION['uid']]);
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $user['id'];
        DB::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
        self::$user = false;
    }

    public static function logout(): void
    {
        unset($_SESSION['uid']);
        session_regenerate_id(true);
        self::$user = false;
    }

    public static function issueToken(int $userId, string $device = ''): string
    {
        $token = random_token(32);
        DB::insert('api_tokens', ['user_id' => $userId, 'token_hash' => hash('sha256', $token), 'device' => mb_substr($device, 0, 120)]);
        DB::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$userId]);
        return $token;
    }

    public static function revokeToken(): void
    {
        if ($t = self::bearer()) {
            DB::run('DELETE FROM api_tokens WHERE token_hash = ?', [hash('sha256', $t)]);
        }
    }

    /** API guard */
    public static function requireApi(array $roles = []): array
    {
        $u = self::user();
        if (!$u) {
            api_error('Login required', 401);
        }
        if ($roles && !in_array($u['role'], $roles, true)) {
            api_error('Not allowed for your account type', 403);
        }
        return $u;
    }

    /** Web guard (website account / dealer portal) */
    public static function requireWeb(array $roles = []): array
    {
        $u = self::user();
        if (!$u) {
            redirect('/login?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/'));
        }
        if ($roles && !in_array($u['role'], $roles, true)) {
            http_response_code(403);
            exit('Not allowed');
        }
        return $u;
    }

    /** Admin / CRM guard */
    public static function requireStaff(array $roles = ['admin', 'verifier']): array
    {
        $u = self::user();
        if (!$u || !in_array($u['role'], ['admin', 'verifier'], true)) {
            redirect('/admin/login');
        }
        if (!in_array($u['role'], $roles, true)) {
            http_response_code(403);
            view('admin/forbidden', ['user' => $u], 'admin/layout');
            exit;
        }
        return $u;
    }

    public static function publicUser(array $u): array
    {
        $dealer = null;
        if (!empty($u['dealer_id'])) {
            $dealer = DB::one('SELECT id, business_name, place, city, pincode, whatsapp, gstin, status FROM dealers WHERE id = ?', [$u['dealer_id']]);
        }
        return [
            'id' => (int)$u['id'],
            'role' => $u['role'],
            'name' => $u['name'],
            'mobile' => $u['mobile'],
            'email' => $u['email'],
            'city' => $u['city'],
            'pincode' => $u['pincode'],
            'lang' => $u['lang'],
            'property_type' => $u['property_type'],
            'monthly_bill' => $u['monthly_bill'],
            'battery_info' => $u['battery_info'],
            'profile_complete' => !empty($u['name']),
            'dealer' => $dealer,
        ];
    }
}
