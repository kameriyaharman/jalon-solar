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
migrate_log('Done.');
