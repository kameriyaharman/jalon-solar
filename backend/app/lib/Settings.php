<?php

final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (DB::all('SELECT `key`,`value` FROM settings') as $r) {
                    self::$cache[$r['key']] = $r['value'];
                }
            } catch (Throwable $e) {
                // table may not exist yet during install
            }
        }
        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        $env = getenv(strtoupper($key));
        if ($env !== false && $env !== '') {
            return $env;
        }
        $v = self::all()[$key] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    public static function set(string $key, $value): void
    {
        DB::run('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)', [$key, (string)$value]);
        self::$cache = null;
    }
}
