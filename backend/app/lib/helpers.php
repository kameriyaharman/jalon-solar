<?php

function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = config('app_url');
    if (!$base) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = $scheme . '://' . $host;
    }
    return $base . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = APP_ROOT . '/public/assets/' . ltrim($path, '/');
    $v = file_exists($file) ? filemtime($file) : 1;
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_ok($data = [], int $code = 200): never
{
    json_out(['ok' => true] + (is_array($data) ? $data : ['data' => $data]), $code);
}

function api_error(string $message, int $code = 400, array $extra = []): never
{
    json_out(['ok' => false, 'error' => $message] + $extra, $code);
}

/** Request body as array (JSON or form). */
function input(): array
{
    static $in = null;
    if ($in === null) {
        $in = $_POST;
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($ct, 'application/json')) {
            $raw = file_get_contents('php://input');
            $j = json_decode($raw ?: '[]', true);
            $in = is_array($j) ? $j : [];
        }
    }
    return $in;
}

function in(string $key, $default = null)
{
    $i = input();
    $v = $i[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function require_fields(array $data, array $fields): void
{
    foreach ($fields as $f) {
        if (!isset($data[$f]) || (is_string($data[$f]) && trim($data[$f]) === '')) {
            api_error("Field '$f' is required", 422, ['field' => $f]);
        }
    }
}

function clean_mobile(?string $m): string
{
    $d = preg_replace('/\D+/', '', (string)$m);
    if (strlen($d) === 12 && str_starts_with($d, '91')) {
        $d = substr($d, 2);
    }
    if (strlen($d) === 11 && $d[0] === '0') {
        $d = substr($d, 1);
    }
    return $d;
}

function valid_mobile(?string $m): bool
{
    return (bool)preg_match('/^[6-9]\d{9}$/', clean_mobile($m));
}

function mask_mobile(?string $m): string
{
    $d = clean_mobile($m);
    if (strlen($d) !== 10) {
        return (string)$m;
    }
    return substr($d, 0, 2) . 'XXX X' . substr($d, 6);
}

function money($n, bool $symbol = true): string
{
    if ($n === null || $n === '') {
        return '—';
    }
    $n = (float)$n;
    $neg = $n < 0;
    $n = abs(round($n));
    $s = (string)(int)$n;
    if (strlen($s) > 3) {
        $last3 = substr($s, -3);
        $rest = substr($s, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $s = $rest . ',' . $last3;
    }
    return ($neg ? '− ' : '') . ($symbol ? '₹' : '') . $s;
}

function fmt_date(?string $d, string $f = 'd M Y'): string
{
    return $d ? date($f, strtotime($d)) : '—';
}

function time_ago(?string $d): string
{
    if (!$d) {
        return '—';
    }
    $s = time() - strtotime($d);
    if ($s < 60) return 'just now';
    if ($s < 3600) return floor($s / 60) . ' min';
    if ($s < 86400) return floor($s / 3600) . ' hrs';
    return floor($s / 86400) . ' days';
}

function duration_fmt(?int $sec): string
{
    if (!$sec) return '—';
    return floor($sec / 60) . ':' . str_pad((string)($sec % 60), 2, '0', STR_PAD_LEFT);
}

function random_token(int $bytes = 16): string
{
    return bin2hex(random_bytes($bytes));
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = random_token();
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)$t)) {
        http_response_code(419);
        exit('Session expired. Please go back and refresh the page.');
    }
}

function flash(string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function view(string $name, array $data = [], ?string $layout = null): void
{
    extract($data);
    ob_start();
    require APP_ROOT . '/views/' . $name . '.php';
    $content = ob_get_clean();
    if ($layout) {
        require APP_ROOT . '/views/' . $layout . '.php';
    } else {
        echo $content;
    }
}

function partial(string $name, array $data = []): void
{
    extract($data);
    require APP_ROOT . '/views/' . $name . '.php';
}

function next_number(string $prefix, string $table, string $col, int $pad = 5): string
{
    // e.g. WR-26-00418 — sequence per year
    $yy = date('y');
    $like = $prefix . '-' . $yy . '-%';
    $last = DB::val("SELECT $col FROM $table WHERE $col LIKE ? ORDER BY id DESC LIMIT 1", [$like]);
    $n = $last ? ((int)substr($last, strrpos($last, '-') + 1)) + 1 : 1;
    return $prefix . '-' . $yy . '-' . str_pad((string)$n, $pad, '0', STR_PAD_LEFT);
}

function save_uploaded_file(array $file, string $subdir = 'files', array $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf']): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return null;
    }
    $dir = STORAGE . '/uploads/' . $subdir . '/' . date('Ym');
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = random_token(10) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return null;
    }
    return $subdir . '/' . date('Ym') . '/' . $name;
}

function file_url(?string $rel): ?string
{
    return $rel ? '/media/' . $rel : null;
}

function setting(string $key, $default = null)
{
    return Settings::get($key, $default);
}

function wa_link(string $number, string $text = ''): string
{
    $n = preg_replace('/\D/', '', $number);
    if (strlen($n) === 10) $n = '91' . $n;
    return 'https://wa.me/' . $n . ($text ? '?text=' . rawurlencode($text) : '');
}

/** Terms / privacy text: CRM → Settings, or the default below. */
function legal_text(string $kind): string
{
    $t = trim((string)setting($kind === 'privacy' ? 'privacy_text' : 'terms_text', ''));
    if ($t !== '') {
        return $t;
    }
    return $kind === 'privacy'
        ? 'COMPANY POLICY

IMPORTANT (IP21): Install indoor, in a dry place only. Do not keep a water bottle or cloth on top.

HOW TO CLAIM WARRANTY
1. Customer sends a video of the serial number and the fault.
2. Company engineer checks the video and tells if it is in warranty.
3. If in warranty, customer sends the machine to the service centre.
4. Transport both ways is paid by the customer.
5. Repair takes 7 to 30 days. Only parts are free. Service and transport charges are paid by the customer.

YOUR DATA
We use your name, mobile number, address and product details only for warranty and service. We do not sell your data.

All disputes are subject to Ambala jurisdiction only.'
        : 'WARRANTY TERMS

WHAT IS COVERED
• PCB burnt on its own
• MPPT board failure
• IGBT failure on its own
• Cooling fan stopped on its own

WHAT IS NOT COVERED
• Battery failure
• Broken display
• Body rust
• Burnt wires

WARRANTY IS VOID IF ANY ONE OF THESE HAPPENS
1. Water damage: this inverter is IP21, for indoor dry place only. No warranty if water, rain, moisture, roof leak or bathroom water goes inside.
2. Seal broken: customer or local mechanic opened the inverter.
3. Wrong wiring: AC / DC reversed, no earthing, or no ACDB / DCDB box installed.
4. Damage from lightning, surge or high voltage.
5. Damage from rat, lizard or insect inside.
6. Overload: running more load than the inverter capacity.
7. Wrong battery voltage used.
8. Kept in a dusty or damp place (near bathroom, kitchen or open area).
9. No voltage protector / no stabilizer / no lightning arrester.
10. No bill or no warranty card, or serial number erased.

All disputes are subject to Ambala jurisdiction only.';
}
