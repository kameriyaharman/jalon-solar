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
        ? "Jalon Solar Energy collects your name, mobile number, address and product details to process orders, register warranties and provide service. Warranty registrations include an installation video recorded by your installer, which is used only to verify the installation.\n\nWe send order, warranty and service updates on WhatsApp / SMS to the number you provide. We do not sell your data. You can ask us to delete your account by writing to " . setting('company_email') . '.'
        : "Prices include GST unless stated. Delivery charges depend on pincode. Warranty is as per company warranty policy and starts from the verified installation date. Warranty registration requires the mandatory installation checklist (ACDB, DCDB, voltage protector, DC MCB on battery, earthing kit) and an installation video of at least 1 minute.";
}
