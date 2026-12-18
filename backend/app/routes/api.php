<?php
/** @var Router $router */

// ---------------------------------------------------------------- config & catalogue
$router->get('/api/health', fn() => api_ok(['time' => date('c')]));

$router->get('/api/config', function () {
    api_ok([
        'company' => [
            'name' => setting('company_name'),
            'address' => setting('company_address'),
            'toll_free' => setting('toll_free'),
            'tech_support' => setting('tech_support'),
            'sales' => setting('sales_phones'),
            'email' => setting('company_email'),
            'whatsapp' => setting('company_whatsapp'),
        ],
        'min_video_seconds' => (int)setting('min_video_seconds', 60),
        'max_video_mb' => (int)setting('max_video_mb', 500),
        'chunk_size' => Uploads::CHUNK_SIZE,
        'checklist' => array_map(fn($k, $v) => ['key' => $k, 'en' => $v[0], 'hi' => $v[1]], array_keys(Warranty::CHECKS), Warranty::CHECKS),
        'google_client_id' => setting('google_client_id'),
        'razorpay_key_id' => setting('razorpay_key_id'),
        'block_unknown_serial' => setting('block_unknown_serial', '1') === '1',
        'app_download_url' => config('app_download_url') ?: url('/app'),
        'website_url' => url('/'),
        'qr' => ['app' => url('/api/qr.png?t=app'), 'web' => url('/api/qr.png?t=web')],
    ]);
});

// QR codes for "scan to download the app / open the company website" (only these two links, never arbitrary text).
$router->get('/api/qr.png', function () {
    $link = ($_GET['t'] ?? '') === 'app' ? (config('app_download_url') ?: url('/app')) : url('/');
    $png = (new Mpdf\QrCode\Output\Png())->output(new Mpdf\QrCode\QrCode($link, 'M'), 480);
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=3600');
    echo $png;
    exit;
});

$router->get('/api/categories', function () {
    $rows = DB::all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count FROM categories c ORDER BY sort');
    api_ok(['categories' => array_map(fn($c) => [
        'id' => (int)$c['id'], 'slug' => $c['slug'], 'name' => $c['name_en'], 'name_hi' => $c['name_hi'],
        'subtitle' => $c['subtitle_en'], 'subtitle_hi' => $c['subtitle_hi'], 'image' => $c['image'] ? url('/assets/img/' . $c['image']) : null,
        'product_count' => (int)$c['product_count'],
    ], $rows)]);
});

$router->get('/api/products', function () {
    $u = Auth::user();
    $f = ['category' => $_GET['category'] ?? null, 'q' => $_GET['q'] ?? null, 'volt' => isset($_GET['volt']) ? explode(',', $_GET['volt']) : null,
          'cap' => isset($_GET['cap']) ? explode(',', $_GET['cap']) : null, 'min' => $_GET['min'] ?? null, 'max' => $_GET['max'] ?? null,
          'sub' => $_GET['sub'] ?? null, 'sort' => $_GET['sort'] ?? null, 'bestseller' => $_GET['bestseller'] ?? null];
    api_ok(['products' => array_map(fn($p) => Store::toApi($p, $u), Store::products($f))]);
});

$router->get('/api/products/{slug}', function ($slug) {
    $p = Store::product($slug);
    if (!$p) api_error('Product not found', 404);
    $related = Store::products(['category' => $p['category_slug'], 'limit' => 8]);
    api_ok(['product' => Store::toApi($p, Auth::user()), 'related' => array_map(fn($r) => Store::toApi($r), array_values(array_filter($related, fn($r) => $r['id'] != $p['id'])))]);
});

$router->post('/api/calculator', fn() => api_ok(['result' => Store::calculate((array)in('appliances', []))]));
$router->post('/api/savings', fn() => api_ok(['result' => Store::savings((float)in('monthly_bill', 2500), (float)in('roof_sqft', 350))]));

$router->get('/api/stores', function () {
    $stores = DB::all('SELECT id, name, address, pincode, phone, lat, lng, "company" AS type FROM stores WHERE is_active = 1');
    $dealers = DB::all("SELECT id, business_name AS name, CONCAT_WS(', ', place, city) AS address, pincode, whatsapp AS phone, lat, lng, 'dealer' AS type FROM dealers WHERE status = 'active' AND show_in_locator = 1");
    $all = array_merge($stores, $dealers);
    $pin = preg_replace('/\D/', '', $_GET['pincode'] ?? '');
    if ($pin) {
        usort($all, fn($a, $b) => abs((int)$a['pincode'] - (int)$pin) <=> abs((int)$b['pincode'] - (int)$pin));
    }
    api_ok(['stores' => array_map(fn($s) => $s + ['map_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($s['name'] . ' ' . $s['address'] . ' ' . $s['pincode'])], $all)]);
});

$router->get('/api/downloads', function () {
    $u = Auth::user();
    $rows = DB::all('SELECT * FROM downloads ORDER BY sort');
    api_ok(['downloads' => array_map(fn($d) => [
        'id' => (int)$d['id'], 'title' => $d['title_en'], 'title_hi' => $d['title_hi'], 'subtitle' => $d['subtitle'],
        'dealer_only' => (bool)$d['dealer_only'],
        'url' => ($d['file'] && (!$d['dealer_only'] || ($u && in_array($u['role'], ['dealer', 'admin'], true)))) ? url('/download/' . $d['id']) : null,
    ], $rows)]);
});

$router->post('/api/contact', function () {
    $d = input();
    require_fields($d, ['name', 'mobile']);
    DB::insert('contact_messages', ['name' => mb_substr($d['name'], 0, 120), 'mobile' => clean_mobile($d['mobile']), 'role' => $d['role'] ?? null, 'message' => $d['message'] ?? null, 'kind' => $d['kind'] ?? 'contact']);
    api_ok(['message' => 'Thank you! Our team will call you soon.']);
});

$router->get('/api/warranty-check', function () {
    $sn = Warranty::normalizeSerial((string)($_GET['sn'] ?? ''));
    $wr = DB::one("SELECT * FROM warranty_registrations WHERE serial_no = ? ORDER BY FIELD(status,'verified','pending','invalid','draft'), id DESC LIMIT 1", [$sn]);
    if (!$wr) api_ok(['found' => false]);
    api_ok(['found' => true, 'warranty' => [
        'wr_no' => $wr['wr_no'], 'status' => $wr['status'], 'validity' => Warranty::validity($wr), 'item_name' => $wr['item_name'],
        'capacity' => $wr['capacity'], 'volt' => $wr['volt'], 'serial_no' => $wr['serial_no'], 'warranty_start' => $wr['warranty_start'], 'warranty_end' => $wr['warranty_end'],
        'customer' => mb_substr($wr['customer_name'], 0, 1) . str_repeat('*', max(0, mb_strlen($wr['customer_name']) - 1)),
    ]]);
});

// ---------------------------------------------------------------- auth
$router->post('/api/auth/otp', function () {
    $m = clean_mobile((string)in('mobile'));
    if (!valid_mobile($m)) api_error('Enter a valid 10-digit mobile number');
    $r = Otp::send($m);
    api_ok(['message' => 'OTP sent to ' . mask_mobile($m), 'resend_in' => 30, 'dev_otp' => $r['dev_otp']]);
});

// ---- mobile + password login (app). OTP endpoints stay for the website.
$router->post('/api/auth/login', function () {
    $m = clean_mobile((string)in('mobile'));
    $pass = (string)in('password', '');
    if (!valid_mobile($m) || $pass === '') api_error('Mobile number aur password dono daalein / Enter mobile number and password');
    if ((int)DB::val('SELECT COUNT(*) FROM login_attempts WHERE mobile = ? AND created_at > NOW() - INTERVAL 15 MINUTE', [$m]) >= 8) {
        api_error('Bahut baar galat password. 15 minute baad try karein / Too many wrong attempts, try again in 15 minutes', 429);
    }
    $u = DB::one('SELECT * FROM users WHERE mobile = ?', [$m]);
    if (!$u || empty($u['password_hash'])) {
        // Client (18 Dec): no head-office line here. Admin can set the password in CRM → Dealers (🔑).
        if ($u) api_error('Galat mobile number ya password / Wrong mobile number or password', 401);
        api_error('Yeh number registered nahi hai. Pehle Register karein / This number is not registered — please register', 404);
    }
    if (!password_verify($pass, $u['password_hash'])) {
        DB::insert('login_attempts', ['mobile' => $m, 'ip' => $_SERVER['REMOTE_ADDR'] ?? null]);
        api_error('Galat password / Wrong password', 401);
    }
    if ($u['status'] !== 'active') api_error('This account is blocked. Please call ' . setting('toll_free'), 403);
    DB::run('DELETE FROM login_attempts WHERE mobile = ?', [$m]);
    $token = Auth::issueToken((int)$u['id'], (string)in('device', 'app'));
    api_ok(['token' => $token, 'user' => Auth::publicUser($u)]);
});

$router->post('/api/auth/register', function () {
    $m = clean_mobile((string)in('mobile'));
    $name = trim((string)in('name', ''));
    $pass = (string)in('password', '');
    $role = in_array(in('role'), ['installer', 'dealer', 'customer'], true) ? in('role') : 'customer';
    if (mb_strlen($name) < 2) api_error('Apna naam daalein / Enter your name');
    if (!valid_mobile($m)) api_error('10 ank ka mobile number daalein / Enter a valid 10-digit mobile number');
    if (strlen($pass) < 6) api_error('Password kam se kam 6 akshar ka ho / Password must be at least 6 characters');
    if (DB::val('SELECT id FROM users WHERE mobile = ?', [$m])) api_error('Yeh number pehle se registered hai. Login karein / This number is already registered — please log in', 409);
    $did = null;
    if ($role === 'dealer') {
        $firm = trim((string)in('business_name', '')) ?: $name;
        $did = DB::insert('dealers', ['business_name' => $firm, 'owner_name' => $name, 'place' => trim((string)in('city', '')) ?: null, 'city' => trim((string)in('city', '')) ?: null,
            'pincode' => trim((string)in('pincode', '')) ?: null, 'whatsapp' => $m, 'lang' => in('lang') === 'en' ? 'en' : 'hi', 'status' => 'active']);
    }
    $id = DB::insert('users', ['role' => $role, 'name' => $name, 'mobile' => $m, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'dealer_id' => $did,
        'city' => trim((string)in('city', '')) ?: null, 'pincode' => trim((string)in('pincode', '')) ?: null, 'lang' => in('lang') === 'en' ? 'en' : 'hi']);
    $u = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
    $token = Auth::issueToken((int)$id, (string)in('device', 'app'));
    api_ok(['token' => $token, 'user' => Auth::publicUser($u), 'is_new' => true]);
});

// Terms & privacy text, editable in CRM → Settings.
$router->get('/api/pages/{kind}', function ($kind) {
    $kind = $kind === 'privacy' ? 'privacy' : 'terms';
    api_ok(['kind' => $kind, 'title' => $kind === 'privacy' ? 'Privacy Policy' : 'Terms & Conditions', 'text' => legal_text($kind)]);
});

$router->post('/api/auth/verify', function () {
    $m = clean_mobile((string)in('mobile'));
    if (!Otp::verify($m, (string)in('otp'))) api_error('Wrong or expired OTP', 401);
    $u = Otp::loginUser($m, (string)in('role', 'customer'));
    $isNew = !empty($u['_new']);
    $wanted = $u['_role_wanted'] ?? null;
    $token = Auth::issueToken((int)$u['id'], (string)in('device', 'app'));
    $u = DB::one('SELECT * FROM users WHERE id = ?', [$u['id']]);
    api_ok(['token' => $token, 'user' => Auth::publicUser($u), 'is_new' => $isNew,
        'notice' => ($wanted && in_array($wanted, ['dealer', 'installer'], true) && $u['role'] === 'customer')
            ? 'Dealer / installer login head office se activate hota hai. Dealer banne ke liye form bharein ya ' . setting('toll_free') . ' par call karein.' : null]);
});

$router->post('/api/auth/google', function () {
    $idToken = (string)in('id_token');
    $clientId = setting('google_client_id');
    if (!$clientId) api_error('Google login is not configured yet');
    $res = @file_get_contents('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken));
    $j = json_decode((string)$res, true);
    if (!$j || ($j['aud'] ?? '') !== $clientId || empty($j['email'])) api_error('Google sign-in failed', 401);
    $u = DB::one('SELECT * FROM users WHERE google_id = ? OR email = ?', [$j['sub'], $j['email']]);
    if (!$u) {
        $id = DB::insert('users', ['google_id' => $j['sub'], 'email' => $j['email'], 'name' => $j['name'] ?? null, 'role' => 'customer']);
        $u = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
    } elseif (!$u['google_id']) {
        DB::run('UPDATE users SET google_id = ? WHERE id = ?', [$j['sub'], $u['id']]);
    }
    api_ok(['token' => Auth::issueToken((int)$u['id'], 'google'), 'user' => Auth::publicUser($u)]);
});

$router->post('/api/auth/logout', function () {
    Auth::revokeToken();
    api_ok();
});

$router->get('/api/me', function () {
    $u = Auth::requireApi();
    $unread = (int)DB::val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]);
    api_ok(['user' => Auth::publicUser($u), 'unread_notifications' => $unread]);
});

$router->put('/api/me', function () {
    $u = Auth::requireApi();
    $d = input();
    $upd = [];
    foreach (['name', 'city', 'pincode', 'property_type', 'monthly_bill', 'battery_info'] as $f) {
        if (array_key_exists($f, $d)) $upd[$f] = mb_substr(trim((string)$d[$f]), 0, 120) ?: null;
    }
    if (isset($d['lang'])) $upd['lang'] = $d['lang'] === 'en' ? 'en' : 'hi';
    if (isset($d['email']) && filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $upd['email'] = $d['email'];
    if ($upd) DB::update('users', $upd, 'id = ?', [$u['id']]);
    api_ok(['user' => Auth::publicUser(DB::one('SELECT * FROM users WHERE id = ?', [$u['id']]))]);
});

$router->get('/api/notifications', function () {
    $u = Auth::requireApi();
    api_ok(['notifications' => DB::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$u['id']])]);
});
$router->post('/api/notifications/read', function () {
    $u = Auth::requireApi();
    DB::run('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$u['id']]);
    api_ok();
});

// ---------------------------------------------------------------- wishlist & addresses
$router->get('/api/wishlist', function () {
    $u = Auth::requireApi();
    $rows = DB::all('SELECT p.*, c.slug AS category_slug FROM wishlist w JOIN products p ON p.id = w.product_id JOIN categories c ON c.id = p.category_id WHERE w.user_id = ? ORDER BY w.created_at DESC', [$u['id']]);
    api_ok(['products' => array_map(fn($p) => Store::toApi($p, $u), $rows)]);
});
$router->post('/api/wishlist/{id}', function ($id) {
    $u = Auth::requireApi();
    DB::run('INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)', [$u['id'], (int)$id]);
    api_ok();
});
$router->delete('/api/wishlist/{id}', function ($id) {
    $u = Auth::requireApi();
    DB::run('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?', [$u['id'], (int)$id]);
    api_ok();
});

$router->get('/api/addresses', function () {
    $u = Auth::requireApi();
    api_ok(['addresses' => DB::all('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC', [$u['id']])]);
});
$router->post('/api/addresses', function () {
    $u = Auth::requireApi();
    $d = input();
    require_fields($d, ['name', 'line', 'pincode']);
    $id = DB::insert('addresses', ['user_id' => $u['id'], 'label' => $d['label'] ?? 'Home', 'name' => $d['name'], 'mobile' => clean_mobile($d['mobile'] ?? $u['mobile']), 'line' => $d['line'], 'city' => $d['city'] ?? null, 'pincode' => preg_replace('/\D/', '', $d['pincode'])]);
    api_ok(['address' => DB::one('SELECT * FROM addresses WHERE id = ?', [$id])]);
});
$router->delete('/api/addresses/{id}', function ($id) {
    $u = Auth::requireApi();
    DB::run('DELETE FROM addresses WHERE id = ? AND user_id = ?', [(int)$id, $u['id']]);
    api_ok();
});

// ---------------------------------------------------------------- orders & payments
$router->get('/api/orders', function () {
    $u = Auth::requireApi();
    $rows = DB::all('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$u['id']]);
    $out = [];
    foreach ($rows as $o) {
        $o['items'] = DB::all('SELECT * FROM order_items WHERE order_id = ?', [$o['id']]);
        $out[] = Store::orderToApi($o);
    }
    api_ok(['orders' => $out]);
});
$router->get('/api/orders/{id}', function ($id) {
    $u = Auth::requireApi();
    $o = Store::order((int)$id);
    if (!$o || ((int)$o['user_id'] !== (int)$u['id'] && !in_array($u['role'], ['admin'], true))) api_error('Order not found', 404);
    api_ok(['order' => Store::orderToApi($o)]);
});
$router->post('/api/orders', function () {
    $u = Auth::requireApi();
    $d = input();
    $ship = $d['address'] ?? [];
    if (!empty($d['address_id'])) {
        $a = DB::one('SELECT * FROM addresses WHERE id = ? AND user_id = ?', [(int)$d['address_id'], $u['id']]);
        if ($a) $ship = $a;
    }
    $o = Store::createOrder($u, (array)($d['items'] ?? []), $ship, (string)($d['payment_method'] ?? 'cod'), $d['gstin'] ?? null, $d['notes'] ?? null);
    api_ok(['order' => Store::orderToApi($o)]);
});
$router->post('/api/orders/{id}/installation', function ($id) {
    $u = Auth::requireApi();
    $slot = mb_substr((string)in('slot'), 0, 60);
    DB::run('UPDATE orders SET installation_slot = ? WHERE id = ? AND user_id = ?', [$slot, (int)$id, $u['id']]);
    DB::insert('order_events', ['order_id' => (int)$id, 'status' => 'installation', 'note' => 'Installation booked: ' . $slot]);
    api_ok();
});

$router->post('/api/payments/razorpay/order', function () {
    $u = Auth::requireApi();
    $o = DB::one('SELECT * FROM orders WHERE id = ? AND user_id = ?', [(int)in('order_id'), $u['id']]);
    if (!$o) api_error('Order not found', 404);
    if (!setting('razorpay_key_id')) api_error('Online payment is not configured yet. Please choose Cash on delivery.');
    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_USERPWD => setting('razorpay_key_id') . ':' . setting('razorpay_key_secret'),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_POSTFIELDS => json_encode(['amount' => (int)round($o['total'] * 100), 'currency' => 'INR', 'receipt' => $o['order_no']])]);
    $j = json_decode((string)curl_exec($ch), true);
    curl_close($ch);
    if (empty($j['id'])) api_error('Could not start payment');
    DB::run('UPDATE orders SET payment_ref = ? WHERE id = ?', [$j['id'], $o['id']]);
    api_ok(['razorpay_order_id' => $j['id'], 'amount' => $j['amount'], 'key_id' => setting('razorpay_key_id')]);
});
$router->post('/api/payments/razorpay/verify', function () {
    $u = Auth::requireApi();
    $d = input();
    $o = DB::one('SELECT * FROM orders WHERE id = ? AND user_id = ?', [(int)($d['order_id'] ?? 0), $u['id']]);
    if (!$o) api_error('Order not found', 404);
    $sig = hash_hmac('sha256', $o['payment_ref'] . '|' . ($d['razorpay_payment_id'] ?? ''), (string)setting('razorpay_key_secret'));
    if (!hash_equals($sig, (string)($d['razorpay_signature'] ?? ''))) api_error('Payment verification failed');
    DB::run("UPDATE orders SET payment_status = 'paid', payment_ref = ? WHERE id = ?", [$d['razorpay_payment_id'], $o['id']]);
    DB::insert('order_events', ['order_id' => $o['id'], 'status' => 'paid', 'note' => 'Payment received']);
    api_ok();
});

// ---------------------------------------------------------------- surveys & quotations
$router->post('/api/surveys', function () {
    $u = Auth::user();
    $d = input();
    require_fields($d, ['name', 'mobile']);
    DB::insert('site_surveys', ['user_id' => $u['id'] ?? null, 'name' => $d['name'], 'mobile' => clean_mobile($d['mobile']), 'address' => $d['address'] ?? null, 'pincode' => $d['pincode'] ?? null,
        'monthly_bill' => $d['monthly_bill'] ?? null, 'roof_space' => $d['roof_space'] ?? null, 'roof_type' => $d['roof_type'] ?? null, 'need' => $d['need'] ?? null,
        'load_watts' => isset($d['load_watts']) ? (int)$d['load_watts'] : null, 'preferred_slot' => $d['preferred_slot'] ?? null]);
    api_ok(['message' => 'Free site survey booked. Our engineer will call you to confirm.']);
});
$router->get('/api/quotations', function () {
    $u = Auth::requireApi();
    $rows = DB::all('SELECT * FROM quotations WHERE user_id = ? OR mobile = ? ORDER BY id DESC', [$u['id'], $u['mobile']]);
    api_ok(['quotations' => array_map(fn($q) => ['items' => json_decode($q['items'], true)] + $q, $rows)]);
});
$router->post('/api/quotations/{id}/respond', function ($id) {
    $u = Auth::requireApi();
    $action = in('action') === 'accept' ? 'accepted' : 'discuss';
    DB::run('UPDATE quotations SET status = ?, note = ? WHERE id = ? AND (user_id = ? OR mobile = ?)', [$action, mb_substr((string)in('note', ''), 0, 255), (int)$id, $u['id'], $u['mobile']]);
    api_ok(['message' => $action === 'accepted' ? 'Quotation accepted. Our team will call you.' : 'Our team will call you to discuss.']);
});

// ---------------------------------------------------------------- service / complaints
$complaintApi = function (array $c): array {
    return [
        'id' => (int)$c['id'], 'ticket_no' => $c['ticket_no'], 'status' => $c['status'], 'problem' => $c['problem'], 'error_code' => $c['error_code'],
        'details' => $c['details'], 'serial_no' => $c['serial_no'], 'product_name' => $c['product_name'], 'visit_slot' => $c['visit_slot'],
        'technician_name' => $c['technician_name'], 'technician_mobile' => $c['technician_mobile'], 'visit_at' => $c['visit_at'],
        'report' => ['issue' => $c['report_issue'], 'action' => $c['report_action'], 'parts' => $c['report_parts'], 'charge' => $c['charge'] !== null ? (float)$c['charge'] : null],
        'rating' => $c['rating'] ? (int)$c['rating'] : null, 'feedback' => $c['feedback'], 'created_at' => $c['created_at'],
        'events' => DB::all('SELECT status, note, created_at FROM complaint_events WHERE complaint_id = ? ORDER BY id', [$c['id']]),
    ];
};
$router->get('/api/complaints', function () use ($complaintApi) {
    $u = Auth::requireApi();
    api_ok(['complaints' => array_map($complaintApi, DB::all('SELECT * FROM complaints WHERE user_id = ? OR mobile = ? ORDER BY id DESC', [$u['id'], $u['mobile']]))]);
});
$router->get('/api/complaints/{id}', function ($id) use ($complaintApi) {
    $u = Auth::requireApi();
    $c = DB::one('SELECT * FROM complaints WHERE id = ? AND (user_id = ? OR mobile = ?)', [(int)$id, $u['id'], $u['mobile']]);
    if (!$c) api_error('Not found', 404);
    api_ok(['complaint' => $complaintApi($c)]);
});
$router->post('/api/complaints', function () use ($complaintApi) {
    $u = Auth::user();
    $d = input();
    require_fields($d, ['problem']);
    $mobile = clean_mobile($d['mobile'] ?? ($u['mobile'] ?? ''));
    if (!valid_mobile($mobile)) api_error('Enter a valid mobile number');
    $sn = !empty($d['serial_no']) ? Warranty::normalizeSerial($d['serial_no']) : null;
    $wr = $sn ? DB::one("SELECT * FROM warranty_registrations WHERE serial_no = ? AND status = 'verified' ORDER BY id DESC LIMIT 1", [$sn]) : null;
    $media = [];
    foreach ($_FILES['media']['name'] ?? [] as $i => $n) {
        $f = ['name' => $n, 'tmp_name' => $_FILES['media']['tmp_name'][$i], 'error' => $_FILES['media']['error'][$i], 'size' => $_FILES['media']['size'][$i]];
        if ($p = save_uploaded_file($f, 'files', ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'mov'])) $media[] = $p;
    }
    $ticket = 'SR-' . str_pad((string)((int)DB::val('SELECT COALESCE(MAX(id),0) FROM complaints') + 1), 4, '0', STR_PAD_LEFT);
    $id = DB::insert('complaints', [
        'ticket_no' => $ticket, 'user_id' => $u['id'] ?? null, 'wr_id' => $wr['id'] ?? null, 'name' => $d['name'] ?? ($u['name'] ?? null), 'mobile' => $mobile,
        'serial_no' => $sn, 'product_name' => $d['product_name'] ?? ($wr ? trim($wr['item_name'] . ' ' . $wr['capacity'] . ' ' . $wr['volt']) : null),
        'problem' => mb_substr($d['problem'], 0, 160), 'error_code' => $d['error_code'] ?? null, 'details' => $d['details'] ?? null,
        'media' => $media ? json_encode($media) : null, 'visit_slot' => $d['visit_slot'] ?? null, 'under_warranty' => $wr ? (Warranty::validity($wr)['key'] !== 'expired' ? 1 : 0) : null,
    ]);
    DB::insert('complaint_events', ['complaint_id' => $id, 'status' => 'registered', 'note' => 'Complaint registered']);
    if ($wr) Warranty::event((int)$wr['id'], $sn, 'complaint', $ticket . ' · ' . $d['problem'], $u['id'] ?? null);
    api_ok(['complaint' => $complaintApi(DB::one('SELECT * FROM complaints WHERE id = ?', [$id])), 'message' => "Complaint registered. Ticket $ticket"]);
});
$router->post('/api/complaints/{id}/rating', function ($id) {
    $u = Auth::requireApi();
    $r = max(1, min(5, (int)in('rating')));
    DB::run('UPDATE complaints SET rating = ?, feedback = ? WHERE id = ? AND (user_id = ? OR mobile = ?)', [$r, mb_substr((string)in('feedback', ''), 0, 255), (int)$id, $u['id'], $u['mobile']]);
    api_ok(['message' => 'Thank you for your feedback!']);
});

// ---------------------------------------------------------------- customer devices (verified warranties)
$router->get('/api/devices', function () {
    $u = Auth::requireApi();
    $rows = DB::all("SELECT w.*, NULL AS installer_name, NULL AS verifier_name FROM warranty_registrations w WHERE (w.customer_user_id = ? OR w.customer_whatsapp = ?) AND w.status IN ('pending','verified','invalid') ORDER BY w.id DESC", [$u['id'], $u['mobile']]);
    api_ok(['devices' => array_map(function ($w) {
        $a = Warranty::toApi($w, true);
        $a['installer'] = $w['installer_id'] ? DB::val('SELECT COALESCE(d.business_name, u.name) FROM users u LEFT JOIN dealers d ON d.id = u.dealer_id WHERE u.id = ?', [$w['installer_id']]) : null;
        return $a;
    }, $rows)]);
});
// Customer self-registration (scan serial + bill photo) — verified by head office from the bill.
$router->post('/api/devices/register', function () {
    $u = Auth::requireApi();
    $d = input();
    $bill = isset($_FILES['bill_photo']) ? save_uploaded_file($_FILES['bill_photo'], 'files') : null;
    if (!$bill) api_error('Bill photo upload karein / Upload the bill photo');
    $d['bill_photo'] = $bill;
    $d['customer_name'] = $d['customer_name'] ?? $u['name'] ?? 'Customer';
    $d['customer_whatsapp'] = $d['customer_whatsapp'] ?? $u['mobile'];
    $wr = Warranty::submit($u, $d);
    api_ok(['warranty' => Warranty::toApi($wr, true), 'message' => 'Registration sent for verification (' . $wr['wr_no'] . ')']);
});

// ---------------------------------------------------------------- installer / dealer: warranty registration
$router->get('/api/warranty/lookup', function () {
    Auth::requireApi(['installer', 'dealer', 'customer', 'admin', 'verifier']);
    api_ok(['lookup' => Warranty::lookupSerial((string)($_GET['sn'] ?? ''))]);
});

$router->post('/api/uploads', function () {
    $u = Auth::requireApi(['installer', 'dealer', 'admin']);
    api_ok(Uploads::init($u, input()));
});
$router->get('/api/uploads/{id}', function ($id) {
    $u = Auth::requireApi();
    api_ok(Uploads::status($u, $id));
});
$router->post('/api/uploads/{id}/chunk', function ($id) {
    $u = Auth::requireApi();
    api_ok(Uploads::chunk($u, $id, (int)($_GET['offset'] ?? 0)));
});

$router->post('/api/warranty', function () {
    $u = Auth::requireApi(['installer', 'dealer']);
    $wr = Warranty::submit($u, input());
    api_ok(['warranty' => Warranty::toApi($wr, true), 'message' => 'Bhej diya gaya! ' . $wr['wr_no'] . ' · verification baaki']);
});

$router->get('/api/warranty', function () {
    $u = Auth::requireApi(['installer', 'dealer']);
    $where = $u['role'] === 'dealer' ? 'w.dealer_id = ?' : '(w.installer_id = ? OR w.submitted_by = ?)';
    $args = $u['role'] === 'dealer' ? [(int)$u['dealer_id']] : [$u['id'], $u['id']];
    if (!empty($_GET['status'])) {
        $where .= ' AND w.status = ?';
        $args[] = $_GET['status'];
    }
    if (!empty($_GET['q'])) {
        $where .= ' AND (w.serial_no LIKE ? OR w.customer_name LIKE ? OR w.wr_no LIKE ?)';
        $q = '%' . $_GET['q'] . '%';
        array_push($args, $q, $q, $q);
    }
    $rows = DB::all("SELECT w.*, NULL AS installer_name, NULL AS verifier_name FROM warranty_registrations w WHERE $where ORDER BY w.id DESC LIMIT 200", $args);
    $statsWhere = $u['role'] === 'dealer' ? 'dealer_id = ?' : '(installer_id = ? OR submitted_by = ?)';
    $stats = DB::one("SELECT COUNT(*) total, SUM(status='pending') pending, SUM(status='verified') verified, SUM(status='invalid') invalid FROM warranty_registrations WHERE $statsWhere", array_slice($args, 0, $u['role'] === 'dealer' ? 1 : 2));
    api_ok(['registrations' => array_map(fn($w) => Warranty::toApi($w), $rows), 'stats' => array_map('intval', $stats)]);
});

$router->get('/api/warranty/{id}', function ($id) {
    $u = Auth::requireApi();
    $wr = Warranty::find((int)$id);
    if (!$wr || !Warranty::canAccess($u, $wr)) api_error('Not found', 404);
    api_ok(['warranty' => Warranty::toApi($wr, true), 'history' => DB::all('SELECT event, note, created_at FROM warranty_events WHERE wr_id = ? ORDER BY id', [$wr['id']])]);
});

$router->post('/api/warranty/{id}/resubmit', function ($id) {
    $u = Auth::requireApi(['installer', 'dealer']);
    $wr = Warranty::resubmit($u, (int)$id, input());
    api_ok(['warranty' => Warranty::toApi($wr, true), 'message' => 'Video dobara bhej diya gaya — verification baaki']);
});

// ---------------------------------------------------------------- dealer
$router->post('/api/dealer/apply', function () {
    $u = Auth::user();
    $d = input();
    require_fields($d, ['business_name', 'owner_name', 'mobile']);
    if (!valid_mobile($d['mobile'])) api_error('Enter a valid mobile number');
    $exists = DB::val("SELECT id FROM dealers WHERE whatsapp = ? AND status IN ('pending','active')", [clean_mobile($d['mobile'])]);
    if ($exists) api_error('An application with this mobile number already exists');
    $photo = isset($_FILES['shop_photo']) ? save_uploaded_file($_FILES['shop_photo'], 'files') : null;
    $gst = isset($_FILES['gst_certificate']) ? save_uploaded_file($_FILES['gst_certificate'], 'files') : null;
    DB::insert('dealers', ['business_name' => $d['business_name'], 'owner_name' => $d['owner_name'], 'whatsapp' => clean_mobile($d['mobile']), 'gstin' => strtoupper($d['gstin'] ?? '') ?: null,
        'city' => $d['city'] ?? null, 'place' => $d['city'] ?? null, 'pincode' => $d['pincode'] ?? null, 'expected_sale' => $d['expected_sale'] ?? null,
        'shop_photo' => $photo, 'gst_certificate' => $gst, 'status' => 'pending', 'lang' => I18n::lang() === 'en' ? 'en' : 'hi']);
    api_ok(['message' => 'Application received! Our sales team will call you within 2 working days.']);
});

$router->get('/api/dealer/dashboard', function () {
    $u = Auth::requireApi(['dealer']);
    $did = (int)$u['dealer_id'];
    $month = date('Y-m-01');
    $purchases = (float)DB::val("SELECT COALESCE(SUM(total),0) FROM orders o JOIN users x ON x.id = o.user_id WHERE x.dealer_id = ? AND o.is_dealer_order = 1 AND o.status <> 'cancelled' AND o.created_at >= ?", [$did, $month])
               + (float)DB::val("SELECT COALESCE(SUM(amount),0) FROM ledger_entries WHERE dealer_id = ? AND type = 'invoice' AND entry_date >= ? AND ref NOT IN (SELECT COALESCE(invoice_no,'') FROM orders)", [$did, $month]);
    $outstanding = (float)DB::val('SELECT COALESCE(SUM(amount),0) FROM ledger_entries WHERE dealer_id = ?', [$did]);
    $open = (int)DB::val("SELECT COUNT(*) FROM orders o JOIN users x ON x.id = o.user_id WHERE x.dealer_id = ? AND o.status NOT IN ('delivered','cancelled')", [$did]);
    $scheme = DB::one('SELECT * FROM schemes WHERE is_active = 1 AND CURDATE() BETWEEN starts_on AND ends_on ORDER BY id DESC LIMIT 1');
    $wr = DB::one("SELECT COUNT(*) total, SUM(status='pending') pending, SUM(status='verified') verified, SUM(status='invalid') invalid FROM warranty_registrations WHERE dealer_id = ? AND submitted_at >= ?", [$did, $month]);
    api_ok([
        'dealer' => DB::one('SELECT * FROM dealers WHERE id = ?', [$did]),
        'month_purchases' => $purchases,
        'outstanding' => $outstanding,
        'open_orders' => $open,
        'scheme' => $scheme ? ['title' => $scheme['title'], 'description' => $scheme['description'], 'target' => (float)$scheme['target_amount'], 'progress_pct' => min(100, (int)round($purchases / max(1, $scheme['target_amount']) * 100))] : null,
        'warranty_month' => array_map('intval', $wr),
        'installers' => DB::all("SELECT u.id, u.name, u.mobile, (SELECT COUNT(*) FROM warranty_registrations w WHERE w.installer_id = u.id) regs, (SELECT COUNT(*) FROM warranty_registrations w WHERE w.installer_id = u.id AND w.status='invalid') invalid FROM users u WHERE u.dealer_id = ? AND u.role = 'installer'", [$did]),
    ]);
});

$router->get('/api/dealer/ledger', function () {
    $u = Auth::requireApi(['dealer']);
    $rows = DB::all('SELECT * FROM ledger_entries WHERE dealer_id = ? ORDER BY entry_date DESC, id DESC', [(int)$u['dealer_id']]);
    api_ok(['entries' => $rows, 'outstanding' => (float)DB::val('SELECT COALESCE(SUM(amount),0) FROM ledger_entries WHERE dealer_id = ?', [(int)$u['dealer_id']]), 'pdf_url' => url('/dealer/ledger.pdf')]);
});

// ---------------------------------------------------------------- WhatsApp webhook (Meta)
$router->get('/api/whatsapp/webhook', function () {
    if (($_GET['hub_mode'] ?? '') === 'subscribe' && hash_equals((string)setting('wa_verify_token', ''), (string)($_GET['hub_verify_token'] ?? '')) && setting('wa_verify_token')) {
        header('Content-Type: text/plain');
        echo $_GET['hub_challenge'] ?? '';
        exit;
    }
    http_response_code(403);
    exit;
});
$router->post('/api/whatsapp/webhook', function () {
    $raw = file_get_contents('php://input');
    $secret = setting('wa_app_secret');
    if ($secret) {
        $sig = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
        if (!hash_equals('sha256=' . hash_hmac('sha256', $raw, $secret), $sig)) {
            http_response_code(401);
            exit;
        }
    }
    WhatsApp::handleWebhook(json_decode($raw, true) ?: []);
    api_ok();
});
