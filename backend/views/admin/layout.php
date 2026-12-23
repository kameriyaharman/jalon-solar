<?php
$u = Auth::user();
$pending = (int)DB::val("SELECT COUNT(*) FROM warranty_registrations WHERE status = 'pending'");
$newTickets = (int)DB::val("SELECT COUNT(*) FROM complaints WHERE status IN ('registered','remote_check')");
$newLeads = (int)DB::val("SELECT COUNT(*) FROM dealers WHERE status = 'pending'") + (int)DB::val('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
$isAdmin = ($u['role'] ?? '') === 'admin';
$cur = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$on = fn($p) => ($p === '/admin' ? $cur === '/admin' || $cur === '/admin/' : ($cur === $p || str_starts_with($cur, $p . '/'))) ? 'on' : '';
$f = flash();
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'CRM') ?> · Jalon Warranty CRM</title>
<link rel="icon" href="<?= asset('img/logo.jpg') ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Noto+Sans+Devanagari:wght@400;600&display=swap">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head><body>
<div class="shell">
<aside class="side">
  <div class="brand"><img src="<?= asset('img/logo.jpg') ?>" alt=""><div><b>JALON</b><small>WARRANTY CRM</small></div></div>
  <nav>
    <a class="<?= $on('/admin') ?>" href="/admin">📊 Dashboard</a>
    <a class="<?= $on('/admin/queue') . $on('/admin/verify') ?>" href="/admin/queue">🎥 Verification queue <?php if ($pending): ?><span class="cnt"><?= $pending ?></span><?php endif ?></a>
    <a class="<?= $on('/admin/register') ?>" href="/admin/register">🛡 Warranty register</a>
    <a class="<?= $on('/admin/whatsapp') ?>" href="/admin/whatsapp">💬 WhatsApp log</a>
    <?php if ($isAdmin): ?>
    <a class="<?= $on('/admin/dealers') ?>" href="/admin/dealers">🏪 Dealers &amp; installers</a>
    <a class="<?= $on('/admin/website-products') ?>" href="/admin/website-products">🛍 Website products</a>
    <a class="<?= $on('/admin/products') ?>" href="/admin/products">📦 Model codes &amp; serials</a>
    <a class="<?= $on('/admin/reports') ?>" href="/admin/reports">📈 Reports</a>
    <div class="grp">Store &amp; service</div>
    <a class="<?= $on('/admin/orders') ?>" href="/admin/orders">🛒 Orders</a>
    <a class="<?= $on('/admin/complaints') ?>" href="/admin/complaints">🛠 Service tickets <?php if ($newTickets): ?><span class="cnt"><?= $newTickets ?></span><?php endif ?></a>
    <a class="<?= $on('/admin/surveys') ?>" href="/admin/surveys">🧮 Surveys &amp; quotations</a>
    <a class="<?= $on('/admin/leads') ?>" href="/admin/leads">📨 Enquiries &amp; dealer leads <?php if ($newLeads): ?><span class="cnt"><?= $newLeads ?></span><?php endif ?></a>
    <a class="<?= $on('/admin/customers') ?>" href="/admin/customers">👥 Customers</a>
    <a class="<?= $on('/admin/website') ?>" href="/admin/website">🖼 Website content</a>
    <a class="<?= $on('/admin/content') ?>" href="/admin/content">🗂 Stores, downloads, schemes</a>
    <div class="grp">System</div>
    <a class="<?= $on('/admin/settings') ?>" href="/admin/settings">⚙ Settings &amp; users</a>
    <?php endif ?>
  </nav>
  <div class="me">👤 <?= e($u['name'] ?? '') ?> · <?= e(ucfirst($u['role'] ?? '')) ?><br><a href="/" target="_blank">Website ↗</a> · <a href="/admin/logout">Logout</a></div>
</aside>
<main class="main">
  <div class="top">
    <h1><?= e($title ?? '') ?></h1><div class="sp"></div>
    <form class="search" action="/admin/search"><span>🔍</span><input name="q" placeholder="Serial no., mobile, customer…" value="<?= e($_GET['q'] ?? '') ?>"></form>
    <?= $topRight ?? '' ?>
  </div>
  <div class="wrap">
    <?php if ($f): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif ?>
    <?= $content ?>
  </div>
</main>
</div>
<script src="<?= asset('js/admin.js') ?>"></script>
</body></html>
