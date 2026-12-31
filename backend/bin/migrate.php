<?php
/**
 * Installs / updates the database. Safe to run many times.
 *   php bin/migrate.php            schema + master data + admin user
 *   php bin/migrate.php --demo     also loads demo dealers, installers, serials and registrations
 * On shared hosting without SSH, open /install?key=APP_KEY once instead.
 */
if (PHP_SAPI !== 'cli' && !defined('JALON_WEB_INSTALL')) {
    exit('CLI only');
}
require_once dirname(__DIR__) . '/app/bootstrap.php';

function migrate_log(string $m): void
{
    if (PHP_SAPI === 'cli') {
        echo $m . PHP_EOL;
    } else {
        echo e($m) . '<br>';
    }
}

function run_sql_file(string $file): void
{
    $sql = file_get_contents($file);
    // strip comments, split on ; at line end
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*$/m', $sql) as $stmt) {
        $stmt = trim($stmt);
        if ($stmt !== '') {
            DB::pdo()->exec($stmt);
        }
    }
}

// wait for DB (containers start in parallel)
for ($i = 0; $i < 30; $i++) {
    try {
        DB::pdo();
        break;
    } catch (Throwable $e) {
        migrate_log('Waiting for database… ' . $e->getMessage());
        sleep(2);
    }
}

run_sql_file(APP_ROOT . '/database/schema.sql');
migrate_log('Schema OK');
run_sql_file(APP_ROOT . '/database/seed.sql');
migrate_log('Master data OK');
// Upgrade the old series-only S.N. rules to the client's model-code list (Dec 2026).
$oldRules = implode(',', array_map(fn($r) => DB::pdo()->quote($r), Warranty::OLD_SN_RULES));
if (DB::pdo()->exec("UPDATE settings SET value = " . DB::pdo()->quote(Warranty::DEFAULT_SN_RULES) . " WHERE `key` = 'warranty_prefix_rules' AND REPLACE(value, ' ', '') IN ($oldRules)")) {
    migrate_log('S.N. model-code rules updated');
}
// Client (18 Dec): an S.N. that starts with a model-code master code is valid — recheck "not in master" entries.
foreach (DB::all("SELECT id, serial_no FROM warranty_registrations WHERE sn_check = 'not_in_master'") as $w) {
    if (Warranty::prefixRule($w['serial_no'])) {
        DB::run("UPDATE warranty_registrations SET sn_check = 'valid' WHERE id = ?", [$w['id']]);
    }
}
// Client (18 Dec): product S.N. prefixes = the model codes (were JSE25, JSE55 …).
foreach (['jse-2-5kw-12v' => ['JSE25', 'JSEHBD2512'], 'jse-4-0kw-24v' => ['JSE40', 'JSEHBD4224'], 'jse-5-5kw-24v' => ['JSE55', 'JSEHBD5524'], 'jse-6-5kw-48v' => ['JSE65', 'JSEHBD6548'], 'jse-6-5kw-48v-p' => ['JSE65P', 'JSEHBDP6548'], 'jse-mega-eco-6kw-48v-ip65' => ['JSEM6', 'JSEHBDIP6048'], 'jse-12kw-48v' => ['JSE120', 'JSEHBD1248']] as $slug => [$old, $new]) {
    DB::run('UPDATE products SET serial_prefix = ? WHERE slug = ? AND serial_prefix = ?', [$new, $slug, $old]);
}
// Client (21 Dec): solar drive (JSESD) warranties need no company verification — register pending ones now.
foreach (DB::all("SELECT id, serial_no FROM warranty_registrations WHERE status = 'pending' AND source IN ('installer','dealer') AND serial_no LIKE 'JSESD%'") as $w) {
    if (Warranty::isSolarDrive($w['serial_no'])) {
        try {
            Warranty::verify((int)$w['id'], ['id' => null, 'name' => 'Auto · solar drive']);
        } catch (Throwable $e) {
            migrate_log('Solar drive auto-verify failed: ' . $e->getMessage());
        }
    }
}
// Client: WhatsApp support number is 9286800954 (was 9286800955).
DB::run("UPDATE settings SET value = '919286800954' WHERE `key` = 'company_whatsapp' AND value = '919286800955'");
// Client's warranty terms / company policy (16 Dec): drop the first placeholder texts if an admin save stored them.
DB::run("UPDATE settings SET value = '' WHERE (`key` = 'terms_text' AND (value LIKE 'Prices include GST unless stated%' OR value LIKE 'WARRANTY TERMS%')) OR (`key` = 'privacy_text' AND (value LIKE 'Jalon Solar Energy collects your name%' OR value LIKE 'COMPANY POLICY\n%' OR value LIKE 'COMPANY POLICY\r%'))");
DB::run("UPDATE settings SET value = REPLACE(value, 'Ambala jurisdiction', 'Amroha jurisdiction') WHERE `key` IN ('terms_text', 'privacy_text')");
// Password login (Dec 2026): give the client's test numbers a known password so testers can log in.
$testPw = (string)setting('test_password', 'Jalon@123');
foreach (array_filter(array_map('clean_mobile', explode(',', (string)setting('test_numbers', '')))) as $tn) {
    DB::run('UPDATE users SET password_hash = ? WHERE mobile = ? AND password_hash IS NULL', [password_hash($testPw, PASSWORD_DEFAULT), $tn]);
}
// JSEINV registrations were first saved as "Jalon Solar Inverter"; the client wants "Jalon Solar Hybrid Inverter".
$n = DB::pdo()->exec("UPDATE warranty_registrations SET item_name = 'Jalon Solar Hybrid Inverter' WHERE item_name = 'Jalon Solar Inverter' AND serial_no LIKE 'JSEINV%' AND serial_no NOT LIKE 'JSEINVP%'");
if ($n) {
    migrate_log("Renamed $n JSEINV registrations to Jalon Solar Hybrid Inverter");
}
$n = DB::pdo()->exec("UPDATE warranty_registrations SET item_name = 'Jalon Solar Hybrid Inverter IP65' WHERE item_name IN ('Jalon Solar Hybrid Inverter', 'Jalon Solar Inverter', 'Jalon Hybrid Solar Inverter IP65', 'Jalon Solar Inverter IP65') AND (REPLACE(serial_no, '-', '') LIKE 'JSEHBDIP%' OR REPLACE(serial_no, '-', '') LIKE 'JSEINVIP%' OR REPLACE(serial_no, '-', '') LIKE 'JSEHDDIP%')");
if ($n) {
    migrate_log("Renamed $n IP registrations to Jalon Solar Hybrid Inverter IP65");
}
// Solar drive capacity: keep only "10 HP" (drop the "(5.5G / 7.5P)" rating).
$n = DB::pdo()->exec("UPDATE warranty_registrations SET capacity = TRIM(SUBSTRING_INDEX(capacity, '(', 1)) WHERE serial_no LIKE 'JSESD%' AND capacity LIKE '%HP (%'");
if ($n) {
    migrate_log("Trimmed capacity on $n solar drive registrations");
}

// Website changes from the client's handwritten notes (21 Dec 2026). Runs once, so later CRM edits are kept.
if (!Settings::get('web_notes_2026_12_21')) {
    // remove 1.5 KW 12V and the 3 KW 24V IP65 from the website
    DB::run("UPDATE products SET is_active = 0 WHERE slug IN ('jse-1-5kw-12v', 'jse-mega-eco-3kw-24v-ip65')");
    // 4.0 KW 24V is sold as 4.2 KW 24V, with the IP21 photo of the 2.5 KW
    $p = DB::one("SELECT id, specs FROM products WHERE slug = 'jse-4-0kw-24v'");
    if ($p) {
        $sp = json_decode((string)$p['specs'], true) ?: [];
        if (isset($sp['Rated power'])) $sp['Rated power'] = '4.2 KW';
        DB::run("UPDATE products SET name_en = 'JSE 4.2 KW-24V', name_hi = 'JSE 4.2 KW-24V', model = 'JSE 4.2 KW-24V', capacity = '4.2 KW', image = 'products/inverter-tall-2.jpg', specs = ? WHERE id = ?", [json_encode($sp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $p['id']]);
    }
    // photos: 6.5 KW 48V = IP21 photo of the 5.5 KW, 6 KW 48V IP65 = the other IP65 photo, 12 KW 48V = an IP21 photo
    DB::run("UPDATE products SET image = 'products/inverter-55.jpg' WHERE slug = 'jse-6-5kw-48v'");
    DB::run("UPDATE products SET image = 'products/inverter-tall.jpg' WHERE slug = 'jse-mega-eco-6kw-48v-ip65'");
    DB::run("UPDATE products SET image = 'products/inverter-tall-2.jpg' WHERE slug = 'jse-12kw-48v'");
    // specifications
    $addSpecs = [
        'jse-5-5kw-24v' => ['PV panel support' => '9000 W', 'MPPT' => '27 A MPPT'],
        'jse-6-5kw-48v' => ['PV panel support' => '9000 W', 'MPPT' => '27 A MPPT'],
        'jse-12kw-48v' => ['PV panel support' => '15000 W', 'MPPT' => 'Dual MPPT'],
    ];
    foreach ($addSpecs as $slug => $extra) {
        $p = DB::one('SELECT id, specs FROM products WHERE slug = ?', [$slug]);
        if (!$p) continue;
        $sp = json_decode((string)$p['specs'], true) ?: [];
        unset($sp['PV input, efficiency, IP']);
        DB::run('UPDATE products SET specs = ? WHERE id = ?', [json_encode(array_merge($sp, $extra), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $p['id']]);
    }
    DB::run("UPDATE products SET name_en = 'DC PV fuse holder & fuse', name_hi = 'DC PV फ्यूज़ होल्डर और फ्यूज़' WHERE slug = 'dc-pv-fuse' AND name_en = 'DC PV fuse'");
    // downloads
    DB::run("UPDATE downloads SET title_en = 'Warranty policy & Terms and Conditions', title_hi = 'वारंटी पॉलिसी और नियम व शर्तें', subtitle = 'PDF' WHERE title_en = 'Warranty policy'");
    DB::run("UPDATE downloads SET title_en = 'Error / alarm code guide', title_hi = 'एरर / अलार्म कोड गाइड' WHERE title_en = 'Error code guide'");
    DB::run("UPDATE downloads SET title_en = 'User manual', title_hi = 'यूज़र मैनुअल' WHERE title_en = 'JSE 5.5 KW user manual'");
    Settings::set('web_notes_2026_12_21', date('c'));
    migrate_log('Applied website notes of 21 Dec 2026 (products, photos, specs, downloads)');
}

// Admin user
$email = config('admin_email');
$pass = config('admin_password');
$admin = DB::one("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
if (!$admin) {
    if (!$pass) {
        $pass = bin2hex(random_bytes(6));
        migrate_log("Generated admin password: $pass  (set ADMIN_PASSWORD to choose your own)");
    }
    DB::insert('users', ['role' => 'admin', 'name' => 'Admin — Head office', 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'lang' => 'en']);
    migrate_log("Admin created: $email");
} elseif ($pass && getenv('ADMIN_PASSWORD_RESET') === '1') {
    DB::run("UPDATE users SET password_hash = ?, email = ? WHERE id = ?", [password_hash($pass, PASSWORD_DEFAULT), $email, $admin['id']]);
    migrate_log('Admin password reset');
}

if (!Settings::get('wa_verify_token')) {
    Settings::set('wa_verify_token', bin2hex(random_bytes(8)));
}

$wantDemo = in_array('--demo', $argv ?? [], true) || getenv('SEED_DEMO') === '1' || !empty($GLOBALS['JALON_DEMO']);
if ($wantDemo && !Settings::get('demo_seeded')) {
    require __DIR__ . '/demo.php';
    seed_demo();
    Settings::set('demo_seeded', date('c'));
    migrate_log('Demo data loaded');
}
// Client's PDFs (23 Dec 2026): catalogue + installation guide go into the website Downloads box once.
// Copied to the volume so a later upload in CRM → Content → Downloads replaces them as usual.
if (!Settings::get('docs_2026_12_23')) {
    $docs = [
        ['jalon-hybrid-inverter-catalogue.pdf', "title_en LIKE 'Product catalogue%'", null],
        ['jalon-inverter-installation-guide.pdf', "title_en = 'User manual'", ['Installation guide (for warranty)', 'इंस्टॉलेशन गाइड (वारंटी के लिए)']],
    ];
    foreach ($docs as [$file, $where, $rename]) {
        $src = APP_ROOT . '/resources/docs/' . $file;
        $row = DB::one("SELECT * FROM downloads WHERE $where ORDER BY id LIMIT 1");
        if (!$row || !is_file($src) || !empty($row['file'])) continue;
        $dir = STORAGE . '/uploads/files/docs';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        if (!copy($src, $dir . '/' . $file)) continue;
        $set = ['file' => 'files/docs/' . $file, 'subtitle' => 'PDF'];
        if ($rename) { $set['title_en'] = $rename[0]; $set['title_hi'] = $rename[1]; }
        DB::update('downloads', $set, 'id = ?', [$row['id']]);
        migrate_log("Download '{$row['title_en']}' now has $file");
    }
    Settings::set('docs_2026_12_23', date('c'));
}

// New banner photos from the client (26 Dec 2026), in the order they were sent; the first one is tagged IP65.
// Replaces the banner list once; after this the list is edited in CRM → Website content.
if (!Settings::get('hero_2026_12_26')) {
    Settings::set('hero_slides', '');
    Settings::set('hero_2026_12_26', date('c'));
    migrate_log('Banner photos reset to the 26 Dec set');
}

// Two banner photos that were missing (26 Dec 2026, later): reset once so the full 12-photo order shows.
if (!Settings::get('hero_2026_12_26b')) {
    Settings::set('hero_slides', '');
    Settings::set('hero_2026_12_26b', date('c'));
    migrate_log('Banner photos reset to the 12-photo set');
}

// Client's website list of 28 Dec 2026: new inverter models, solar drives by HP and accessories as products
// (price on request, photos to be added in CRM → Website products), and the new banner texts.
if (!Settings::get('web_2026_12_28')) {
    $cat = fn(string $slug) => (int)DB::val('SELECT id FROM categories WHERE slug = ?', [$slug]);
    $exists = fn(string $slug) => (bool)DB::val('SELECT 1 FROM products WHERE slug = ?', [$slug]);
    $copy = function (string $from, array $over) use ($exists) {
        if ($exists($over['slug'])) return;
        $src = DB::one('SELECT * FROM products WHERE slug = ?', [$from]);
        if (!$src) return;
        unset($src['id'], $src['created_at']);
        DB::insert('products', array_merge($src, ['price' => null, 'mrp' => null, 'dealer_price' => null, 'price_on_request' => 1, 'specs' => null, 'gallery' => null, 'is_bestseller' => 0, 'badge' => null], $over));
    };
    $copy('jse-4-0kw-24v', ['slug' => 'jse-3-3kw-24v', 'name_en' => 'JSE 3.3 KW-24V', 'name_hi' => 'JSE 3.3 KW-24V', 'model' => 'JSE 3.3 KW-24V', 'capacity' => '3.3 KW', 'serial_prefix' => 'JSEHBD3324', 'sort' => 2]);
    $copy('jse-12kw-48v', ['slug' => 'jse-12kw-48v-p', 'name_en' => 'JSE 12 KW-48V/P', 'name_hi' => 'JSE 12 KW-48V/P', 'model' => 'JSE 12 KW-48V/P', 'serial_prefix' => 'JSEHBDP1248']);
    $vfd = $cat('vfd');
    foreach ([10, 15, 25, 40, 50, 100] as $i => $hp) {
        $slug = "solar-drive-{$hp}hp";
        if ($vfd && !$exists($slug)) DB::insert('products', [
            'category_id' => $vfd, 'slug' => $slug, 'name_en' => "Jalon Solar Drive $hp HP", 'name_hi' => "जालोन सोलर ड्राइव $hp HP",
            'sub_group' => $hp <= 15 ? '7_15hp' : ($hp <= 25 ? '20_25hp' : '30hp_plus'), 'item_type' => 'Solar Drive', 'model' => "JSESD$hp",
            'capacity' => "$hp HP", 'volt' => '415V', 'serial_prefix' => "JSESD$hp", 'warranty_months' => 12, 'price_on_request' => 1,
            'image' => $i % 2 ? 'hero/s04b-solar-drive-2.png' : 'hero/s04-solar-drive.png', 'sort' => 100 + $hp, 'gst_rate' => 18,
        ]);
    }
    $acc = $cat('accessories');
    foreach ([
        ['cable-tray-din-rail', 'Cable tray & DIN rail', 'केबल ट्रे और DIN रेल', 'mounting'],
        ['copper-lugs-fasteners', 'Copper lugs & fasteners', 'कॉपर लग्स और फास्टनर', 'wiring'],
        ['hdpe-pvc-spring-pipe', 'HDPE PVC pipe & spring pipe', 'HDPE PVC पाइप और स्प्रिंग पाइप', 'wiring'],
        ['cable-ties', 'Cable ties', 'केबल टाई', 'wiring'],
        ['vfd-box', 'VFD box', 'VFD बॉक्स', 'distribution'],
    ] as $k => [$slug, $en, $hi, $sub]) {
        if ($acc && !$exists($slug)) DB::insert('products', ['category_id' => $acc, 'slug' => $slug, 'name_en' => $en, 'name_hi' => $hi, 'sub_group' => $sub, 'price_on_request' => 1, 'sort' => 200 + $k, 'gst_rate' => 18]);
    }
    // the new banner heading, line and warranty badge replace any older text saved in CRM → Website content
    foreach (['en', 'hi'] as $l) {
        $ov = json_decode((string)Settings::get('txt_' . $l, ''), true) ?: [];
        unset($ov['s1_t'], $ov['s1_d'], $ov['tr4']);
        Settings::set('txt_' . $l, $ov ? json_encode($ov, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '');
    }
    Settings::set('web_2026_12_28', date('c'));
    migrate_log('Applied website list of 28 Dec 2026 (models, drives, accessories, banner text)');
}

// 28 Dec 2026: the client's own banner photos are real photos of these products, so add them to each
// product's gallery once (the product page slides through its photos by itself).
if (!Settings::get('gallery_2026_12_28')) {
    $add = [
        'jse-mega-eco-6kw-48v-ip65' => ['hero/s01-inverter-ip65.png'],
        'acdb-dcdb' => ['hero/s05-acdb-dcdb.png', 'hero/s06b-acdb-meter.png'],
        'dc-wire' => ['hero/s06-solar-wire.png'],
        'voltage-protector' => ['hero/s07-voltage-protector.png'],
        'mc4-connector' => ['hero/s08-mc4.png'],
        'spd-ac-dc' => ['hero/s09-spd.png'],
        'dc-mcb' => ['hero/s10-dc-mcb.png'],
    ];
    foreach (['solar-drive-10hp', 'solar-drive-15hp', 'solar-drive-25hp', 'solar-drive-40hp', 'solar-drive-50hp', 'solar-drive-100hp'] as $d) {
        $add[$d] = ['hero/s04-solar-drive.png', 'hero/s04b-solar-drive-2.png'];
    }
    foreach ($add as $slug => $imgs) {
        $p = DB::one('SELECT id, image, gallery FROM products WHERE slug = ?', [$slug]);
        if (!$p) continue;
        $gal = json_decode((string)$p['gallery'], true) ?: [];
        foreach ($imgs as $img) if ($img !== $p['image'] && !in_array($img, $gal, true)) $gal[] = $img;
        DB::update('products', ['gallery' => json_encode(array_slice($gal, 0, 8), JSON_UNESCAPED_SLASHES)], 'id = ?', [$p['id']]);
    }
    Settings::set('gallery_2026_12_28', date('c'));
    migrate_log('Added client banner photos to product galleries');
}

// 29 Dec 2026: IP65 gallery order from the client: the front photo first, the photo of the ports
// underneath third, and the existing photos keep their places after the first one. Nothing is removed.
if (!Settings::get('ip65_2026_12_29')) {
    $p = DB::one('SELECT id, image, gallery FROM products WHERE slug = ?', ['jse-mega-eco-6kw-48v-ip65']);
    if ($p) {
        $front = 'hero/s01-inverter-ip65.png';
        $ports = 'products/ip65-ports.jpg';
        $rest = [];
        foreach (array_merge([(string)$p['image']], json_decode((string)$p['gallery'], true) ?: []) as $img) {
            if ($img !== '' && $img !== $front && $img !== $ports && !in_array($img, $rest, true)) $rest[] = $img;
        }
        array_splice($rest, 1, 0, [$ports]);   // photo 2 = first existing photo, photo 3 = ports
        DB::update('products', ['image' => $front, 'gallery' => json_encode(array_slice($rest, 0, 8), JSON_UNESCAPED_SLASHES)], 'id = ?', [$p['id']]);
    }
    Settings::set('ip65_2026_12_29', date('c'));
    migrate_log('IP65 gallery: front photo first, ports photo third');
}

// 29 Dec 2026: the client's own inverter photos, each sent with its place in the gallery
// ("first photo", "second photo" ...). Photos they sent go to those places; the photos already on the
// product fill any place they skipped and stay after them, so nothing is lost (max 8 per product).
if (!Settings::get('inv_photos_2026_12_29')) {
    $sets = [
        'jse-mega-eco-6kw-48v-ip65' => [1 => 'hero/s01-inverter-ip65.png', 3 => 'products/ip65-ports.jpg', 4 => 'products/g/jse-mega-eco-6kw-48v-ip65-4.jpg', 5 => 'products/g/jse-mega-eco-6kw-48v-ip65-5.jpg'],
        'jse-2-5kw-12v' => [1 => 'products/g/jse-2-5kw-12v-1.jpg', 2 => 'products/g/jse-2-5kw-12v-2.jpg', 3 => 'products/g/jse-2-5kw-12v-3.jpg', 4 => 'products/g/jse-2-5kw-12v-4.jpg'],
        'jse-3-3kw-24v' => [1 => 'products/g/jse-3-3kw-24v-1.jpg', 2 => 'products/g/jse-3-3kw-24v-2.jpg', 3 => 'products/g/jse-3-3kw-24v-3.jpg', 4 => 'products/g/jse-3-3kw-24v-4.jpg'],
        'jse-4-0kw-24v' => [1 => 'products/g/jse-4-0kw-24v-1.jpg', 2 => 'products/g/jse-4-0kw-24v-2.jpg', 3 => 'products/g/jse-4-0kw-24v-3.jpg', 4 => 'products/g/jse-4-0kw-24v-4.jpg'],
        'jse-5-5kw-24v' => [1 => 'products/g/jse-5-5kw-24v-1.jpg', 2 => 'products/g/jse-5-5kw-24v-2.jpg', 3 => 'products/g/jse-5-5kw-24v-3.jpg', 4 => 'products/g/jse-5-5kw-24v-4.jpg'],
        'jse-6-5kw-48v' => [1 => 'products/g/jse-6-5kw-48v-1.jpg', 3 => 'products/g/jse-6-5kw-48v-3.jpg', 4 => 'products/g/jse-6-5kw-48v-4.jpg'],
        'jse-6-5kw-48v-p' => [1 => 'products/g/jse-6-5kw-48v-p-1.jpg', 2 => 'products/g/jse-6-5kw-48v-p-2.jpg', 3 => 'products/g/jse-6-5kw-48v-p-3.jpg', 4 => 'products/g/jse-6-5kw-48v-p-4.jpg'],
        'jse-12kw-48v' => [1 => 'products/g/jse-12kw-48v-1.jpg', 2 => 'products/g/jse-12kw-48v-2.jpg', 3 => 'products/g/jse-12kw-48v-3.jpg', 4 => 'products/g/jse-12kw-48v-4.jpg'],
        'jse-12kw-48v-p' => [1 => 'products/g/jse-12kw-48v-p-1.jpg', 2 => 'products/g/jse-12kw-48v-p-2.jpg', 3 => 'products/g/jse-12kw-48v-p-3.jpg', 4 => 'products/g/jse-12kw-48v-p-4.jpg'],
    ];
    foreach ($sets as $slug => $pos) {
        $p = DB::one('SELECT id, image, gallery FROM products WHERE slug = ?', [$slug]);
        if (!$p) continue;
        $old = [];
        foreach (array_merge([(string)$p['image']], json_decode((string)$p['gallery'], true) ?: []) as $img) {
            if ($img !== '' && !in_array($img, $pos, true) && !in_array($img, $old, true)) $old[] = $img;
        }
        $all = [];
        for ($i = 1, $max = max(array_keys($pos)); $i <= $max; $i++) {
            if (isset($pos[$i])) $all[] = $pos[$i];
            elseif ($old) $all[] = array_shift($old);
        }
        $all = array_slice(array_merge($all, $old), 0, 9);
        DB::update('products', ['image' => array_shift($all), 'gallery' => json_encode($all, JSON_UNESCAPED_SLASHES)], 'id = ?', [$p['id']]);
    }
    Settings::set('inv_photos_2026_12_29', date('c'));
    migrate_log('Client inverter photos placed in product galleries');
}

// 31 Dec 2026 (client): inverter names written "(IP 21)" / "(IP 65)" with a space and brackets;
// the old blurry stock photos removed from every inverter gallery; the 6.5 KW 48V gets the ports photo
// of the 4.2 KW as its photo 2.
if (!Settings::get('web_2026_12_31')) {
    $ip = fn($s) => preg_replace('/\(?\bIP ?(21|65)\b\)?/i', '(IP $1)', (string)$s);
    foreach (DB::all("SELECT id, name_en, name_hi FROM products WHERE name_en REGEXP 'IP ?(21|65)' OR name_hi REGEXP 'IP ?(21|65)'") as $p) {
        DB::update('products', ['name_en' => $ip($p['name_en']), 'name_hi' => $ip($p['name_hi'])], 'id = ?', [$p['id']]);
    }
    foreach (['txt_en', 'txt_hi'] as $k) {
        $ov = json_decode((string)Settings::get($k), true);
        if (!is_array($ov)) continue;
        foreach ($ov as $key => $v) if (preg_match('/^(tl_i\d|ct_ip)/', $key)) $ov[$key] = $ip($v);
        Settings::set($k, json_encode($ov, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    $inv = ['jse-mega-eco-6kw-48v-ip65', 'jse-2-5kw-12v', 'jse-3-3kw-24v', 'jse-4-0kw-24v', 'jse-5-5kw-24v', 'jse-6-5kw-48v', 'jse-6-5kw-48v-p', 'jse-12kw-48v', 'jse-12kw-48v-p'];
    foreach ($inv as $slug) {
        $p = DB::one('SELECT id, image, gallery FROM products WHERE slug = ?', [$slug]);
        if (!$p) continue;
        $all = array_values(array_filter(array_merge([(string)$p['image']], json_decode((string)$p['gallery'], true) ?: []),
            fn($img) => $img !== '' && !preg_match('#^products/inverter-[^/]*\.jpg$#', $img)));
        if ($slug === 'jse-6-5kw-48v' && !in_array('products/g/jse-4-0kw-24v-2.jpg', $all, true)) array_splice($all, 1, 0, ['products/g/jse-4-0kw-24v-2.jpg']);
        if (!$all) continue;
        DB::update('products', ['image' => array_shift($all), 'gallery' => json_encode(array_slice($all, 0, 8), JSON_UNESCAPED_SLASHES)], 'id = ?', [$p['id']]);
    }
    Settings::set('web_2026_12_31', date('c'));
    migrate_log('31 Dec: (IP 21)/(IP 65) names, stock photos out of inverter galleries');
}

migrate_log('Done.');
