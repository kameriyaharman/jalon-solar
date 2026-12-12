<?php
/**
 * Configuration. Values come from environment variables (Railway) or from
 * app/config.local.php (shared hosting — copy config.local.example.php).
 */
function config(string $key, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $local = file_exists(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
        $env = static fn(string $k, $d = null) => ($v = getenv($k)) !== false && $v !== '' ? $v : $d;

        // Railway MySQL plugin exposes MYSQL_URL / MYSQLHOST etc.
        $url = $env('MYSQL_URL') ?: $env('DATABASE_URL');
        $parsed = $url ? parse_url($url) : [];

        $cfg = array_merge([
            'app_url'   => rtrim((string)$env('APP_URL', ''), '/'),
            'debug'     => $env('APP_DEBUG', '0') === '1',
            'app_key'   => $env('APP_KEY', 'change-me-in-production-please'),
            'db_host'   => $env('DB_HOST', $parsed['host'] ?? $env('MYSQLHOST', '127.0.0.1')),
            'db_port'   => (int)$env('DB_PORT', $parsed['port'] ?? $env('MYSQLPORT', 3306)),
            'db_name'   => $env('DB_NAME', isset($parsed['path']) ? ltrim($parsed['path'], '/') : $env('MYSQLDATABASE', 'jalon')),
            'db_user'   => $env('DB_USER', $parsed['user'] ?? $env('MYSQLUSER', 'jalon')),
            'db_pass'   => $env('DB_PASS', isset($parsed['pass']) ? urldecode($parsed['pass']) : $env('MYSQLPASSWORD', 'jalon')),
            'admin_email'    => $env('ADMIN_EMAIL', 'admin@jalonsolarenergy.com'),
            'admin_password' => $env('ADMIN_PASSWORD', ''),
            'app_download_url' => $env('APP_DOWNLOAD_URL', ''),
        ], $local);
    }
    return $cfg[$key] ?? $default;
}
