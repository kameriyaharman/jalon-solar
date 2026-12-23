<?php

final class I18n
{
    private static ?string $lang = null;
    private static array $strings = [];

    public static function lang(): string
    {
        if (self::$lang === null) {
            $l = $_GET['lang'] ?? $_COOKIE['lang'] ?? null;
            if (!$l && ($u = Auth::user())) {
                $l = $u['lang'];
            }
            self::$lang = in_array($l, ['en', 'hi'], true) ? $l : 'en';
        }
        return self::$lang;
    }

    public static function set(string $l): void
    {
        self::$lang = $l === 'hi' ? 'hi' : 'en';
        setcookie('lang', self::$lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    }

    /** Built-in texts of a language, with the texts edited in CRM → Website content on top. */
    public static function load(string $lang): array
    {
        $base = require APP_ROOT . '/lang/' . $lang . '.php';
        $ov = json_decode((string)Settings::get('txt_' . $lang, ''), true);
        return is_array($ov) ? array_merge($base, array_filter($ov, fn($v) => is_string($v) && trim($v) !== '')) : $base;
    }

    /** Built-in texts only (used by the CRM to show defaults). */
    public static function defaults(string $lang): array
    {
        return require APP_ROOT . '/lang/' . $lang . '.php';
    }

    public static function t(string $key, array $vars = []): string
    {
        $lang = self::lang();
        if (!isset(self::$strings[$lang])) {
            self::$strings[$lang] = self::load($lang);
            if ($lang !== 'en') {
                self::$strings['en'] = self::$strings['en'] ?? self::load('en');
            }
        }
        $s = self::$strings[$lang][$key] ?? self::$strings['en'][$key] ?? $key;
        foreach ($vars as $k => $v) {
            $s = str_replace('{' . $k . '}', (string)$v, $s);
        }
        return $s;
    }
}

function t(string $key, array $vars = []): string
{
    return I18n::t($key, $vars);
}

/** Picks name_hi / name_en style columns. */
function tr(array $row, string $field): string
{
    if (I18n::lang() === 'hi' && !empty($row[$field . '_hi'])) {
        return (string)$row[$field . '_hi'];
    }
    return (string)($row[$field . '_en'] ?? '');
}
