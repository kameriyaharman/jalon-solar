<?php
/** @var Router $router — public website, account, dealer portal, files */

function cart_get(): array { return $_SESSION['cart'] ?? []; }
function cart_count(): int { return array_sum(cart_get()); }
function cart_lines(?array $user): array
{
    $lines = [];
    $subtotal = 0;
    foreach (cart_get() as $pid => $qty) {
        $p = DB::one('SELECT p.*, c.slug category_slug FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.is_active = 1', [(int)$pid]);
        if (!$p) continue;
        $price = Store::priceFor($p, $user);
        $lt = $price !== null ? $price * $qty : 0;
        $subtotal += $lt;
        $lines[] = ['p' => $p, 'qty' => $qty, 'price' => $price, 'total' => $lt];
    }
    $delivery = $lines ? Store::deliveryCharge($subtotal, ($user['role'] ?? '') === 'dealer') : 0;
    return ['lines' => $lines, 'subtotal' => $subtotal, 'delivery' => $delivery, 'total' => $subtotal + $delivery];
}
/**
 * Category tiles used by the header "All categories" menu and the home page.
 * [label key, link, image (null = icon tile), sub-line key or null]. Items with no product yet open a WhatsApp enquiry.
 */
function site_categories(): array
{
    $ask = fn(string $what) => wa_link(setting('company_whatsapp', '919286800954'), 'Hello Jalon, please share price for ' . $what);
    return [
        ['ct_ip21_12', '/inverters?volt[]=12V&ip=21', 'products/inverter-tall-2.jpg', null],
        ['ct_ip21_24', '/inverters?volt[]=24V&ip=21', 'products/inverter-55.jpg', null],
        ['ct_ip21_48', '/inverters?volt[]=48V&ip=21', 'products/inverter-tall-2.jpg', null],
        ['ct_ip65_48', '/inverters?volt[]=48V&ip=65', 'products/inverter-tall.jpg', null],
        ['ct_vfd', '/vfd', 'products/vfd.jpg', null],
        ['ct_acdb', '/accessories?sub=distribution', 'products/acdb-dcdb.jpg', null],
        ['ct_mcb', '/shop?q=MCB', 'products/dc-mcb.jpg', null],
        ['ct_fuse_h', '/shop?q=fuse', 'products/pv-fuse.jpg', null],
        ['ct_spd_acdc', '/shop?q=SPD', 'products/spd.jpg', null],
        ['ct_wire_acdc', '/shop?q=wire', 'products/dc-wire.jpg', null],
        ['ct_mc4', '/shop?q=MC4', 'products/mc4.jpg', null],
        ['ct_tray_din', '/product/cable-tray-din-rail', null, null],
        ['ct_ovp', '/protection?sub=protection', 'products/voltage-protector.jpg', null],
        ['ct_earth_la', '/accessories?sub=earthing', 'products/earthing-kit.jpg', 'ct_earth_d'],
    ];
}
/**
 * Tiles of "Shop by categories" on the home page (client's list, 28 Dec 2026).
 * A tile that names a product slug opens that product and shows its main photo, so a photo changed in
 * CRM → Website products shows here too. Tiles whose product is missing or hidden are left out.
 */
function site_tiles(): array
{
    $tiles = [
        ['tl_i1', 'jse-2-5kw-12v'], ['tl_i2', 'jse-3-3kw-24v'], ['tl_i3', 'jse-4-0kw-24v'], ['tl_i4', 'jse-5-5kw-24v'],
        ['tl_i5', 'jse-6-5kw-48v'], ['tl_i6', 'jse-6-5kw-48v-p'], ['tl_i7', 'jse-12kw-48v'], ['tl_i8', 'jse-12kw-48v-p'],
        ['tl_i9', 'jse-mega-eco-6kw-48v-ip65'],
        ['tl_d10', 'solar-drive-10hp'], ['tl_d15', 'solar-drive-15hp'], ['tl_d25', 'solar-drive-25hp'],
        ['tl_d40', 'solar-drive-40hp'], ['tl_d50', 'solar-drive-50hp'], ['tl_d100', 'solar-drive-100hp'],
        ['ct_acdb', '/accessories?sub=distribution', 'products/acdb-dcdb.jpg'],
        ['ct_mcb', '/shop?q=MCB', 'products/dc-mcb.jpg'],
        ['ct_fuse_h', '/shop?q=fuse', 'products/pv-fuse.jpg'],
        ['ct_spd_acdc', '/shop?q=SPD', 'products/spd.jpg'],
        ['ct_wire_acdc', '/shop?q=wire', 'products/dc-wire.jpg'],
        ['ct_mc4', '/shop?q=MC4', 'products/mc4.jpg'],
        ['ct_tray_din', 'cable-tray-din-rail'],
        ['ct_ovp', '/protection?sub=protection', 'products/voltage-protector.jpg'],
        ['ct_earth_la', '/accessories?sub=earthing', 'products/earthing-kit.jpg', 'ct_earth_d'],
        ['tl_earth_wire', 'earthing-wire'],
        ['tl_lugs', 'copper-lugs-fasteners'], ['tl_pipe', 'hdpe-pvc-spring-pipe'], ['tl_ties', 'cable-ties'], ['tl_vfdbox', 'vfd-box'],
    ];
    $slugs = array_values(array_filter(array_map(fn($t) => $t[1][0] === '/' ? null : $t[1], $tiles)));
    $ph = implode(',', array_fill(0, count($slugs), '?'));
    $byslug = [];
    foreach (DB::all("SELECT slug, image FROM products WHERE is_active = 1 AND slug IN ($ph)", $slugs) as $r) $byslug[$r['slug']] = $r;
    $out = [];
    foreach ($tiles as $t) {
        [$key, $target] = $t;
        if ($target[0] === '/') { $out[] = [$key, $target, $t[2] ?? null, $t[3] ?? null]; continue; }
        if (!isset($byslug[$target])) continue;
        $out[] = [$key, '/product/' . $target, $byslug[$target]['image'] ?: null, $t[3] ?? null];
    }
    return $out;
}

function page(string $view, array $data = []): void { view('web/' . $view, $data, 'web/layout'); }

// ---------------- language
$router->get('/lang/{l}', function ($l) {
    I18n::set($l);
    if ($u = Auth::user()) DB::run('UPDATE users SET lang = ? WHERE id = ?', [$l === 'hi' ? 'hi' : 'en', $u['id']]);
    $back = $_SERVER['HTTP_REFERER'] ?? '/';
    redirect(parse_url($back, PHP_URL_PATH) . (($q = parse_url($back, PHP_URL_QUERY)) ? '?' . $q : ''));
});
$router->get('/hi', function () { I18n::set('hi'); redirect('/'); });

// ---------------- pages
$router->get('/', function () {
    page('home', ['title' => t('meta_title'), 'cats' => DB::all('SELECT * FROM categories ORDER BY sort'), 'best' => Store::products(['category' => 'inverters', 'bestseller' => 1, 'limit' => 4]), 'hero' => Store::product('jse-5-5kw-24v'), 'latest' => Store::products(['limit' => 40])]);
});
foreach (['inverters', 'accessories', 'protection', 'vfd'] as $cat) {
    $router->get('/' . $cat, function () use ($cat) {
        $c = DB::one('SELECT * FROM categories WHERE slug = ?', [$cat]);
        $f = ['category' => $cat, 'volt' => $_GET['volt'] ?? null, 'cap' => $_GET['cap'] ?? null, 'sub' => $_GET['sub'] ?? null, 'ip' => in_array($_GET['ip'] ?? '', ['21', '65'], true) ? $_GET['ip'] : null, 'min' => $_GET['min'] ?? null, 'max' => $_GET['max'] ?? null, 'sort' => $_GET['sort'] ?? null, 'q' => $_GET['q'] ?? null];
        page($cat === 'vfd' ? 'vfd' : ($cat === 'inverters' ? 'listing' : 'accessories'), ['title' => tr($c, 'name'), 'cat' => $c, 'products' => Store::products($f), 'user' => Auth::user()]);
    });
}
$router->get('/shop', function () {
    $q = trim($_GET['q'] ?? '');
    page('search', ['title' => t('search'), 'q' => $q, 'products' => $q !== '' ? Store::products(['q' => $q]) : Store::products(['limit' => 40]), 'user' => Auth::user()]);
});
$router->get('/product/{slug}', function ($slug) {
    $p = Store::product($slug);
    if (!$p) { http_response_code(404); page('404', ['title' => '404']); return; }
    $series = $p['category_slug'] === 'vfd' ? Store::products(['category' => 'vfd']) : [];
    $related = Store::products(['category' => $p['category_slug'], 'limit' => 5]);
    page('product', ['title' => tr($p, 'name'), 'p' => $p, 'series' => $series, 'related' => array_filter($related, fn($r) => $r['id'] != $p['id']), 'user' => Auth::user()]);
});
$router->get('/solar-calculator', fn() => page('calculator', ['title' => t('nav_calc')]));
$router->get('/solar-calculator/savings', function () {
    $u = Auth::user();
    $quote = $u ? DB::one("SELECT * FROM quotations WHERE (user_id = ? OR mobile = ?) ORDER BY id DESC LIMIT 1", [$u['id'], $u['mobile']]) : null;
    page('savings', ['title' => t('savings_calc'), 'quote' => $quote]);
});
$router->get('/dealers', fn() => page('dealers', ['title' => t('nav_dealers'), 'stores' => array_merge(DB::all('SELECT name, address, pincode, phone FROM stores WHERE is_active = 1'), DB::all("SELECT business_name name, CONCAT_WS(', ', place, city) address, pincode, whatsapp phone FROM dealers WHERE status='active' AND show_in_locator = 1"))]));
$router->get('/support', function () {
    $u = Auth::user();
    $track = null;
    if (!empty($_GET['ticket'])) $track = DB::one('SELECT * FROM complaints WHERE ticket_no = ?', [strtoupper(trim($_GET['ticket']))]);
    page('support', ['title' => t('nav_support'), 'downloads' => DB::all('SELECT * FROM downloads WHERE dealer_only = 0 ORDER BY sort'), 'track' => $track, 'models' => DB::all('SELECT id, name_en FROM products WHERE warranty_months > 0 AND is_active = 1 ORDER BY sort'), 'user' => $u]);
});
$router->get('/about', fn() => page('about', ['title' => t('nav_about')]));
$router->get('/contact', fn() => redirect('/about#contact'));
$router->get('/privacy', fn() => page('legal', ['title' => 'Privacy policy', 'kind' => 'privacy']));
$router->get('/terms', fn() => page('legal', ['title' => 'Terms', 'kind' => 'terms']));
$router->get('/app', fn() => page('app', ['title' => 'Jalon app']));
$router->get('/warranty-check', function () {
    $sn = Warranty::normalizeSerial((string)($_GET['sn'] ?? ''));
    $wr = $sn ? DB::one("SELECT * FROM warranty_registrations WHERE serial_no = ? ORDER BY FIELD(status,'verified','pending','invalid','draft'), id DESC LIMIT 1", [$sn]) : null;
    page('warranty_check', ['title' => t('warranty_check'), 'sn' => $sn, 'wr' => $wr]);
});

// ---------------- forms (website)
$router->post('/contact', function () {
    csrf_check();
    if (!empty($_POST['website'])) redirect('/about#contact'); // honeypot
    $m = clean_mobile($_POST['mobile'] ?? '');
    if (trim($_POST['name'] ?? '') === '' || !valid_mobile($m)) { flash(t('err_name_mobile'), 'err'); redirect('/about#contact'); }
    DB::insert('contact_messages', ['name' => mb_substr(trim($_POST['name']), 0, 120), 'mobile' => $m, 'role' => $_POST['role'] ?? null, 'message' => mb_substr(trim($_POST['message'] ?? ''), 0, 2000), 'kind' => $_POST['kind'] ?? 'contact']);
    flash(t('thanks_call'));
    redirect(($_POST['back'] ?? '') ?: '/about#contact');
});
$router->post('/dealers/apply', function () {
    csrf_check();
    $m = clean_mobile($_POST['mobile'] ?? '');
    if (trim($_POST['business_name'] ?? '') === '' || !valid_mobile($m)) { flash(t('err_name_mobile'), 'err'); redirect('/dealers'); }
    if (DB::val("SELECT id FROM dealers WHERE whatsapp = ? AND status IN ('pending','active')", [$m])) { flash(t('dealer_exists'), 'err'); redirect('/dealers'); }
    $photo = isset($_FILES['shop_photo']) ? save_uploaded_file($_FILES['shop_photo'], 'files') : null;
    $gst = isset($_FILES['gst_certificate']) ? save_uploaded_file($_FILES['gst_certificate'], 'files') : null;
    DB::insert('dealers', ['business_name' => trim($_POST['business_name']), 'owner_name' => trim($_POST['owner_name'] ?? '') ?: null, 'whatsapp' => $m, 'gstin' => strtoupper(trim($_POST['gstin'] ?? '')) ?: null, 'city' => trim($_POST['city'] ?? '') ?: null, 'place' => trim($_POST['city'] ?? '') ?: null, 'pincode' => trim($_POST['pincode'] ?? '') ?: null, 'expected_sale' => $_POST['expected_sale'] ?? null, 'shop_photo' => $photo, 'gst_certificate' => $gst, 'status' => 'pending', 'lang' => I18n::lang() === 'en' ? 'en' : 'hi']);
    flash(t('dealer_applied'));
    redirect('/dealers');
});
$router->post('/support/complaint', function () {
    csrf_check();
    $u = Auth::user();
    $m = clean_mobile($_POST['mobile'] ?? ($u['mobile'] ?? ''));
    if (!valid_mobile($m) || trim($_POST['problem'] ?? '') === '') { flash(t('err_name_mobile'), 'err'); redirect('/support#complaint'); }
    $sn = trim($_POST['serial_no'] ?? '') !== '' ? Warranty::normalizeSerial($_POST['serial_no']) : null;
    $wr = $sn ? DB::one("SELECT * FROM warranty_registrations WHERE serial_no = ? AND status='verified' ORDER BY id DESC LIMIT 1", [$sn]) : null;
    $ticket = 'SR-' . str_pad((string)((int)DB::val('SELECT COALESCE(MAX(id),0) FROM complaints') + 1), 4, '0', STR_PAD_LEFT);
    $media = [];
    if (!empty($_FILES['media']['name']) && ($p = save_uploaded_file($_FILES['media'], 'files', ['jpg', 'jpeg', 'png', 'webp', 'mp4']))) $media[] = $p;
    $id = DB::insert('complaints', ['ticket_no' => $ticket, 'user_id' => $u['id'] ?? null, 'wr_id' => $wr['id'] ?? null, 'name' => trim($_POST['name'] ?? '') ?: ($u['name'] ?? null), 'mobile' => $m, 'serial_no' => $sn,
        'product_name' => $wr ? trim($wr['item_name'] . ' ' . $wr['capacity'] . ' ' . $wr['volt']) : null, 'problem' => mb_substr(trim($_POST['problem']), 0, 160), 'error_code' => trim($_POST['error_code'] ?? '') ?: null,
        'details' => trim($_POST['details'] ?? '') ?: null, 'media' => $media ? json_encode($media) : null, 'visit_slot' => $_POST['visit_slot'] ?? null, 'under_warranty' => $wr ? (Warranty::validity($wr)['key'] !== 'expired' ? 1 : 0) : null]);
    DB::insert('complaint_events', ['complaint_id' => $id, 'status' => 'registered', 'note' => 'Complaint registered']);
    if ($wr) Warranty::event((int)$wr['id'], $sn, 'complaint', $ticket . ' · ' . $_POST['problem'], $u['id'] ?? null);
    flash(t('complaint_done', ['t' => $ticket]));
    redirect('/support?ticket=' . $ticket . '#track');
});
$router->post('/support/warranty', function () {
    csrf_check();
    $u = Auth::user();
    if (!$u) { flash(t('login_to_register'), 'err'); redirect('/login?next=/support%23warranty'); }
    $bill = isset($_FILES['bill_photo']) ? save_uploaded_file($_FILES['bill_photo'], 'files') : null;
    try {
        $wr = Warranty::submit(array_merge($u, ['role' => 'customer']), ['serial_no' => $_POST['serial_no'] ?? '', 'product_id' => $_POST['product_id'] ?? null, 'purchase_date' => $_POST['purchase_date'] ?? null, 'dealer_name_place' => $_POST['dealer'] ?? null,
            'customer_name' => trim($_POST['customer_name'] ?? '') ?: ($u['name'] ?: 'Customer'), 'customer_whatsapp' => $u['mobile'] ?: ($_POST['mobile'] ?? ''), 'customer_address' => $_POST['address'] ?? null, 'customer_pincode' => $_POST['pincode'] ?? $u['pincode'], 'bill_photo' => $bill, 'lang' => I18n::lang()]);
        flash(t('warranty_sent', ['wr' => $wr['wr_no']]));
        redirect('/account/devices');
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'err');
        redirect('/support#warranty');
    }
});
$router->post('/survey', function () {
    csrf_check();
    $u = Auth::user();
    $m = clean_mobile($_POST['mobile'] ?? ($u['mobile'] ?? ''));
    if (!valid_mobile($m) || trim($_POST['name'] ?? '') === '') { flash(t('err_name_mobile'), 'err'); redirect($_POST['back'] ?? '/solar-calculator'); }
    DB::insert('site_surveys', ['user_id' => $u['id'] ?? null, 'name' => trim($_POST['name']), 'mobile' => $m, 'address' => trim($_POST['address'] ?? '') ?: null, 'pincode' => trim($_POST['pincode'] ?? '') ?: null, 'monthly_bill' => $_POST['monthly_bill'] ?? null, 'roof_space' => $_POST['roof_space'] ?? null, 'roof_type' => $_POST['roof_type'] ?? null, 'need' => $_POST['need'] ?? null, 'load_watts' => !empty($_POST['load_watts']) ? (int)$_POST['load_watts'] : null, 'preferred_slot' => $_POST['preferred_slot'] ?? null]);
    flash(t('survey_booked'));
    redirect($_POST['back'] ?? '/solar-calculator');
});

// ---------------- cart & checkout
$router->post('/cart/add', function () {
    $pid = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, min(1000, (int)($_POST['qty'] ?? 1)));
    $p = DB::one('SELECT * FROM products WHERE id = ? AND is_active = 1', [$pid]);
    $isAjax = ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
    if ($p && Store::priceFor($p, Auth::user()) !== null) {
        $_SESSION['cart'][$pid] = ($_SESSION['cart'][$pid] ?? 0) + $qty;
        if ($isAjax) json_out(['ok' => true, 'count' => cart_count(), 'message' => t('added_to_cart')]);
        if (!empty($_POST['buy'])) redirect('/cart');
        flash(t('added_to_cart'));
    } else {
        if ($isAjax) json_out(['ok' => false, 'message' => t('price_on_request_msg')]);
        flash(t('price_on_request_msg'), 'err');
    }
    redirect($_SERVER['HTTP_REFERER'] ?? '/cart');
});
$router->post('/cart/update', function () {
    foreach ((array)($_POST['qty'] ?? []) as $pid => $q) {
        $q = (int)$q;
        if ($q <= 0) unset($_SESSION['cart'][(int)$pid]); else $_SESSION['cart'][(int)$pid] = min(1000, $q);
    }
    redirect('/cart');
});
$router->get('/cart', function () {
    $u = Auth::user();
    $addresses = $u ? DB::all('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC', [$u['id']]) : [];
    page('cart', ['title' => t('your_cart'), 'cart' => cart_lines($u), 'user' => $u, 'addresses' => $addresses, 'kit' => Store::products(['category' => 'accessories', 'limit' => 4])]);
});
$router->post('/checkout', function () {
    csrf_check();
    $u = Auth::user();
    if (!$u) redirect('/login?next=/cart');
    $items = [];
    foreach (cart_get() as $pid => $qty) $items[] = ['product_id' => $pid, 'qty' => $qty];
    $ship = ['name' => trim($_POST['name'] ?? ''), 'mobile' => $_POST['mobile'] ?? $u['mobile'], 'line' => trim($_POST['line'] ?? ''), 'city' => trim($_POST['city'] ?? ''), 'pincode' => trim($_POST['pincode'] ?? '')];
    if (!empty($_POST['address_id']) && ($a = DB::one('SELECT * FROM addresses WHERE id = ? AND user_id = ?', [(int)$_POST['address_id'], $u['id']]))) $ship = $a;
    try {
        $o = Store::createOrder($u, $items, $ship, $_POST['payment'] ?? 'cod', $_POST['gstin'] ?? null);
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'err');
        redirect('/cart');
    }
    if (empty($_POST['address_id']) && !empty($_POST['save_address'])) {
        DB::insert('addresses', ['user_id' => $u['id'], 'label' => 'Home', 'name' => $ship['name'], 'mobile' => clean_mobile($ship['mobile']), 'line' => $ship['line'], 'city' => $ship['city'], 'pincode' => $ship['pincode']]);
    }
    if (!$u['name'] && $ship['name']) DB::run('UPDATE users SET name = ? WHERE id = ?', [$ship['name'], $u['id']]);
    $_SESSION['cart'] = [];
    if (in_array($o['payment_method'], ['upi', 'card', 'netbanking', 'emi'], true) && setting('razorpay_key_id')) redirect('/pay/' . $o['order_no']);
    flash(t('order_placed', ['o' => $o['order_no']]));
    redirect('/account/orders?id=' . $o['id']);
});
$router->get('/pay/{no}', function ($no) {
    $u = Auth::requireWeb();
    $o = DB::one('SELECT * FROM orders WHERE order_no = ? AND user_id = ?', [$no, $u['id']]);
    if (!$o) redirect('/account/orders');
    page('pay', ['title' => 'Payment', 'o' => $o, 'user' => $u]);
});
$router->post('/pay/{no}/verify', function ($no) {
    $u = Auth::requireWeb();
    $o = DB::one('SELECT * FROM orders WHERE order_no = ? AND user_id = ?', [$no, $u['id']]);
    $sig = hash_hmac('sha256', $o['payment_ref'] . '|' . ($_POST['razorpay_payment_id'] ?? ''), (string)setting('razorpay_key_secret'));
    if ($o && hash_equals($sig, (string)($_POST['razorpay_signature'] ?? ''))) {
        DB::run("UPDATE orders SET payment_status='paid', payment_ref = ? WHERE id = ?", [$_POST['razorpay_payment_id'], $o['id']]);
        DB::insert('order_events', ['order_id' => $o['id'], 'status' => 'paid', 'note' => 'Payment received']);
        flash(t('order_placed', ['o' => $o['order_no']]));
    } else {
        flash('Payment could not be verified. If money was deducted, call ' . setting('toll_free'), 'err');
    }
    redirect('/account/orders?id=' . ($o['id'] ?? ''));
});

// ---------------- auth (website)
$router->get('/login', function () {
    if (Auth::user()) redirect($_GET['next'] ?? '/account/orders');
    page('login', ['title' => t('login')]);
});
$router->post('/login/verify', function () {
    csrf_check();
    $m = clean_mobile($_POST['mobile'] ?? '');
    if (!Otp::verify($m, (string)($_POST['otp'] ?? ''))) json_out(['ok' => false, 'error' => t('wrong_otp')], 401);
    try {
        $u = Otp::loginUser($m, (string)($_POST['role'] ?? 'customer'));
    } catch (RuntimeException $e) {
        json_out(['ok' => false, 'error' => $e->getMessage()], 403);
    }
    Auth::login($u);
    $next = $_POST['next'] ?? '';
    if (!$next || !str_starts_with($next, '/')) $next = ($u['role'] === 'dealer') ? '/dealer' : '/account/orders';
    $wanted = $u['_role_wanted'] ?? null;
    if ($wanted && in_array($wanted, ['dealer', 'installer'], true)) {
        flash(t('partner_login_note'));
        $next = $wanted === 'dealer' ? '/dealers' : '/app';
    }
    json_out(['ok' => true, 'next' => $next]);
});
$router->get('/logout', function () { Auth::logout(); redirect('/'); });

// ---------------- account
$router->get('/account', fn() => redirect('/account/orders'));
$router->get('/account/orders', function () {
    $u = Auth::requireWeb();
    $orders = DB::all('SELECT o.*, (SELECT GROUP_CONCAT(CONCAT(name, " × ", qty) SEPARATOR ", ") FROM order_items i WHERE i.order_id = o.id) summary FROM orders o WHERE user_id = ? ORDER BY id DESC', [$u['id']]);
    $sel = !empty($_GET['id']) ? Store::order((int)$_GET['id']) : ($orders ? Store::order((int)$orders[0]['id']) : null);
    if ($sel && (int)$sel['user_id'] !== (int)$u['id']) $sel = null;
    page('account/orders', ['title' => t('my_orders'), 'user' => $u, 'orders' => $orders, 'sel' => $sel]);
});
$router->post('/account/orders/{id}/installation', function ($id) {
    csrf_check();
    $u = Auth::requireWeb();
    DB::run('UPDATE orders SET installation_slot = ? WHERE id = ? AND user_id = ?', [mb_substr((string)$_POST['slot'], 0, 60), (int)$id, $u['id']]);
    DB::insert('order_events', ['order_id' => (int)$id, 'status' => 'installation', 'note' => 'Installation booked: ' . $_POST['slot']]);
    flash(t('installation_booked'));
    redirect('/account/orders?id=' . (int)$id);
});
$router->get('/account/wishlist', function () {
    $u = Auth::requireWeb();
    $items = DB::all('SELECT p.*, c.slug category_slug FROM wishlist w JOIN products p ON p.id = w.product_id JOIN categories c ON c.id = p.category_id WHERE w.user_id = ? ORDER BY w.created_at DESC', [$u['id']]);
    $ids = array_filter(array_map('intval', explode(',', $_GET['compare'] ?? '')));
    $compare = $ids ? DB::all('SELECT * FROM products WHERE id IN (' . implode(',', $ids) . ')') : Store::products(['category' => 'inverters', 'limit' => 3, 'bestseller' => 1]);
    page('account/wishlist', ['title' => t('wishlist'), 'user' => $u, 'items' => $items, 'compare' => array_slice($compare, 0, 3)]);
});
$router->post('/wishlist/{id}', function ($id) {
    $u = Auth::user();
    if (!$u) json_out(['ok' => false, 'login' => true]);
    $exists = DB::val('SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?', [$u['id'], (int)$id]);
    if ($exists) DB::run('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?', [$u['id'], (int)$id]);
    else DB::run('INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)', [$u['id'], (int)$id]);
    json_out(['ok' => true, 'on' => !$exists]);
});
$router->get('/account/devices', function () {
    $u = Auth::requireWeb();
    $devices = DB::all("SELECT * FROM warranty_registrations WHERE (customer_user_id = ? OR customer_whatsapp = ?) ORDER BY id DESC", [$u['id'], $u['mobile']]);
    $complaints = DB::all('SELECT * FROM complaints WHERE user_id = ? OR mobile = ? ORDER BY id DESC', [$u['id'], $u['mobile']]);
    page('account/devices', ['title' => t('my_devices'), 'user' => $u, 'devices' => $devices, 'complaints' => $complaints]);
});
$router->get('/account/complaints', function () {
    $u = Auth::requireWeb();
    $complaints = DB::all('SELECT * FROM complaints WHERE user_id = ? OR mobile = ? ORDER BY id DESC', [$u['id'], $u['mobile']]);
    page('account/complaints', ['title' => t('complaints'), 'user' => $u, 'complaints' => $complaints]);
});
$router->post('/account/complaints/{id}/rate', function ($id) {
    csrf_check();
    $u = Auth::requireWeb();
    DB::run('UPDATE complaints SET rating = ?, feedback = ? WHERE id = ? AND (user_id = ? OR mobile = ?)', [max(1, min(5, (int)$_POST['rating'])), mb_substr((string)($_POST['feedback'] ?? ''), 0, 255), (int)$id, $u['id'], $u['mobile']]);
    flash(t('thanks_feedback'));
    redirect('/account/complaints');
});
$router->get('/account/quotations', function () {
    $u = Auth::requireWeb();
    page('account/quotations', ['title' => t('quotations'), 'user' => $u, 'quotes' => DB::all('SELECT * FROM quotations WHERE user_id = ? OR mobile = ? ORDER BY id DESC', [$u['id'], $u['mobile']])]);
});
$router->post('/account/quotations/{id}', function ($id) {
    csrf_check();
    $u = Auth::requireWeb();
    $st = ($_POST['action'] ?? '') === 'accept' ? 'accepted' : 'discuss';
    DB::run('UPDATE quotations SET status = ? WHERE id = ? AND (user_id = ? OR mobile = ?)', [$st, (int)$id, $u['id'], $u['mobile']]);
    flash($st === 'accepted' ? t('quote_accepted') : t('quote_discuss'));
    redirect('/account/quotations');
});
$router->get('/account/addresses', function () {
    $u = Auth::requireWeb();
    page('account/addresses', ['title' => t('addresses'), 'user' => $u, 'addresses' => DB::all('SELECT * FROM addresses WHERE user_id = ? ORDER BY id DESC', [$u['id']])]);
});
$router->post('/account/addresses', function () {
    csrf_check();
    $u = Auth::requireWeb();
    if (!empty($_POST['delete'])) DB::run('DELETE FROM addresses WHERE id = ? AND user_id = ?', [(int)$_POST['delete'], $u['id']]);
    elseif (trim($_POST['line'] ?? '') !== '') DB::insert('addresses', ['user_id' => $u['id'], 'label' => $_POST['label'] ?? 'Home', 'name' => trim($_POST['name']), 'mobile' => clean_mobile($_POST['mobile'] ?? $u['mobile']), 'line' => trim($_POST['line']), 'city' => trim($_POST['city'] ?? '') ?: null, 'pincode' => trim($_POST['pincode'])]);
    redirect('/account/addresses');
});
$router->get('/account/profile', function () {
    $u = Auth::requireWeb();
    page('account/profile', ['title' => t('profile'), 'user' => $u]);
});
$router->post('/account/profile', function () {
    csrf_check();
    $u = Auth::requireWeb();
    $upd = [];
    foreach (['name', 'city', 'pincode', 'property_type', 'monthly_bill', 'battery_info'] as $f) $upd[$f] = trim((string)($_POST[$f] ?? '')) ?: null;
    if (!empty($_POST['email']) && filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) $upd['email'] = $_POST['email'];
    DB::update('users', $upd, 'id = ?', [$u['id']]);
    flash(t('saved'));
    redirect('/account/profile');
});

// ---------------- dealer portal
$router->get('/dealer', function () {
    $u = Auth::requireWeb(['dealer']);
    $did = (int)$u['dealer_id'];
    $m0 = date('Y-m-01');
    $dealer = DB::one('SELECT * FROM dealers WHERE id = ?', [$did]);
    $purchases = (float)DB::val("SELECT COALESCE(SUM(amount),0) FROM ledger_entries WHERE dealer_id = ? AND type='invoice' AND entry_date >= ?", [$did, $m0]);
    $outstanding = (float)DB::val('SELECT COALESCE(SUM(amount),0) FROM ledger_entries WHERE dealer_id = ?', [$did]);
    $open = (int)DB::val("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status NOT IN ('delivered','cancelled')", [$u['id']]);
    $scheme = DB::one('SELECT * FROM schemes WHERE is_active = 1 AND CURDATE() BETWEEN starts_on AND ends_on ORDER BY id DESC LIMIT 1');
    $ledger = DB::all('SELECT * FROM ledger_entries WHERE dealer_id = ? ORDER BY entry_date DESC, id DESC LIMIT 12', [$did]);
    $products = Store::products(['limit' => 60]);
    $wr = DB::all('SELECT * FROM warranty_registrations WHERE dealer_id = ? ORDER BY id DESC LIMIT 10', [$did]);
    page('dealer', compact('u', 'dealer', 'purchases', 'outstanding', 'open', 'scheme', 'ledger', 'products', 'wr') + ['title' => t('dealer_portal'), 'user' => $u]);
});
$router->post('/dealer/order', function () {
    csrf_check();
    $u = Auth::requireWeb(['dealer']);
    $items = [];
    foreach ((array)($_POST['qty'] ?? []) as $pid => $q) if ((int)$q > 0) $items[] = ['product_id' => (int)$pid, 'qty' => (int)$q];
    $d = DB::one('SELECT * FROM dealers WHERE id = ?', [$u['dealer_id']]);
    try {
        $o = Store::createOrder($u, $items, ['name' => $d['business_name'], 'mobile' => $d['whatsapp'], 'line' => $d['place'] ?: ($d['city'] ?: '-'), 'city' => $d['city'], 'pincode' => $d['pincode'] ?: '000000'], 'credit', $d['gstin']);
        flash(t('order_placed', ['o' => $o['order_no']]));
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('/dealer');
});
$router->get('/dealer/ledger.pdf', function () {
    $u = Auth::user();
    if (!$u || $u['role'] !== 'dealer') redirect('/login');
    $rows = [['Date', 'Type', 'Ref', 'Amount (₹)', 'Note']];
    foreach (DB::all('SELECT * FROM ledger_entries WHERE dealer_id = ? ORDER BY entry_date, id', [$u['dealer_id']]) as $l) $rows[] = [$l['entry_date'], str_replace('_', ' ', $l['type']), $l['ref'], money($l['amount'], false), $l['note']];
    $rows[] = ['', '', 'Outstanding', money(DB::val('SELECT COALESCE(SUM(amount),0) FROM ledger_entries WHERE dealer_id = ?', [$u['dealer_id']]), false), ''];
    Spreadsheet::pdf('ledger.pdf', 'Ledger — ' . DB::val('SELECT business_name FROM dealers WHERE id = ?', [$u['dealer_id']]), $rows);
});

// ---------------- documents & files
$router->get('/invoice/{no}', function ($no) {
    $u = Auth::user();
    $o = DB::one('SELECT * FROM orders WHERE order_no = ?', [$no]);
    if (!$o || !$u || ((int)$o['user_id'] !== (int)$u['id'] && !in_array($u['role'], ['admin'], true)) || !$o['invoice_no']) { http_response_code(404); exit('Invoice not available yet'); }
    $o = Store::order((int)$o['id']);
    view('web/invoice', ['o' => $o, 'buyer' => DB::one('SELECT * FROM users WHERE id = ?', [$o['user_id']])]);
});
$router->get('/warranty/card/{file}', function ($file) {
    $token = preg_replace('/\.pdf$/', '', $file);
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) { http_response_code(404); exit; }
    $wr = DB::one("SELECT * FROM warranty_registrations WHERE card_token = ? AND status = 'verified'", [$token]);
    if (!$wr) { http_response_code(404); exit('Not found'); }
    $f = WarrantyCard::path($wr);
    if (!file_exists($f)) WarrantyCard::generate($wr);
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . WarrantyCard::filename($wr) . '"');
    header('Content-Length: ' . filesize($f));
    readfile($f);
    exit;
});
$router->get('/warranty-policy.pdf', function () {
    if (!class_exists(\Mpdf\Mpdf::class)) { redirect('/terms'); }
    $tmp = STORAGE . '/pdf/tmp';
    if (!is_dir($tmp)) @mkdir($tmp, 0775, true);
    $mpdf = new \Mpdf\Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'tempDir' => $tmp, 'autoScriptToLang' => true, 'autoLangToFont' => true, 'default_font' => 'freesans', 'margin_top' => 16, 'margin_bottom' => 16]);
    $block = fn(string $title, string $body) => '<h2 style="color:#1a5a33;font-size:15pt;margin:14pt 0 6pt">' . e($title) . '</h2><div style="font-size:10pt;line-height:1.5">' . nl2br(e($body)) . '</div>';
    $html = '<div style="text-align:center"><h1 style="color:#0f2f1c;font-size:18pt;margin:0">JALON SOLAR ENERGY INDIA COMPANY</h1><div style="font-size:10pt;color:#555">' . e(setting('company_address')) . ' · Toll free ' . e(setting('toll_free')) . '</div></div>'
        . $block('Warranty Policy & Terms and Conditions', legal_text('terms'))
        . '<pagebreak />' . $block('Company Policy', legal_text('privacy'));
    $mpdf->SetTitle('Jalon Solar Energy - Warranty Policy and Terms');
    $mpdf->WriteHTML($html);
    $mpdf->Output('Jalon-Warranty-Policy-and-Terms.pdf', \Mpdf\Output\Destination::INLINE);
    exit;
});
$router->get('/download/{id}', function ($id) {
    $d = DB::one('SELECT * FROM downloads WHERE id = ?', [(int)$id]);
    $u = Auth::user();
    if (!$d || !$d['file'] || ($d['dealer_only'] && !in_array($u['role'] ?? '', ['dealer', 'admin'], true))) { http_response_code(404); exit('Not available'); }
    $path = STORAGE . '/uploads/' . $d['file'];
    header('Content-Type: ' . (mime_content_type($path) ?: 'application/octet-stream'));
    header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $d['title_en']) . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
    readfile($path);
    exit;
});
// Protected uploads: videos & bills only for staff (or the owner); range requests for video seeking.
// Product photos uploaded from the CRM (stored on the persistent volume, public)
$router->get('/pimg/{a}/{b}', function ($a, $b) {
    if (!preg_match('/^\d{6}$/', $a) || !preg_match('/^[a-f0-9]+\.(jpg|jpeg|png|webp)$/', $b)) { http_response_code(404); exit; }
    $path = STORAGE . '/uploads/pimg/' . $a . '/' . $b;
    if (!is_file($path)) { http_response_code(404); exit; }
    header('Content-Type: ' . (mime_content_type($path) ?: 'image/jpeg'));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: public, max-age=2592000, immutable');
    readfile($path);
    exit;
});
$router->get('/media/{a}/{b}/{c}', function ($a, $b, $c) {
    $rel = "$a/$b/$c";
    if (str_contains($rel, '..')) { http_response_code(400); exit; }
    $u = Auth::user();
    $isStaff = $u && in_array($u['role'], ['admin', 'verifier'], true);
    if (!$isStaff) {
        $own = $u ? DB::val('SELECT 1 FROM warranty_registrations WHERE (video_path = ? OR bill_photo = ?) AND (submitted_by = ? OR installer_id = ?) UNION SELECT 1 FROM complaints WHERE media LIKE ? AND user_id = ? LIMIT 1', [$rel, $rel, $u['id'], $u['id'], '%' . $rel . '%', $u['id']]) : null;
        if (!$own) { http_response_code(403); exit('Forbidden'); }
    }
    $path = STORAGE . '/uploads/' . $rel;
    if (!is_file($path)) { http_response_code(404); exit; }
    $size = filesize($path);
    $mime = mime_content_type($path) ?: 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Accept-Ranges: bytes');
    header('Cache-Control: private, max-age=3600');
    $start = 0;
    $end = $size - 1;
    if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
        $start = $m[1] !== '' ? (int)$m[1] : max(0, $size - (int)$m[2]);
        $end = ($m[1] !== '' && $m[2] !== '') ? min((int)$m[2], $size - 1) : $size - 1;
        if ($start > $end || $start >= $size) { header('Content-Range: bytes */' . $size); http_response_code(416); exit; }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: ' . ($end - $start + 1));
    if ($_SERVER['REQUEST_METHOD'] === 'HEAD') exit;
    $fh = fopen($path, 'rb');
    fseek($fh, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fh)) {
        $chunk = fread($fh, (int)min(1048576, $left));
        echo $chunk;
        $left -= strlen($chunk);
        flush();
    }
    fclose($fh);
    exit;
});

// One-time web installer for shared hosting without SSH: /install?key=APP_KEY
$router->get('/install', function () {
    if (!hash_equals((string)config('app_key'), (string)($_GET['key'] ?? '')) || config('app_key') === 'change-me-in-production-please') { http_response_code(403); exit('Set APP_KEY in app/config.local.php and open /install?key=YOUR_KEY'); }
    define('JALON_WEB_INSTALL', true);
    $GLOBALS['JALON_DEMO'] = !empty($_GET['demo']);
    header('Content-Type: text/html; charset=utf-8');
    require APP_ROOT . '/bin/migrate.php';
    exit;
});
