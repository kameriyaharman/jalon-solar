<?php
/** @var Router $router */

$router->get('/admin/login', function () {
    if (($u = Auth::user()) && in_array($u['role'], ['admin', 'verifier'], true)) redirect('/admin');
    view('admin/login', ['error' => null]);
});
$router->post('/admin/login', function () {
    csrf_check();
    $email = trim((string)($_POST['email'] ?? ''));
    $u = DB::one("SELECT * FROM users WHERE email = ? AND role IN ('admin','verifier') AND status = 'active'", [$email]);
    if (!$u || !password_verify((string)($_POST['password'] ?? ''), (string)$u['password_hash'])) {
        usleep(400000);
        view('admin/login', ['error' => 'Wrong email or password']);
        return;
    }
    Auth::login($u);
    redirect('/admin');
});
$router->get('/admin/logout', function () {
    Auth::logout();
    redirect('/admin/login');
});

// ------------------------------------------------------------------ dashboard
$router->get('/admin', function () {
    $u = Auth::requireStaff();
    $m0 = date('Y-m-01');
    $s = DB::one("SELECT COUNT(*) total, SUM(status='verified') verified, SUM(status='invalid') invalid, SUM(status='pending') pending FROM warranty_registrations WHERE submitted_at >= ?", [$m0]);
    $pendingAll = (int)DB::val("SELECT COUNT(*) FROM warranty_registrations WHERE status='pending'");
    $oldest = DB::val("SELECT MIN(submitted_at) FROM warranty_registrations WHERE status='pending'");
    $wa = (int)DB::val("SELECT COUNT(*) FROM whatsapp_log WHERE created_at >= ?", [$m0]);
    $daily = DB::all("SELECT DAY(submitted_at) d, COUNT(*) c FROM warranty_registrations WHERE submitted_at >= ? GROUP BY DAY(submitted_at)", [$m0]);
    $reasons = DB::all("SELECT invalid_reason_en r, COUNT(*) c FROM warranty_registrations WHERE status='invalid' AND decided_at >= ? GROUP BY invalid_reason_en ORDER BY c DESC LIMIT 6", [$m0]);
    $dup = (int)DB::val("SELECT COUNT(*) FROM warranty_registrations WHERE sn_check='duplicate' AND submitted_at >= ?", [$m0]);
    if ($dup) $reasons[] = ['r' => 'Duplicate S.N. flagged', 'c' => $dup];
    $queue = DB::all("SELECT * FROM warranty_registrations WHERE status='pending' ORDER BY submitted_at ASC LIMIT 6");
    view('admin/dashboard', compact('u', 's', 'pendingAll', 'oldest', 'wa', 'daily', 'reasons', 'queue') + ['title' => 'Dashboard — ' . date('F Y')], 'admin/layout');
});

// ------------------------------------------------------------------ verification queue
$router->get('/admin/queue', function () {
    Auth::requireStaff();
    $tab = $_GET['tab'] ?? 'pending';
    $where = ['1=1'];
    $args = [];
    switch ($tab) {
        case 'verified': case 'invalid': case 'pending':
            $where[] = 'w.status = ?'; $args[] = $tab; break;
        case 'resubmitted':
            $where[] = "w.status = 'pending' AND w.is_resubmission = 1"; break;
    }
    if (!empty($_GET['dealer'])) { $where[] = 'w.dealer_id = ?'; $args[] = (int)$_GET['dealer']; }
    if (!empty($_GET['product'])) { $where[] = 'w.product_id = ?'; $args[] = (int)$_GET['product']; }
    if (!empty($_GET['from'])) { $where[] = 'w.submitted_at >= ?'; $args[] = $_GET['from'] . ' 00:00:00'; }
    if (!empty($_GET['to'])) { $where[] = 'w.submitted_at <= ?'; $args[] = $_GET['to'] . ' 23:59:59'; }
    if (!empty($_GET['source'])) { $where[] = 'w.source = ?'; $args[] = $_GET['source']; }
    $order = $tab === 'pending' || $tab === 'resubmitted' ? 'w.submitted_at ASC' : 'w.submitted_at DESC';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $total = (int)DB::val('SELECT COUNT(*) FROM warranty_registrations w WHERE ' . implode(' AND ', $where), $args);
    $rows = DB::all('SELECT w.* FROM warranty_registrations w WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT 50 OFFSET " . (($page - 1) * 50), $args);
    $counts = DB::one("SELECT SUM(status='pending') pending, SUM(status='verified') verified, SUM(status='invalid') invalid, SUM(status='pending' AND is_resubmission=1) resubmitted, COUNT(*) total FROM warranty_registrations");
    $dealers = DB::all("SELECT id, business_name FROM dealers WHERE status='active' ORDER BY business_name");
    $products = DB::all("SELECT id, name_en FROM products WHERE warranty_months > 0 ORDER BY sort");
    view('admin/queue', compact('rows', 'tab', 'counts', 'dealers', 'products', 'total', 'page') + ['title' => 'Verification queue'], 'admin/layout');
});

$router->get('/admin/verify/{id}', function ($id) {
    $u = Auth::requireStaff();
    $wr = Warranty::find((int)$id);
    if (!$wr) redirect('/admin/queue');
    $prev = DB::val("SELECT id FROM warranty_registrations WHERE status='pending' AND submitted_at < ? ORDER BY submitted_at DESC LIMIT 1", [$wr['submitted_at']]);
    $next = DB::val("SELECT id FROM warranty_registrations WHERE status='pending' AND submitted_at > ? ORDER BY submitted_at ASC LIMIT 1", [$wr['submitted_at']]);
    $lookup = Warranty::lookupSerial($wr['serial_no'], (int)$wr['id']);
    $history = DB::all('SELECT e.*, u.name uname FROM warranty_events e LEFT JOIN users u ON u.id = e.user_id WHERE e.serial_no = ? ORDER BY e.id', [$wr['serial_no']]);
    $reasons = DB::all('SELECT * FROM invalid_reasons ORDER BY sort');
    $others = DB::all("SELECT id, wr_no, status, customer_name, submitted_at FROM warranty_registrations WHERE serial_no = ? AND id <> ? ORDER BY id DESC", [$wr['serial_no'], $wr['id']]);
    // WhatsApp previews (rendered with tentative dates)
    $start = date('Y-m-d', strtotime($wr['submitted_at'] ?: 'now'));
    $tmp = $wr;
    $tmp['warranty_start'] = $start;
    $tmp['warranty_end'] = date('Y-m-d', strtotime($start . ' +' . (int)$wr['warranty_months'] . ' months'));
    $tmp['card_token'] = $tmp['card_token'] ?: 'preview';
    $vars = Warranty::vars($tmp);
    $tpl = [];
    foreach (['verified', 'invalid'] as $k) foreach (['hi', 'en'] as $l) $tpl[$k][$l] = WhatsApp::template($k, $l)['body'] ?? '';
    view('admin/verify', compact('u', 'wr', 'prev', 'next', 'lookup', 'history', 'reasons', 'others', 'vars', 'tpl', 'start') + ['title' => $wr['wr_no'] . ' · ' . $wr['customer_name']], 'admin/layout');
});

$router->post('/admin/verify/{id}/timestamps', function ($id) {
    Auth::requireStaff();
    csrf_check();
    $marks = json_decode((string)($_POST['marks'] ?? '[]'), true);
    $clean = [];
    foreach ((array)$marks as $m) {
        if (isset($m['t'], $m['label'])) $clean[] = ['t' => round((float)$m['t'], 1), 'label' => mb_substr((string)$m['label'], 0, 40)];
    }
    usort($clean, fn($a, $b) => $a['t'] <=> $b['t']);
    DB::run('UPDATE warranty_registrations SET video_timestamps = ? WHERE id = ?', [json_encode($clean, JSON_UNESCAPED_UNICODE), (int)$id]);
    json_out(['ok' => true, 'marks' => $clean]);
});

$router->post('/admin/verify/{id}/ok', function ($id) {
    $u = Auth::requireStaff();
    csrf_check();
    try {
        $wr = Warranty::verify((int)$id, $u, [
            'warranty_start' => $_POST['warranty_start'] ?? null,
            'notify_customer' => !empty($_POST['notify_customer']),
            'notify_dealer' => !empty($_POST['notify_dealer']),
        ]);
        flash($wr['wr_no'] . ' verified ✓ — warranty till ' . fmt_date($wr['warranty_end']) . '. WhatsApp ' . (WhatsApp::configured() ? 'sent' : 'logged (WhatsApp API not configured yet)') . '.');
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'err');
        redirect('/admin/verify/' . (int)$id);
    }
    $next = DB::val("SELECT id FROM warranty_registrations WHERE status='pending' ORDER BY submitted_at ASC LIMIT 1");
    redirect($next ? '/admin/verify/' . $next : '/admin/queue');
});

$router->post('/admin/verify/{id}/invalid', function ($id) {
    $u = Auth::requireStaff();
    csrf_check();
    try {
        $wr = Warranty::markInvalid((int)$id, $u, (string)($_POST['reason'] ?? ''), (string)($_POST['other'] ?? ''), !empty($_POST['allow_resubmit']), [
            'notify_customer' => !empty($_POST['notify_customer']), 'notify_dealer' => !empty($_POST['notify_dealer'])]);
        flash($wr['wr_no'] . ' marked invalid — ' . $wr['invalid_reason_en']);
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'err');
        redirect('/admin/verify/' . (int)$id);
    }
    $next = DB::val("SELECT id FROM warranty_registrations WHERE status='pending' ORDER BY submitted_at ASC LIMIT 1");
    redirect($next ? '/admin/verify/' . $next : '/admin/queue');
});

// ------------------------------------------------------------------ register & history
$registerQuery = function (): array {
    $where = ["w.status = 'verified'"];
    $args = [];
    $q = trim($_GET['q'] ?? '');
    if ($q !== '') {
        $where[] = '(w.serial_no LIKE ? OR w.customer_name LIKE ? OR w.customer_whatsapp LIKE ? OR w.wr_no LIKE ? OR w.dealer_name_place LIKE ?)';
        $l = '%' . $q . '%';
        array_push($args, $l, $l, '%' . clean_mobile($q) . '%', $l, $l);
    }
    $st = $_GET['validity'] ?? '';
    if ($st === 'active') $where[] = 'w.warranty_end > DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
    if ($st === 'expiring') $where[] = 'w.warranty_end BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
    if ($st === 'expired') $where[] = 'w.warranty_end < CURDATE()';
    if (!empty($_GET['dealer'])) { $where[] = 'w.dealer_id = ?'; $args[] = (int)$_GET['dealer']; }
    return [implode(' AND ', $where), $args];
};
$router->get('/admin/register', function () use ($registerQuery) {
    Auth::requireStaff();
    [$where, $args] = $registerQuery();
    $page = max(1, (int)($_GET['page'] ?? 1));
    $total = (int)DB::val("SELECT COUNT(*) FROM warranty_registrations w WHERE $where", $args);
    $rows = DB::all("SELECT w.* FROM warranty_registrations w WHERE $where ORDER BY w.decided_at DESC LIMIT 50 OFFSET " . (($page - 1) * 50), $args);
    $sel = null; $history = []; $complaints = []; $custProducts = [];
    $sn = $_GET['sn'] ?? ($rows[0]['serial_no'] ?? null);
    if ($sn) {
        $sel = DB::one("SELECT * FROM warranty_registrations WHERE serial_no = ? ORDER BY FIELD(status,'verified','pending','invalid'), id DESC LIMIT 1", [$sn]);
        $history = DB::all('SELECT * FROM warranty_events WHERE serial_no = ? ORDER BY id', [$sn]);
        $serial = DB::one('SELECT s.*, d.business_name FROM serials s LEFT JOIN dealers d ON d.id = s.dealer_id WHERE serial_no = ?', [$sn]);
        $complaints = DB::all('SELECT * FROM complaints WHERE serial_no = ? ORDER BY id DESC', [$sn]);
        if ($sel) $custProducts = DB::all("SELECT item_name, capacity FROM warranty_registrations WHERE customer_whatsapp = ? AND status='verified'", [$sel['customer_whatsapp']]);
    }
    $dealers = DB::all("SELECT id, business_name FROM dealers ORDER BY business_name");
    view('admin/register', compact('rows', 'sel', 'history', 'complaints', 'custProducts', 'dealers', 'total', 'page') + ['serial' => $serial ?? null, 'title' => 'Warranty register',
        'topRight' => '<a class="btn" href="/admin/register/export?' . e(http_build_query($_GET)) . '">⬇ Excel</a>'], 'admin/layout');
});
$router->get('/admin/register/export', function () use ($registerQuery) {
    Auth::requireStaff();
    [$where, $args] = $registerQuery();
    $rows = [['WR no.', 'S.N.', 'Item', 'Capacity', 'Volt', 'Customer', 'WhatsApp', 'Address', 'Pincode', 'Dealer', 'From', 'Till', 'Status']];
    foreach (DB::all("SELECT w.* FROM warranty_registrations w WHERE $where ORDER BY w.decided_at DESC", $args) as $w) {
        $rows[] = [$w['wr_no'], $w['serial_no'], $w['item_name'], $w['capacity'], $w['volt'], $w['customer_name'], $w['customer_whatsapp'], $w['customer_address'], $w['customer_pincode'], $w['dealer_name_place'], $w['warranty_start'], $w['warranty_end'], Warranty::validity($w)['label']];
    }
    Spreadsheet::download('warranty_register_' . date('Ymd') . '.xlsx', $rows, 'Warranty register');
});
$router->post('/admin/register/{id}/resend', function ($id) {
    $u = Auth::requireStaff();
    csrf_check();
    try {
        Warranty::resendCard((int)$id, $u);
        flash('Warranty card re-sent on WhatsApp');
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
    }
    redirect($_SERVER['HTTP_REFERER'] ?? '/admin/register');
});
$router->get('/admin/card/{id}', function ($id) {
    Auth::requireStaff();
    $wr = Warranty::find((int)$id);
    if (!$wr || $wr['status'] !== 'verified') exit('No card');
    $f = WarrantyCard::path($wr);
    if (!file_exists($f)) WarrantyCard::generate($wr);
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . WarrantyCard::filename($wr) . '"');
    readfile($f);
    exit;
});

$router->get('/admin/search', function () {
    Auth::requireStaff();
    $q = trim($_GET['q'] ?? '');
    $l = '%' . $q . '%';
    $m = clean_mobile($q);
    $wr = $q === '' ? [] : DB::all('SELECT * FROM warranty_registrations WHERE serial_no LIKE ? OR wr_no LIKE ? OR customer_name LIKE ? OR (? <> "" AND customer_whatsapp LIKE ?) OR dealer_name_place LIKE ? ORDER BY id DESC LIMIT 50', [$l, $l, $l, $m, '%' . $m . '%', $l]);
    $tickets = $q === '' ? [] : DB::all('SELECT * FROM complaints WHERE ticket_no LIKE ? OR serial_no LIKE ? OR name LIKE ? OR (? <> "" AND mobile LIKE ?) ORDER BY id DESC LIMIT 20', [$l, $l, $l, $m, '%' . $m . '%']);
    $orders = $q === '' ? [] : DB::all('SELECT * FROM orders WHERE order_no LIKE ? OR ship_name LIKE ? OR (? <> "" AND ship_mobile LIKE ?) ORDER BY id DESC LIMIT 20', [$l, $l, $m, '%' . $m . '%']);
    $serial = $q === '' ? null : DB::one('SELECT s.*, d.business_name FROM serials s LEFT JOIN dealers d ON d.id = s.dealer_id WHERE s.serial_no = ?', [Warranty::normalizeSerial($q)]);
    view('admin/search', compact('q', 'wr', 'tickets', 'orders', 'serial') + ['title' => 'Search: ' . $q], 'admin/layout');
});

// ------------------------------------------------------------------ WhatsApp log
$router->get('/admin/whatsapp', function () {
    Auth::requireStaff();
    $where = ['1=1'];
    $args = [];
    if (!empty($_GET['status'])) { $where[] = 'status = ?'; $args[] = $_GET['status']; }
    if (!empty($_GET['date'])) { $where[] = 'DATE(created_at) = ?'; $args[] = $_GET['date']; }
    if (!empty($_GET['q'])) { $where[] = '(to_number LIKE ? OR to_name LIKE ?)'; $args[] = '%' . clean_mobile($_GET['q']) . '%'; $args[] = '%' . $_GET['q'] . '%'; }
    $rows = DB::all('SELECT l.*, w.wr_no FROM whatsapp_log l LEFT JOIN warranty_registrations w ON w.id = l.wr_id WHERE ' . implode(' AND ', $where) . ' ORDER BY l.id DESC LIMIT 200', $args);
    $stats = DB::one("SELECT COUNT(*) total, SUM(status='sent') sent, SUM(status='delivered') delivered, SUM(status='read') readc, SUM(status='failed') failed, SUM(status='not_configured') nc FROM whatsapp_log WHERE created_at >= ?", [date('Y-m-01')]);
    view('admin/whatsapp', compact('rows', 'stats') + ['title' => 'WhatsApp log'], 'admin/layout');
});

// ------------------------------------------------------------------ dealers & installers
$router->get('/admin/dealers', function () {
    Auth::requireStaff(['admin']);
    $m0 = date('Y-m-01');
    $rows = DB::all("SELECT d.*,
        (SELECT COUNT(*) FROM users u WHERE u.dealer_id = d.id AND u.role='installer') installers,
        (SELECT COUNT(*) FROM warranty_registrations w WHERE w.dealer_id = d.id AND w.submitted_at >= ?) regs,
        (SELECT COUNT(*) FROM warranty_registrations w WHERE w.dealer_id = d.id AND w.status='verified' AND w.submitted_at >= ?) ver,
        (SELECT COUNT(*) FROM warranty_registrations w WHERE w.dealer_id = d.id AND w.status='invalid' AND w.submitted_at >= ?) inv,
        (SELECT COUNT(*) FROM users u WHERE u.dealer_id = d.id AND u.role='dealer' AND u.status='active') logins
        FROM dealers d WHERE d.status IN ('active','blocked') ORDER BY regs DESC, d.business_name", [$m0, $m0, $m0]);
    $sel = !empty($_GET['id']) ? DB::one('SELECT * FROM dealers WHERE id = ?', [(int)$_GET['id']]) : ($rows[0] ?? null);
    $installers = $sel ? DB::all("SELECT u.*, (SELECT COUNT(*) FROM warranty_registrations w WHERE w.installer_id = u.id) regs, (SELECT COUNT(*) FROM warranty_registrations w WHERE w.installer_id = u.id AND w.status='invalid') inv FROM users u WHERE u.dealer_id = ? ORDER BY u.role, u.name", [$sel['id']]) : [];
    $independent = DB::all("SELECT u.*, (SELECT COUNT(*) FROM warranty_registrations w WHERE w.installer_id = u.id) regs, (SELECT COUNT(*) FROM warranty_registrations w WHERE w.installer_id = u.id AND w.status='invalid') inv FROM users u WHERE u.role = 'installer' AND u.dealer_id IS NULL ORDER BY u.created_at DESC LIMIT 100");
    view('admin/dealers', compact('rows', 'sel', 'installers', 'independent') + ['title' => 'Dealers & installers', 'topRight' => '<a class="btn pri" href="#add" onclick="document.getElementById(\'addType\').focus()">+ Add dealer</a>'], 'admin/layout');
});

$router->post('/admin/dealers/add', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $type = $_POST['type'] ?? 'dealer';
    $name = trim($_POST['name'] ?? '');
    $mobile = clean_mobile($_POST['whatsapp'] ?? '');
    $lang = ($_POST['lang'] ?? 'hi') === 'en' ? 'en' : 'hi';
    if ($name === '' || !valid_mobile($mobile)) {
        flash('Name and a valid WhatsApp number are required', 'err');
        redirect('/admin/dealers');
    }
    if (DB::val('SELECT id FROM users WHERE mobile = ? AND role IN ("dealer","installer","admin","verifier")', [$mobile])) {
        flash('A login with this mobile number already exists', 'err');
        redirect('/admin/dealers');
    }
    $pw = (string)($_POST['password'] ?? '');
    if ($pw !== '' && strlen($pw) < 6) {
        flash('Password must be at least 6 characters', 'err');
        redirect('/admin/dealers');
    }
    $pwHash = $pw !== '' ? password_hash($pw, PASSWORD_DEFAULT) : null;
    if ($type === 'dealer') {
        $did = DB::insert('dealers', ['business_name' => $name, 'owner_name' => trim($_POST['owner'] ?? '') ?: null, 'place' => trim($_POST['place'] ?? '') ?: null, 'city' => trim($_POST['place'] ?? '') ?: null, 'pincode' => trim($_POST['pincode'] ?? '') ?: null, 'whatsapp' => $mobile, 'gstin' => strtoupper(trim($_POST['gstin'] ?? '')) ?: null, 'lang' => $lang, 'status' => 'active']);
        $existing = DB::one('SELECT id FROM users WHERE mobile = ?', [$mobile]);
        if ($existing) {
            DB::update('users', ['role' => 'dealer', 'dealer_id' => $did, 'name' => trim($_POST['owner'] ?? '') ?: $name, 'lang' => $lang], 'id = ?', [$existing['id']]);
        } else {
            DB::insert('users', ['role' => 'dealer', 'name' => trim($_POST['owner'] ?? '') ?: $name, 'mobile' => $mobile, 'dealer_id' => $did, 'city' => $_POST['place'] ?? null, 'pincode' => $_POST['pincode'] ?? null, 'lang' => $lang]);
        }
        $redirect = '/admin/dealers?id=' . $did;
    } else {
        $did = (int)($_POST['dealer_id'] ?? 0) ?: null;
        $existing = DB::one('SELECT id FROM users WHERE mobile = ?', [$mobile]);
        if ($existing) {
            DB::update('users', ['role' => 'installer', 'dealer_id' => $did, 'name' => $name, 'lang' => $lang], 'id = ?', [$existing['id']]);
        } else {
            DB::insert('users', ['role' => 'installer', 'name' => $name, 'mobile' => $mobile, 'dealer_id' => $did, 'city' => $_POST['place'] ?? null, 'pincode' => $_POST['pincode'] ?? null, 'lang' => $lang]);
        }
        $redirect = '/admin/dealers' . ($did ? '?id=' . $did : '');
    }
    if ($pwHash) {
        DB::run('UPDATE users SET password_hash = ? WHERE mobile = ?', [$pwHash, $mobile]);
    }
    if (!empty($_POST['send_link'])) {
        WhatsApp::sendBilingual(null, $mobile, $name, $type === 'dealer' ? 'dealer' : 'installer', 'app_link', ['name' => $name, 'mobile' => $mobile, 'app_link' => config('app_download_url') ?: url('/app')], null, $lang);
    }
    flash(ucfirst($type) . ' added' . (!empty($_POST['send_link']) ? ' and app link sent on WhatsApp' : ''));
    redirect($redirect);
});

$router->post('/admin/dealers/{id}', function ($id) {
    Auth::requireStaff(['admin']);
    csrf_check();
    $d = $_POST;
    DB::update('dealers', ['business_name' => $d['business_name'], 'owner_name' => $d['owner_name'] ?: null, 'place' => $d['place'] ?: null, 'city' => $d['place'] ?: null, 'pincode' => $d['pincode'] ?: null,
        'whatsapp' => clean_mobile($d['whatsapp']), 'gstin' => strtoupper($d['gstin'] ?? '') ?: null, 'lang' => ($d['lang'] ?? 'hi') === 'en' ? 'en' : 'hi', 'status' => in_array($d['status'] ?? '', ['active', 'blocked'], true) ? $d['status'] : 'active',
        'lat' => $d['lat'] !== '' ? (float)$d['lat'] : null, 'lng' => $d['lng'] !== '' ? (float)$d['lng'] : null, 'show_in_locator' => !empty($d['show_in_locator']) ? 1 : 0], 'id = ?', [(int)$id]);
    if (($d['status'] ?? '') === 'blocked') DB::run("UPDATE users SET status='blocked' WHERE dealer_id = ?", [(int)$id]);
    if (($d['status'] ?? '') === 'active') DB::run("UPDATE users SET status='active' WHERE dealer_id = ? AND role='dealer'", [(int)$id]);
    flash('Dealer saved');
    redirect('/admin/dealers?id=' . (int)$id);
});

$router->post('/admin/users/{id}/toggle', function ($id) {
    $me = Auth::requireStaff(['admin']);
    csrf_check();
    if ((int)$id === (int)$me['id']) redirect($_SERVER['HTTP_REFERER'] ?? '/admin');
    DB::run("UPDATE users SET status = IF(status='active','blocked','active') WHERE id = ?", [(int)$id]);
    DB::run('DELETE FROM api_tokens WHERE user_id = ? AND (SELECT status FROM users WHERE id = ?) = "blocked"', [(int)$id, (int)$id]);
    flash('Login updated');
    redirect($_SERVER['HTTP_REFERER'] ?? '/admin/dealers');
});

$router->post('/admin/users/{id}/password', function ($id) {
    Auth::requireStaff(['admin']);
    csrf_check();
    $pw = (string)($_POST['password'] ?? '');
    $u = DB::one('SELECT id, role FROM users WHERE id = ?', [(int)$id]);
    if (!$u || in_array($u['role'], ['admin', 'verifier'], true) || strlen($pw) < 6) {
        flash('Password must be at least 6 characters', 'err');
    } else {
        DB::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), (int)$id]);
        DB::run('DELETE FROM api_tokens WHERE user_id = ?', [(int)$id]);
        flash('App password updated');
    }
    redirect($_SERVER['HTTP_REFERER'] ?? '/admin/dealers');
});

$router->post('/admin/users/{id}/applink', function ($id) {
    Auth::requireStaff(['admin']);
    csrf_check();
    $u = DB::one('SELECT * FROM users WHERE id = ?', [(int)$id]);
    if ($u && $u['mobile']) {
        WhatsApp::sendBilingual(null, $u['mobile'], (string)$u['name'], $u['role'] === 'dealer' ? 'dealer' : 'installer', 'app_link', ['name' => $u['name'], 'mobile' => $u['mobile'], 'app_link' => config('app_download_url') ?: url('/app')], null, $u['lang']);
        flash('App link sent to ' . mask_mobile($u['mobile']));
    }
    redirect($_SERVER['HTTP_REFERER'] ?? '/admin/dealers');
});

$router->post('/admin/dealers/{id}/ledger', function ($id) {
    Auth::requireStaff(['admin']);
    csrf_check();
    $type = in_array($_POST['type'] ?? '', ['invoice', 'payment', 'credit_note', 'opening'], true) ? $_POST['type'] : 'invoice';
    $amt = abs((float)($_POST['amount'] ?? 0));
    if (in_array($type, ['payment', 'credit_note'], true)) $amt = -$amt;
    DB::insert('ledger_entries', ['dealer_id' => (int)$id, 'entry_date' => $_POST['entry_date'] ?: date('Y-m-d'), 'type' => $type, 'ref' => trim($_POST['ref'] ?? '') ?: null, 'amount' => $amt, 'note' => trim($_POST['note'] ?? '') ?: null]);
    flash('Ledger entry added');
    redirect('/admin/dealers?id=' . (int)$id . '#ledger');
});

// ------------------------------------------------------------------ products, serials, templates
$router->get('/admin/products', function () {
    Auth::requireStaff(['admin']);
    $products = DB::all('SELECT p.*, c.name_en cat FROM products p JOIN categories c ON c.id = p.category_id ORDER BY c.sort, p.sort');
    $cats = DB::all('SELECT * FROM categories ORDER BY sort');
    $stats = DB::one("SELECT COUNT(*) master, (SELECT COUNT(*) FROM warranty_registrations WHERE status='verified') registered, (SELECT COUNT(*) FROM warranty_registrations WHERE sn_check='duplicate') dups FROM serials");
    $q = trim($_GET['sq'] ?? '');
    $serials = DB::all('SELECT s.*, p.name_en pname, d.business_name FROM serials s LEFT JOIN products p ON p.id = s.product_id LEFT JOIN dealers d ON d.id = s.dealer_id ' . ($q ? 'WHERE s.serial_no LIKE ? OR s.batch LIKE ?' : '') . ' ORDER BY s.id DESC LIMIT 30', $q ? ['%' . $q . '%', '%' . $q . '%'] : []);
    $templates = DB::all('SELECT * FROM whatsapp_templates ORDER BY tkey, lang');
    $reasons = DB::all('SELECT * FROM invalid_reasons ORDER BY sort');
    $edit = !empty($_GET['edit']) ? DB::one('SELECT * FROM products WHERE id = ?', [(int)$_GET['edit']]) : null;
    $dealers = DB::all("SELECT id, business_name FROM dealers WHERE status='active' ORDER BY business_name");
    $models = Warranty::rulesList();
    view('admin/products', compact('products', 'cats', 'stats', 'serials', 'templates', 'reasons', 'edit', 'dealers', 'models') + ['title' => 'Products, serials & templates'], 'admin/layout');
});

// Model-code (S.N.) master: only S.N.s starting with these codes are valid; months = warranty period.
// Website products: one clear list with photo, price and an Edit button (the edit form opens on top).
$router->get('/admin/website-products', function () {
    Auth::requireStaff(['admin']);
    $q = trim($_GET['q'] ?? '');
    $cat = (int)($_GET['cat'] ?? 0);
    $where = []; $args = [];
    if ($q !== '') { $where[] = '(p.name_en LIKE ? OR p.capacity LIKE ? OR p.model LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
    if ($cat) { $where[] = 'p.category_id = ?'; $args[] = $cat; }
    $products = DB::all('SELECT p.*, c.name_en cat FROM products p JOIN categories c ON c.id = p.category_id ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY c.sort, p.sort, p.id', $args);
    $cats = DB::all('SELECT * FROM categories ORDER BY sort');
    $edit = isset($_GET['edit']) ? ((int)$_GET['edit'] ? DB::one('SELECT * FROM products WHERE id = ?', [(int)$_GET['edit']]) : []) : null;
    view('admin/website_products', compact('products', 'cats', 'edit', 'q', 'cat') + ['title' => 'Website products'], 'admin/layout');
});

$router->post('/admin/models/save', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $code = preg_replace('/[^A-Z0-9]/', '', strtoupper($_POST['code'] ?? ''));
    $months = (int)($_POST['months'] ?? 0);
    if (strlen($code) < 4 || $months < 1 || $months > 240) {
        flash('Model code (min 4 letters/digits) and warranty months (1-240) required', 'err');
        redirect('/admin/products#models');
    }
    $rules = Warranty::rulesList();
    $old = preg_replace('/[^A-Z0-9]/', '', strtoupper($_POST['old_code'] ?? ''));
    if ($old !== '' && $old !== $code) {
        unset($rules[$old]);
    }
    $rules[$code] = $months;
    Warranty::saveRules($rules);
    flash('Model code ' . $code . ' saved');
    redirect('/admin/products#models');
});

$router->post('/admin/models/delete', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $rules = Warranty::rulesList();
    unset($rules[strtoupper($_POST['code'] ?? '')]);
    Warranty::saveRules($rules);
    flash('Model code removed');
    redirect('/admin/products#models');
});

$router->post('/admin/products/save', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $d = $_POST;
    $specs = [];
    foreach (preg_split('/\r?\n/', (string)($d['specs'] ?? '')) as $line) {
        if (str_contains($line, ':')) {
            [$k, $v] = array_map('trim', explode(':', $line, 2));
            if ($k !== '') $specs[$k] = $v;
        }
    }
    $features = array_values(array_filter(array_map('trim', explode(',', (string)($d['features'] ?? '')))));
    $row = [
        'category_id' => (int)$d['category_id'], 'name_en' => trim($d['name_en']), 'name_hi' => trim($d['name_hi'] ?? '') ?: null, 'model' => trim($d['model'] ?? '') ?: null,
        'item_type' => trim($d['item_type'] ?? '') ?: null, 'capacity' => trim($d['capacity'] ?? '') ?: null, 'volt' => trim($d['volt'] ?? '') ?: null, 'serial_prefix' => strtoupper(trim($d['serial_prefix'] ?? '')) ?: null,
        'warranty_months' => (int)($d['warranty_months'] ?? 0), 'price' => $d['price'] !== '' ? (float)$d['price'] : null, 'mrp' => $d['mrp'] !== '' ? (float)$d['mrp'] : null,
        'dealer_price' => $d['dealer_price'] !== '' ? (float)$d['dealer_price'] : null, 'price_on_request' => !empty($d['price_on_request']) ? 1 : 0, 'unit' => trim($d['unit'] ?? '') ?: null,
        'tagline_en' => trim($d['tagline_en'] ?? '') ?: null, 'tagline_hi' => trim($d['tagline_hi'] ?? '') ?: null, 'sub_group' => trim($d['sub_group'] ?? '') ?: null,
        'badge' => trim($d['badge'] ?? '') ?: null, 'hsn' => trim($d['hsn'] ?? '') ?: null, 'gst_rate' => (float)($d['gst_rate'] ?? 18), 'stock' => (int)($d['stock'] ?? 100),
        'is_active' => !empty($d['is_active']) ? 1 : 0, 'is_bestseller' => !empty($d['is_bestseller']) ? 1 : 0, 'sort' => (int)($d['sort'] ?? 0),
        'specs' => $specs ? json_encode($specs, JSON_UNESCAPED_UNICODE) : null, 'features' => $features ? json_encode($features, JSON_UNESCAPED_UNICODE) : null,
        'description_en' => trim($d['description_en'] ?? '') ?: null, 'battery_type' => trim($d['battery_type'] ?? '') ?: null, 'best_for' => trim($d['best_for'] ?? '') ?: null,
    ];
    // photos go to the persistent storage volume (public/assets is rebuilt on every deploy)
    if (!empty($_FILES['image']['name']) && ($img = save_uploaded_file($_FILES['image'], 'pimg', ['jpg', 'jpeg', 'png', 'webp']))) {
        $row['image'] = $img;
    }
    // gallery: keep the ticked old photos, add new uploads (main photo + up to 8 more)
    $old = !empty($d['id']) ? (json_decode((string)DB::val('SELECT gallery FROM products WHERE id = ?', [(int)$d['id']]), true) ?: []) : [];
    $remove = (array)($d['gallery_remove'] ?? []);
    $gallery = array_values(array_filter($old, fn($g) => !in_array($g, $remove, true)));
    if (!empty($_FILES['gallery']['name']) && is_array($_FILES['gallery']['name'])) {
        foreach ($_FILES['gallery']['name'] as $k => $n) {
            if ($n === '' || count($gallery) >= 8) continue;
            $f = ['name' => $n, 'tmp_name' => $_FILES['gallery']['tmp_name'][$k], 'error' => $_FILES['gallery']['error'][$k]];
            if ($g = save_uploaded_file($f, 'pimg', ['jpg', 'jpeg', 'png', 'webp'])) $gallery[] = $g;
        }
    }
    $row['gallery'] = $gallery ? json_encode($gallery, JSON_UNESCAPED_SLASHES) : null;
    if (!empty($d['id'])) {
        DB::update('products', $row, 'id = ?', [(int)$d['id']]);
    } else {
        $row['slug'] = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($row['name_en'])), '-') . '-' . substr(random_token(2), 0, 3);
        $d['id'] = DB::insert('products', $row);
    }
    flash('Product saved: ' . $row['name_en']);
    redirect('/admin/website-products#p' . (int)$d['id']);
});

$router->post('/admin/serials/import', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    if (empty($_FILES['file']['tmp_name'])) {
        flash('Choose an Excel / CSV file', 'err');
        redirect('/admin/products#serials');
    }
    try {
        $rows = Spreadsheet::read($_FILES['file']['tmp_name'], $_FILES['file']['name']);
    } catch (Throwable $e) {
        flash($e->getMessage(), 'err');
        redirect('/admin/products#serials');
    }
    $head = array_map(fn($h) => strtolower(preg_replace('/[^a-z]/i', '', $h)), $rows[0] ?? []);
    $idx = fn(array $names) => array_values(array_intersect_key(array_flip($head), array_flip($names)))[0] ?? null;
    $cSn = $idx(['sn', 'serial', 'serialno', 'serialnumber']);
    if ($cSn === null) {
        $cSn = 0;
        $hasHead = false;
    } else {
        $hasHead = true;
    }
    $cItem = $idx(['item', 'product', 'model', 'itemname']);
    $cCap = $idx(['capacity', 'kw']);
    $cVolt = $idx(['volt', 'voltage', 'v']);
    $cBatch = $idx(['batch', 'lot']);
    $cDealer = $idx(['dealer', 'soldto']);
    $cInv = $idx(['invoice', 'invoiceno']);
    $products = DB::all('SELECT id, name_en, model, serial_prefix, capacity, volt FROM products');
    $dealers = DB::all('SELECT id, business_name FROM dealers');
    $added = $skipped = 0;
    $defaultProduct = (int)($_POST['product_id'] ?? 0) ?: null;
    foreach (array_slice($rows, $hasHead ? 1 : 0) as $r) {
        $sn = Warranty::normalizeSerial((string)($r[$cSn] ?? ''));
        if ($sn === '') continue;
        $item = $cItem !== null ? trim((string)($r[$cItem] ?? '')) : '';
        $cap = $cCap !== null ? trim((string)($r[$cCap] ?? '')) : '';
        $volt = $cVolt !== null ? trim((string)($r[$cVolt] ?? '')) : '';
        $pid = $defaultProduct;
        foreach ($products as $p) {
            if (($item && (strcasecmp($item, $p['name_en']) === 0 || strcasecmp($item, (string)$p['model']) === 0)) || ($p['serial_prefix'] && str_starts_with($sn, $p['serial_prefix']) && !$pid)) {
                $pid = (int)$p['id'];
                if ($item) break;
            }
        }
        $did = null;
        if ($cDealer !== null && ($dn = trim((string)($r[$cDealer] ?? ''))) !== '') {
            foreach ($dealers as $d) if (strcasecmp($d['business_name'], $dn) === 0) $did = (int)$d['id'];
        }
        $st = DB::run('INSERT IGNORE INTO serials (serial_no, product_id, item, capacity, volt, batch, dealer_id, invoice_no, status) VALUES (?,?,?,?,?,?,?,?,?)', [
            $sn, $pid, $item ?: null, $cap ?: null, $volt ?: null, ($cBatch !== null ? (trim((string)($r[$cBatch] ?? '')) ?: null) : (($_POST['batch'] ?? '') ?: null)), $did,
            $cInv !== null ? (trim((string)($r[$cInv] ?? '')) ?: null) : null, $did ? 'sold' : 'in_stock']);
        if ($st->rowCount()) {
            $added++;
            Warranty::event(null, $sn, 'factory', 'Serial imported' . ($cBatch !== null && !empty($r[$cBatch]) ? ' · factory batch ' . $r[$cBatch] : ''), Auth::id());
            if ($did) Warranty::event(null, $sn, 'sold', 'Sold to ' . DB::val('SELECT business_name FROM dealers WHERE id = ?', [$did]) . ($cInv !== null && !empty($r[$cInv]) ? ' · invoice ' . $r[$cInv] : ''), Auth::id());
        } else {
            $skipped++;
        }
    }
    flash("$added serial numbers imported" . ($skipped ? ", $skipped skipped (already in master)" : ''));
    redirect('/admin/products#serials');
});

$router->get('/admin/serials/sample.xlsx', function () {
    Auth::requireStaff(['admin']);
    Spreadsheet::download('serial_import_sample.xlsx', [['S.N.', 'Item', 'Capacity', 'Volt', 'Batch', 'Dealer', 'Invoice'], ['JSE55-24-2612-0901', 'JSE 5.5 KW-24V', '5.5 KW', '24V', 'Dec 26', 'Kumar Electricals', 'JSE/1101']]);
});

$router->post('/admin/serials/assign', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $list = array_filter(array_map([Warranty::class, 'normalizeSerial'], preg_split('/[\s,]+/', (string)($_POST['serials'] ?? ''))));
    $did = (int)($_POST['dealer_id'] ?? 0);
    $dn = DB::val('SELECT business_name FROM dealers WHERE id = ?', [$did]);
    $n = 0;
    foreach ($list as $sn) {
        $c = DB::run("UPDATE serials SET dealer_id = ?, invoice_no = ?, sold_at = CURDATE(), status = IF(status='registered','registered','sold') WHERE serial_no = ?", [$did, trim($_POST['invoice_no'] ?? '') ?: null, $sn])->rowCount();
        if ($c) {
            $n++;
            Warranty::event(null, $sn, 'sold', 'Sold to ' . $dn . (!empty($_POST['invoice_no']) ? ' · invoice ' . $_POST['invoice_no'] : ''), Auth::id());
        }
    }
    flash("$n serials assigned to $dn");
    redirect('/admin/products#serials');
});

$router->post('/admin/templates', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    foreach ((array)($_POST['tpl'] ?? []) as $id => $t) {
        DB::update('whatsapp_templates', ['body' => (string)$t['body'], 'meta_template_name' => trim((string)($t['meta'] ?? '')) ?: null], 'id = ?', [(int)$id]);
    }
    foreach ((array)($_POST['reason'] ?? []) as $id => $r) {
        DB::update('invalid_reasons', ['label_en' => trim($r['en']), 'label_hi' => trim($r['hi'])], 'id = ?', [(int)$id]);
    }
    if (!empty($_POST['new_reason_en'])) {
        DB::insert('invalid_reasons', ['code' => 'r_' . substr(random_token(3), 0, 6), 'label_en' => trim($_POST['new_reason_en']), 'label_hi' => trim($_POST['new_reason_hi'] ?? '') ?: trim($_POST['new_reason_en']), 'sort' => 50]);
    }
    flash('Templates saved');
    redirect('/admin/products#templates');
});

// ------------------------------------------------------------------ reports
$router->get('/admin/reports', function () {
    Auth::requireStaff(['admin']);
    $roles = DB::all("SELECT role, COUNT(*) c FROM users GROUP BY role");
    $waToday = DB::all("SELECT l.*, w.wr_no FROM whatsapp_log l LEFT JOIN warranty_registrations w ON w.id = l.wr_id WHERE DATE(l.created_at) = CURDATE() ORDER BY l.id DESC LIMIT 12");
    view('admin/reports', compact('roles', 'waToday') + ['title' => 'Reports & access'], 'admin/layout');
});

$router->get('/admin/reports/{type}', function ($type) {
    Auth::requireStaff(['admin']);
    $fmt = $_GET['format'] ?? 'xlsx';
    $from = $_GET['from'] ?? date('Y-m-01', strtotime('-11 months'));
    $to = $_GET['to'] ?? date('Y-m-d');
    $args = [$from . ' 00:00:00', $to . ' 23:59:59'];
    switch ($type) {
        case 'monthly':
            $title = 'Month-wise registrations';
            $rows = [['Month', 'Registered', 'Verified', 'Invalid', 'Pending']];
            foreach (DB::all("SELECT DATE_FORMAT(submitted_at,'%Y-%m') m, COUNT(*) t, SUM(status='verified') v, SUM(status='invalid') i, SUM(status='pending') p FROM warranty_registrations WHERE submitted_at BETWEEN ? AND ? GROUP BY m ORDER BY m", $args) as $r) $rows[] = [$r['m'], (int)$r['t'], (int)$r['v'], (int)$r['i'], (int)$r['p']];
            break;
        case 'dealers':
            $title = 'Dealer / installer performance';
            $rows = [['Dealer', 'Installer', 'Registrations', 'Verified', 'Invalid', 'Invalid %']];
            foreach (DB::all("SELECT COALESCE(d.business_name, w.dealer_name_place, '-') dealer, COALESCE(u.name,'-') inst, COUNT(*) t, SUM(w.status='verified') v, SUM(w.status='invalid') i FROM warranty_registrations w LEFT JOIN dealers d ON d.id = w.dealer_id LEFT JOIN users u ON u.id = w.installer_id WHERE w.submitted_at BETWEEN ? AND ? GROUP BY dealer, inst ORDER BY dealer, t DESC", $args) as $r) $rows[] = [$r['dealer'], $r['inst'], (int)$r['t'], (int)$r['v'], (int)$r['i'], $r['t'] ? round($r['i'] / $r['t'] * 100) . '%' : '0%'];
            break;
        case 'products':
            $title = 'Product-wise installs';
            $rows = [['Item', 'Capacity', 'Volt', 'Registrations', 'Verified']];
            foreach (DB::all("SELECT item_name, capacity, volt, COUNT(*) t, SUM(status='verified') v FROM warranty_registrations WHERE submitted_at BETWEEN ? AND ? GROUP BY item_name, capacity, volt ORDER BY t DESC", $args) as $r) $rows[] = [$r['item_name'], $r['capacity'], $r['volt'], (int)$r['t'], (int)$r['v']];
            break;
        case 'reasons':
            $title = 'Invalid reasons';
            $rows = [['Reason', 'Count']];
            foreach (DB::all("SELECT invalid_reason_en r, COUNT(*) c FROM warranty_registrations WHERE status='invalid' AND decided_at BETWEEN ? AND ? GROUP BY r ORDER BY c DESC", $args) as $r) $rows[] = [$r['r'], (int)$r['c']];
            break;
        case 'expiring':
            $days = (int)($_GET['days'] ?? 90);
            $title = "Expiring warranties — next $days days";
            $rows = [['WR no.', 'S.N.', 'Item', 'Customer', 'WhatsApp', 'Dealer', 'Valid till', 'Days left']];
            foreach (DB::all("SELECT * FROM warranty_registrations WHERE status='verified' AND warranty_end BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY) ORDER BY warranty_end", [$days]) as $r) $rows[] = [$r['wr_no'], $r['serial_no'], trim($r['item_name'] . ' ' . $r['capacity']), $r['customer_name'], $r['customer_whatsapp'], $r['dealer_name_place'], $r['warranty_end'], (int)floor((strtotime($r['warranty_end']) - strtotime('today')) / 86400)];
            break;
        case 'whatsapp':
            $title = 'WhatsApp delivery log';
            $rows = [['Time', 'To', 'Number', 'Type', 'Message', 'Language', 'Status', 'Error']];
            foreach (DB::all("SELECT * FROM whatsapp_log WHERE created_at BETWEEN ? AND ? ORDER BY id DESC", $args) as $r) $rows[] = [$r['created_at'], $r['to_name'], $r['to_number'], $r['recipient_type'], $r['tkey'], $r['lang'], $r['status'], $r['error']];
            break;
        default:
            redirect('/admin/reports');
    }
    if ($fmt === 'pdf') Spreadsheet::pdf($type . '_' . date('Ymd') . '.pdf', $title . ' (' . $from . ' → ' . $to . ')', $rows);
    Spreadsheet::download($type . '_' . date('Ymd') . '.xlsx', $rows, $title);
});

require __DIR__ . '/admin_store.php';
