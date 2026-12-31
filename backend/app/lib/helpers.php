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
    // Default text lives in app/legal/*.txt (client's warranty terms and company policy).
    return trim((string)@file_get_contents(APP_ROOT . '/app/legal/' . ($kind === 'privacy' ? 'policy' : 'terms') . '.txt'));
}

/** Small inline SVG icon for the website (stroke icons, inherit currentColor). */
function ic(string $name, int $size = 20): string
{
    static $p = [
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'cart' => '<path d="M3 4h2l2.4 11h10.2L20 8H6.2"/><circle cx="9" cy="19.5" r="1.5"/><circle cx="17" cy="19.5" r="1.5"/>',
        'grid' => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'down' => '<path d="m6 9 6 6 6-6"/>',
        'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'left' => '<path d="m15 6-6 6 6 6"/>',
        'right' => '<path d="m9 6 6 6-6 6"/>',
        'bill' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'cash' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>',
        'truck' => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'star' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z" fill="currentColor"/>',
        'shield' => '<path d="M12 3 5 6v5c0 4.5 3 8.5 7 10 4-1.5 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/>',
        'headset' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/>',
        'flag' => '<path d="M5 21V4m0 0h11l-2 4 2 4H5"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'video' => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3"/>',
        'app' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        'wa' => '<path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 .8a4 4 0 0 1-1.8-1.8l.8-1-1-2z"/>',
        'calc' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 12h.01M12 12h.01M16 12h.01M8 16h.01M12 16h.01M16 16h.01"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'tray' => '<path d="M3 8h18v8H3z"/><path d="M7 8v8M11 8v8M15 8v8M19 8v8"/>',
        'rail' => '<path d="M3 9h18v6H3z"/><path d="M3 11h18M3 13h18"/><circle cx="7" cy="12" r=".6"/><circle cx="17" cy="12" r=".6"/>',
    ];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

/** Link for a downloads row: the uploaded file, or the built-in warranty policy & T&C PDF. */
function download_url(array $d): ?string
{
    if (!empty($d['file'])) return '/download/' . (int)$d['id'];
    if (stripos((string)$d['title_en'], 'warranty policy') === 0) return '/warranty-policy.pdf';
    return null;
}

/**
 * URL of a product photo. Photos uploaded from the CRM live in STORAGE/uploads/pimg (kept across deploys);
 * the built-in ones are under public/assets/img.
 */
function product_img(?string $path, bool $absolute = false): string
{
    $path = $path ?: 'logo.jpg';
    $u = str_starts_with($path, 'pimg/') ? '/' . $path : asset('img/' . $path);
    return $absolute ? url($u) : $u;
}

/** All photos of a product: main image first, then the gallery (JSON list), without duplicates. */
function product_photos(array $p): array
{
    $list = array_merge([$p['image'] ?? null], json_decode((string)($p['gallery'] ?? ''), true) ?: []);
    return array_values(array_unique(array_filter($list, fn($v) => is_string($v) && $v !== '')));
}


/** Photos that change on the right of the home banner: edited in CRM → Website content. */
function hero_slides(): array
{
    $rows = json_decode((string)setting('hero_slides', ''), true);
    if (is_array($rows) && $rows) {
        return array_values(array_filter($rows, fn($r) => !empty($r['img'])));
    }
    return [
        ['img' => 'hero/s01-inverter-ip65.png', 'href' => '/inverters?ip=65', 'label' => 'Hybrid solar inverter (IP 65)', 'tag' => 'IP65'],
        ['img' => 'hero/s02-inverter-gen10.png', 'href' => '/inverters?ip=21', 'label' => 'Hybrid solar inverter'],
        ['img' => 'hero/s03-inverter-lcd.png', 'href' => '/inverters?ip=21', 'label' => 'Hybrid solar inverter'],
        ['img' => 'hero/s04b-solar-drive-2.png', 'href' => '/vfd', 'label' => 'Solar drive / VFD'],
        ['img' => 'hero/s04-solar-drive.png', 'href' => '/vfd', 'label' => 'Solar drive / VFD'],
        ['img' => 'hero/s05-acdb-dcdb.png', 'href' => '/accessories?sub=distribution', 'label' => 'ACDB / DCDB'],
        ['img' => 'hero/s06b-acdb-meter.png', 'href' => '/accessories?sub=distribution', 'label' => 'ACDB / DCDB with meter'],
        ['img' => 'hero/s06-solar-wire.png', 'href' => '/shop?q=wire', 'label' => 'Solar wire AC & DC'],
        ['img' => 'hero/s07-voltage-protector.png', 'href' => '/shop?q=protector', 'label' => 'Voltage protector'],
        ['img' => 'hero/s08-mc4.png', 'href' => '/shop?q=MC4', 'label' => 'MC4 connectors'],
        ['img' => 'hero/s09-spd.png', 'href' => '/shop?q=SPD', 'label' => 'SPD AC & DC'],
        ['img' => 'hero/s10-dc-mcb.png', 'href' => '/shop?q=MCB', 'label' => 'DC MCB'],
    ];
}

/** Website texts that can be edited in CRM → Website content, grouped for the form. */
function editable_texts(): array
{
    return [
        'Home banner' => ['s1_t', 's1_d', 'shop_now', 'which_inverter'],
        'Badges strip' => ['bd_msme', 'bd_msme_d', 'bd_amz', 'bd_amz_d', 'bd_im', 'bd_im_d', 'bd_fk', 'bd_fk_d', 'tr3', 'tr3d', 'tr4', 'tr4d', 'tech_support_top'],
        'Category tiles' => ['shop_by_categories', 'tl_i1', 'tl_i2', 'tl_i3', 'tl_i4', 'tl_i5', 'tl_i6', 'tl_i7', 'tl_i8', 'tl_i9', 'tl_d10', 'tl_d15', 'tl_d25', 'tl_d40', 'tl_d50', 'tl_d100', 'ct_acdb', 'ct_mcb', 'ct_fuse_h', 'ct_spd_acdc', 'ct_wire_acdc', 'ct_mc4', 'ct_tray_din', 'ct_ovp', 'ct_earth_la', 'ct_earth_d', 'tl_earth_wire', 'tl_lugs', 'tl_pipe', 'tl_ties', 'tl_vfdbox'],
        'All categories menu' => ['ct_ip21_12', 'ct_ip21_24', 'ct_ip21_48', 'ct_ip65_48', 'ct_vfd'],
        'Home sections' => ['all_products', 'latest_products', 'p1_k', 'p1_t', 'p1_d', 'p2_k', 'p2_t', 'p2_d', 'ew_k', 'ew_t', 'ew_d', 'ew_s1', 'ew_s2', 'ew_s3', 'g1', 'g1d', 'g2', 'g2d', 'g3', 'g3d'],
        'Product page' => ['incl_gst', 'gst_incl', 'delivery_days', 'charges_pin', 'wty_policy_terms', 'add_to_cart', 'buy_now'],
        'Footer & SEO' => ['footer_about', 'support_hours', 'sh', 'tr6', 'tr6d', 'meta_title', 'meta_desc'],
    ];
}
