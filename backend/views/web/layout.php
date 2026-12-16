<?php
$lang = I18n::lang();
$u = Auth::user();
$cur = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$on = fn($p) => ($p === '/' ? $cur === '/' : str_starts_with($cur, $p)) ? 'on' : '';
$f = flash();
$cartN = cart_count();
$wa = setting('company_whatsapp', '919286800954');
?><!doctype html>
<html lang="<?= $lang ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(($title ?? '') !== t('meta_title') ? ($title . ' · Jalon Solar Energy') : t('meta_title')) ?></title>
<meta name="description" content="<?= e($metaDesc ?? t('meta_desc')) ?>">
<meta property="og:title" content="<?= e($title ?? t('meta_title')) ?>"><meta property="og:image" content="<?= e(url('/assets/img/hero-house.jpg')) ?>">
<link rel="icon" href="<?= asset('img/logo.jpg') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;600;700&display=swap">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head><body>
<div class="topbar"><div class="container">
  <span>☎ <?= t('toll_free') ?> <a href="tel:18005704555"><?= e(setting('toll_free')) ?></a></span>
  <span>🌐 <?= t('language') ?>: <span class="lang"><a class="<?= $lang === 'en' ? 'on' : '' ?>" href="/lang/en">EN</a><a class="<?= $lang === 'hi' ? 'on' : '' ?>" href="/lang/hi">हिंदी</a></span> · <?= t('gst_invoice') ?> · <?= t('dealer_welcome') ?></span>
  <span class="ts">🔧 <?= t('tech_support') ?> <?= e(setting('tech_support')) ?></span>
</div></div>
<header class="nav"><div class="container">
  <a class="logo" href="/"><img src="<?= asset('img/logo.jpg') ?>" alt="Jalon"><div><b>JALON</b><small>SOLAR ENERGY</small></div></a>
  <nav class="menu" id="menu">
    <a class="<?= $on('/') ?>" href="/"><?= t('nav_home') ?></a><a class="<?= $on('/inverters') ?>" href="/inverters"><?= t('nav_inverters') ?></a><a class="<?= $on('/accessories') ?>" href="/accessories"><?= t('nav_accessories') ?></a>
    <a class="<?= $on('/vfd') ?>" href="/vfd"><?= t('nav_vfd') ?></a><a class="<?= $on('/solar-calculator') ?>" href="/solar-calculator"><?= t('nav_calc') ?></a><a class="<?= $on('/dealers') . $on('/dealer') ?>" href="/dealers"><?= t('nav_dealers') ?></a>
    <a class="<?= $on('/support') ?>" href="/support"><?= t('nav_support') ?></a><a class="<?= $on('/about') ?>" href="/about"><?= t('nav_about') ?></a>
  </nav>
  <div class="icons">
    <a href="/shop" title="<?= t('search') ?>">🔍</a>
    <a href="<?= $u ? '/account/wishlist' : '/login?next=/account/wishlist' ?>" title="<?= t('wishlist') ?>">♡</a>
    <a href="/cart" title="<?= t('your_cart') ?>">🛒<span class="badge" id="cartN" style="<?= $cartN ? '' : 'display:none' ?>"><?= $cartN ?></span></a>
    <a href="<?= $u ? ($u['role'] === 'dealer' ? '/dealer' : '/account/orders') : '/login' ?>" title="<?= $u ? e($u['name'] ?: t('profile')) : t('login') ?>">👤</a>
    <a class="btn btn-g btn-sm q" href="/solar-calculator#survey" style="font-size:13px;color:#fff"><?= t('get_quote') ?></a>
    <button class="burger" onclick="document.getElementById('menu').classList.toggle('open')">☰</button>
  </div>
</div></header>
<?php if ($f): ?><div class="container"><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div></div><?php endif ?>
<main><?= $content ?></main>
<footer><div class="container">
  <div class="fgrid">
    <div><a class="logo" href="/" style="color:#fff"><img src="<?= asset('img/logo.jpg') ?>" alt=""><div><b>JALON</b><small style="color:#7fd197">SOLAR ENERGY</small></div></a><p><?= t('footer_about') ?></p><div style="font-size:20px">💬 📷 ⓕ ▶</div></div>
    <div><h4><?= t('shop') ?></h4><a href="/inverters"><?= t('nav_inverters') ?></a><a href="/accessories"><?= t('nav_accessories') ?></a><a href="/protection"><?= t('protection') ?></a><a href="/vfd">Jalon VFD</a></div>
    <div><h4><?= t('help') ?></h4><a href="/support#warranty"><?= t('warranty_reg') ?></a><a href="/support#complaint"><?= t('raise_complaint') ?></a><a href="/support#downloads"><?= t('downloads') ?></a><a href="/warranty-check"><?= t('warranty_check') ?></a><a href="/dealers"><?= t('become_dealer') ?></a></div>
    <div><h4><?= t('contact') ?></h4><p style="margin:0 0 8px"><?= e(setting('company_address')) ?></p><a href="tel:18005704555"><?= t('toll_free') ?> <?= e(setting('toll_free')) ?></a><span><?= t('sales') ?> 92868 00952 · <?= t('support') ?> <?= e(setting('tech_support')) ?></span><a href="mailto:<?= e(setting('company_email')) ?>"><?= e(setting('company_email')) ?></a></div>
  </div>
  <div class="bottom"><span>© <?= date('Y') ?> Jalon Solar Energy · <a href="/privacy" style="display:inline"><?= t('privacy') ?></a> · <a href="/terms" style="display:inline"><?= t('terms') ?></a></span><span>UPI · Cards · EMI · COD</span></div>
</div></footer>
<a class="wa-float" href="<?= e(wa_link($wa, 'Hello Jalon Solar Energy')) ?>" target="_blank" rel="noopener" title="WhatsApp">💬</a>
<div class="toast" id="toast"></div>
<script src="<?= asset('js/site.js') ?>"></script>
</body></html>
