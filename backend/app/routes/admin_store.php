<?php
/** @var Router $router  — Admin panel: store, service, leads, content, settings */

$router->get('/admin/orders', function () {
    Auth::requireStaff(['admin']);
    $st = $_GET['status'] ?? '';
    $rows = DB::all('SELECT o.*, u.name uname, u.role urole, (SELECT COUNT(*) FROM order_items i WHERE i.order_id = o.id) items FROM orders o JOIN users u ON u.id = o.user_id ' . ($st ? 'WHERE o.status = ?' : '') . ' ORDER BY o.id DESC LIMIT 200', $st ? [$st] : []);
    $sel = !empty($_GET['id']) ? Store::order((int)$_GET['id']) : null;
    view('admin/orders', compact('rows', 'sel', 'st') + ['title' => 'Orders'], 'admin/layout');
});
$router->post('/admin/orders/{id}', function ($id) {
    Auth::requireStaff(['admin']);
    csrf_check();
    $o = DB::one('SELECT o.*, u.dealer_id FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', [(int)$id]);
    if (!$o) redirect('/admin/orders');
    $status = $_POST['status'] ?? $o['status'];
    $upd = ['status' => $status, 'awb' => trim($_POST['awb'] ?? '') ?: $o['awb'], 'payment_status' => $_POST['payment_status'] ?? $o['payment_status']];
    DB::update('orders', $upd, 'id = ?', [(int)$id]);
    if ($status !== $o['status']) {
        DB::insert('order_events', ['order_id' => (int)$id, 'status' => $status, 'note' => ucfirst(str_replace('_', ' ', $status)) . ($upd['awb'] && $status === 'shipped' ? ' · AWB ' . $upd['awb'] : '')]);
    }
    if (in_array($status, ['packed', 'shipped', 'out_for_delivery', 'delivered'], true) && !$o['invoice_no']) {
        $inv = Store::assignInvoice((int)$id);
        if ($o['is_dealer_order'] && $o['dealer_id']) {
            DB::insert('ledger_entries', ['dealer_id' => $o['dealer_id'], 'entry_date' => date('Y-m-d'), 'type' => 'invoice', 'ref' => $inv, 'amount' => $o['total'], 'note' => 'Order ' . $o['order_no']]);
            if ($o['payment_status'] === 'paid' || $upd['payment_status'] === 'paid') {
                DB::insert('ledger_entries', ['dealer_id' => $o['dealer_id'], 'entry_date' => date('Y-m-d'), 'type' => 'payment', 'ref' => $o['payment_method'], 'amount' => -$o['total'], 'note' => 'Paid online · ' . $o['order_no']]);
            }
        }
    }
    flash('Order updated');
    redirect('/admin/orders?id=' . (int)$id);
});

$router->get('/admin/complaints', function () {
    Auth::requireStaff(['admin']);
    $st = $_GET['status'] ?? '';
    $rows = DB::all('SELECT * FROM complaints ' . ($st ? 'WHERE status = ?' : '') . ' ORDER BY FIELD(status,"registered","remote_check","technician_assigned","resolved","closed"), id DESC LIMIT 200', $st ? [$st] : []);
    $sel = !empty($_GET['id']) ? DB::one('SELECT * FROM complaints WHERE id = ?', [(int)$_GET['id']]) : null;
    $events = $sel ? DB::all('SELECT * FROM complaint_events WHERE complaint_id = ? ORDER BY id', [$sel['id']]) : [];
    $wr = $sel && $sel['serial_no'] ? DB::one("SELECT * FROM warranty_registrations WHERE serial_no = ? AND status='verified' ORDER BY id DESC LIMIT 1", [$sel['serial_no']]) : null;
    view('admin/complaints', compact('rows', 'sel', 'events', 'wr', 'st') + ['title' => 'Service tickets'], 'admin/layout');
});
$router->post('/admin/complaints/{id}', function ($id) {
    Auth::requireStaff(['admin']);
    csrf_check();
    $c = DB::one('SELECT * FROM complaints WHERE id = ?', [(int)$id]);
    $d = $_POST;
    $status = $d['status'] ?? $c['status'];
    DB::update('complaints', [
        'status' => $status, 'technician_name' => trim($d['technician_name'] ?? '') ?: null, 'technician_mobile' => clean_mobile($d['technician_mobile'] ?? '') ?: null,
        'visit_at' => !empty($d['visit_at']) ? date('Y-m-d H:i:s', strtotime($d['visit_at'])) : null, 'report_issue' => trim($d['report_issue'] ?? '') ?: null,
        'report_action' => trim($d['report_action'] ?? '') ?: null, 'report_parts' => trim($d['report_parts'] ?? '') ?: null, 'charge' => ($d['charge'] ?? '') !== '' ? (float)$d['charge'] : null,
    ], 'id = ?', [(int)$id]);
    if ($status !== $c['status'] || !empty($d['note'])) {
        $labels = ['registered' => 'Complaint registered', 'remote_check' => 'Remote check by support', 'technician_assigned' => 'Technician assigned ' . ($d['technician_name'] ?? ''), 'resolved' => 'Resolved', 'closed' => 'Closed'];
        DB::insert('complaint_events', ['complaint_id' => (int)$id, 'status' => $status, 'note' => trim(($status !== $c['status'] ? $labels[$status] : '') . ' ' . ($d['note'] ?? ''))]);
        if ($c['wr_id'] && $status === 'resolved') Warranty::event((int)$c['wr_id'], (string)$c['serial_no'], 'service', $c['ticket_no'] . ' · Resolved · ' . money($d['charge'] ?: 0) . ($c['under_warranty'] ? ' (warranty)' : ''), Auth::id());
    }
    flash('Ticket updated');
    redirect('/admin/complaints?id=' . (int)$id);
});

$router->get('/admin/surveys', function () {
    Auth::requireStaff(['admin']);
    $surveys = DB::all('SELECT * FROM site_surveys ORDER BY id DESC LIMIT 200');
    $quotes = DB::all('SELECT * FROM quotations ORDER BY id DESC LIMIT 200');
    $survey = !empty($_GET['quote']) ? DB::one('SELECT * FROM site_surveys WHERE id = ?', [(int)$_GET['quote']]) : null;
    view('admin/surveys', compact('surveys', 'quotes', 'survey') + ['title' => 'Site surveys & quotations'], 'admin/layout');
});
$router->post('/admin/surveys/{id}/status', function ($id) {
    Auth::requireStaff(['admin']);
    csrf_check();
    DB::update('site_surveys', ['status' => $_POST['status'], 'notes' => trim($_POST['notes'] ?? '') ?: null], 'id = ?', [(int)$id]);
    flash('Survey updated');
    redirect('/admin/surveys');
});
$router->post('/admin/quotations', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $items = [];
    $total = 0;
    foreach ((array)($_POST['item'] ?? []) as $i => $name) {
        $amt = (float)($_POST['amount'][$i] ?? 0);
        if (trim($name) !== '' && $amt > 0) {
            $items[] = [trim($name), $amt];
            $total += $amt;
        }
    }
    $mobile = clean_mobile($_POST['mobile'] ?? '');
    $uid = DB::val('SELECT id FROM users WHERE mobile = ?', [$mobile]) ?: null;
    $n = 'QT-' . str_pad((string)((int)DB::val('SELECT COALESCE(MAX(id),0) FROM quotations') + 215), 4, '0', STR_PAD_LEFT);
    DB::insert('quotations', ['qt_no' => $n, 'user_id' => $uid, 'survey_id' => (int)($_POST['survey_id'] ?? 0) ?: null, 'customer_name' => trim($_POST['customer_name']), 'mobile' => $mobile, 'items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'total' => $total, 'valid_until' => date('Y-m-d', strtotime('+15 days'))]);
    if (!empty($_POST['survey_id'])) DB::run("UPDATE site_surveys SET status='quoted' WHERE id = ?", [(int)$_POST['survey_id']]);
    flash("Quotation $n created — customer sees it in the app and website account");
    redirect('/admin/surveys');
});

$router->get('/admin/leads', function () {
    Auth::requireStaff(['admin']);
    $apps = DB::all("SELECT * FROM dealers WHERE status IN ('pending','rejected') ORDER BY status, id DESC");
    $msgs = DB::all('SELECT * FROM contact_messages ORDER BY is_read, id DESC LIMIT 200');
    view('admin/leads', compact('apps', 'msgs') + ['title' => 'Enquiries & dealer leads'], 'admin/layout');
});
$router->post('/admin/leads/dealer/{id}', function ($id) {
    Auth::requireStaff(['admin']);
    csrf_check();
    $d = DB::one('SELECT * FROM dealers WHERE id = ?', [(int)$id]);
    if (($_POST['action'] ?? '') === 'approve') {
        DB::run("UPDATE dealers SET status='active' WHERE id = ?", [(int)$id]);
        $u = DB::one('SELECT * FROM users WHERE mobile = ?', [$d['whatsapp']]);
        if ($u) DB::update('users', ['role' => 'dealer', 'dealer_id' => $d['id'], 'name' => $u['name'] ?: $d['owner_name']], 'id = ?', [$u['id']]);
        else DB::insert('users', ['role' => 'dealer', 'dealer_id' => $d['id'], 'name' => $d['owner_name'], 'mobile' => $d['whatsapp'], 'city' => $d['city'], 'pincode' => $d['pincode'], 'lang' => $d['lang']]);
        WhatsApp::sendBilingual(null, $d['whatsapp'], $d['owner_name'] ?: $d['business_name'], 'dealer', 'app_link', ['name' => $d['owner_name'] ?: $d['business_name'], 'mobile' => $d['whatsapp'], 'app_link' => config('app_download_url') ?: url('/app')], null, $d['lang']);
        flash($d['business_name'] . ' approved — dealer login active and app link sent');
    } else {
        DB::run("UPDATE dealers SET status='rejected' WHERE id = ?", [(int)$id]);
        flash('Application rejected');
    }
    redirect('/admin/leads');
});
$router->post('/admin/leads/msg/{id}', function ($id) {
    Auth::requireStaff(['admin']);
    csrf_check();
    DB::run('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [(int)$id]);
    redirect('/admin/leads');
});

$router->get('/admin/customers', function () {
    Auth::requireStaff(['admin']);
    $q = trim($_GET['q'] ?? '');
    $rows = DB::all("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) orders, (SELECT COUNT(*) FROM warranty_registrations w WHERE w.customer_user_id = u.id AND w.status='verified') devices, (SELECT COUNT(*) FROM complaints c WHERE c.user_id = u.id) tickets
        FROM users u WHERE u.role = 'customer' " . ($q ? 'AND (u.name LIKE ? OR u.mobile LIKE ? OR u.email LIKE ?)' : '') . ' ORDER BY u.id DESC LIMIT 200', $q ? ['%' . $q . '%', '%' . $q . '%', '%' . $q . '%'] : []);
    view('admin/customers', compact('rows', 'q') + ['title' => 'Customers'], 'admin/layout');
});

$router->get('/admin/content', function () {
    Auth::requireStaff(['admin']);
    view('admin/content', ['stores' => DB::all('SELECT * FROM stores ORDER BY id'), 'downloads' => DB::all('SELECT * FROM downloads ORDER BY sort'), 'schemes' => DB::all('SELECT * FROM schemes ORDER BY id DESC'), 'title' => 'Stores, downloads & schemes'], 'admin/layout');
});
$router->post('/admin/content/{kind}', function ($kind) {
    Auth::requireStaff(['admin']);
    csrf_check();
    $d = $_POST;
    if ($kind === 'store') {
        $row = ['name' => trim($d['name']), 'address' => trim($d['address']), 'pincode' => trim($d['pincode'] ?? '') ?: null, 'phone' => trim($d['phone'] ?? '') ?: null, 'lat' => ($d['lat'] ?? '') !== '' ? (float)$d['lat'] : null, 'lng' => ($d['lng'] ?? '') !== '' ? (float)$d['lng'] : null, 'is_active' => !empty($d['is_active']) ? 1 : 0];
        !empty($d['id']) ? DB::update('stores', $row, 'id = ?', [(int)$d['id']]) : DB::insert('stores', $row);
    } elseif ($kind === 'download') {
        $row = ['title_en' => trim($d['title_en']), 'title_hi' => trim($d['title_hi'] ?? '') ?: null, 'subtitle' => trim($d['subtitle'] ?? '') ?: null, 'dealer_only' => !empty($d['dealer_only']) ? 1 : 0, 'sort' => (int)($d['sort'] ?? 0)];
        if (!empty($_FILES['file']['name']) && ($p = save_uploaded_file($_FILES['file'], 'files', ['pdf', 'jpg', 'png', 'xlsx', 'zip']))) $row['file'] = $p;
        !empty($d['id']) ? DB::update('downloads', $row, 'id = ?', [(int)$d['id']]) : DB::insert('downloads', $row);
    } elseif ($kind === 'scheme') {
        $row = ['title' => trim($d['title']), 'description' => trim($d['description'] ?? '') ?: null, 'target_amount' => (float)$d['target_amount'], 'bonus_pct' => (float)($d['bonus_pct'] ?? 0), 'starts_on' => $d['starts_on'], 'ends_on' => $d['ends_on'], 'is_active' => !empty($d['is_active']) ? 1 : 0];
        !empty($d['id']) ? DB::update('schemes', $row, 'id = ?', [(int)$d['id']]) : DB::insert('schemes', $row);
    }
    flash('Saved');
    redirect('/admin/content');
});

$router->get('/admin/website', function () {
    Auth::requireStaff(['admin']);
    view('admin/website', [
        'slides' => hero_slides(), 'groups' => editable_texts(),
        'defEn' => I18n::defaults('en'), 'defHi' => I18n::defaults('hi'),
        'ovEn' => json_decode((string)setting('txt_en', ''), true) ?: [], 'ovHi' => json_decode((string)setting('txt_hi', ''), true) ?: [],
        'title' => 'Website content',
    ], 'admin/layout');
});
$router->post('/admin/website/text', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $keys = array_merge(...array_values(editable_texts()));
    foreach (['en', 'hi'] as $l) {
        $def = I18n::defaults($l);
        $ov = json_decode((string)setting('txt_' . $l, ''), true) ?: [];
        foreach ($keys as $k) {
            if (!isset($_POST[$l][$k])) continue;
            $v = trim((string)$_POST[$l][$k]);
            if ($v === '' || $v === ($def[$k] ?? null)) unset($ov[$k]); else $ov[$k] = $v;
        }
        Settings::set('txt_' . $l, $ov ? json_encode($ov, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
    }
    flash('Website text saved');
    redirect('/admin/website#texts');
});
$router->post('/admin/website/hero', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $old = hero_slides();
    $rows = [];
    foreach ($old as $i => $r) {
        if (!empty($_POST['remove'][$i])) continue;
        $r['href'] = trim((string)($_POST['href'][$i] ?? $r['href'] ?? ''));
        $r['label'] = trim((string)($_POST['label'][$i] ?? $r['label'] ?? ''));
        $r['tag'] = trim((string)($_POST['tag'][$i] ?? $r['tag'] ?? ''));
        $r['_sort'] = (int)($_POST['sort'][$i] ?? $i + 1);
        $rows[] = $r;
    }
    $files = $_FILES['photos'] ?? null;
    if ($files && is_array($files['name'])) {
        foreach ($files['name'] as $j => $n) {
            if ($n === '' || count($rows) >= 12) continue;
            $f = ['name' => $n, 'tmp_name' => $files['tmp_name'][$j], 'error' => $files['error'][$j], 'size' => $files['size'][$j]];
            if ($p = save_uploaded_file($f, 'pimg', ['jpg', 'jpeg', 'png', 'webp'])) {
                $rows[] = ['img' => $p, 'href' => trim((string)($_POST['new_href'] ?? '')) ?: '/shop', 'label' => trim((string)($_POST['new_label'] ?? '')), '_sort' => 100 + $j];
            }
        }
    }
    usort($rows, fn($a, $b) => $a['_sort'] <=> $b['_sort']);
    $rows = array_map(function ($r) { unset($r['_sort']); return $r; }, $rows);
    if (!$rows) {
        flash('Keep at least one banner photo');
        redirect('/admin/website');
    }
    Settings::set('hero_slides', json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    flash('Banner photos saved');
    redirect('/admin/website');
});

$router->get('/admin/settings', function () {
    Auth::requireStaff(['admin']);
    $staff = DB::all("SELECT * FROM users WHERE role IN ('admin','verifier') ORDER BY role, id");
    view('admin/settings', ['staff' => $staff, 's' => Settings::all(), 'title' => 'Settings, users & roles'], 'admin/layout');
});
$router->post('/admin/settings', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $allowed = ['company_name', 'company_address', 'toll_free', 'tech_support', 'sales_phones', 'company_email', 'company_whatsapp', 'company_gstin', 'min_video_seconds', 'max_video_mb', 'block_unknown_serial',
        'wa_provider', 'wa_token', 'wa_phone_number_id', 'wa_verify_token', 'wa_app_secret', 'wa_mode', 'wa_use_templates', 'wa_api_version', 'otp_dev_mode', 'test_otp', 'test_numbers', 'warranty_prefix_rules', 'warranty_sn_strict', 'terms_text', 'privacy_text', 'otp_provider', 'wa_otp_template', 'msg91_authkey', 'msg91_template_id',
        'google_client_id', 'razorpay_key_id', 'razorpay_key_secret', 'delivery_free_above', 'delivery_charge', 'dealer_discount_pct'];
    foreach ($allowed as $k) {
        if (array_key_exists($k, $_POST)) {
            // keep secrets when the masked placeholder is submitted
            if (in_array($k, ['wa_token', 'razorpay_key_secret', 'msg91_authkey', 'wa_app_secret'], true) && $_POST[$k] === '••••••') continue;
            Settings::set($k, trim((string)$_POST[$k]));
        }
    }
    foreach (['block_unknown_serial', 'otp_dev_mode', 'wa_use_templates'] as $cb) {
        if (isset($_POST['_has_' . $cb])) Settings::set($cb, !empty($_POST[$cb]) ? '1' : '0');
    }
    flash('Settings saved');
    redirect('/admin/settings');
});
$router->post('/admin/staff', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $role = ($_POST['role'] ?? 'verifier') === 'admin' ? 'admin' : 'verifier';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($_POST['password'] ?? '') < 6) {
        flash('Valid email and a password of at least 6 characters are required', 'err');
        redirect('/admin/settings');
    }
    $ex = DB::one('SELECT id FROM users WHERE email = ?', [$email]);
    if ($ex) {
        DB::update('users', ['role' => $role, 'name' => trim($_POST['name'] ?? '') ?: $email, 'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT), 'status' => 'active'], 'id = ?', [$ex['id']]);
    } else {
        DB::insert('users', ['role' => $role, 'name' => trim($_POST['name'] ?? '') ?: $email, 'email' => $email, 'password_hash' => password_hash($_POST['password'], PASSWORD_DEFAULT), 'lang' => 'en']);
    }
    flash(ucfirst($role) . ' login saved for ' . $email);
    redirect('/admin/settings');
});
$router->post('/admin/demo/remove', function () {
    Auth::requireStaff(['admin']);
    csrf_check();
    require_once APP_ROOT . '/bin/demo.php';
    remove_demo();
    flash('Demo data removed');
    redirect('/admin/settings');
});
