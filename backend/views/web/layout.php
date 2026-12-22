<?php
$lang = I18n::lang();
$u = Auth::user();
$cur = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$on = fn($p) => ($p === '/' ? $cur === '/' : str_starts_with($cur, $p)) ? 'on' : '';
$f = flash();
$cartN = cart_count();
$wa = setting('company_whatsapp', '919286800954');
$email = setting('company_email');
$tf = setting('toll_free');
$addr = setting('company_address');
$acct = $u ? ($u['role'] === 'dealer' ? '/dealer' : '/account/orders') : '/login';
?><!doctype html>
<html lang="<?= $lang ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(($title ?? '') !== t('meta_title') ? ($title . ' · Jalon Solar Energy') : t('meta_title')) ?></title>
<meta name="description" content="<?= e($metaDesc ?? t('meta_desc')) ?>">
<meta name="theme-color" content="#0f2f1c">
<meta property="og:title" content="<?= e($title ?? t('meta_title')) ?>"><meta property="og:image" content="<?= e(url('/assets/img/hero-house.jpg')) ?>">
<link rel="icon" href="<?= asset('img/logo.jpg') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;600;700&display=swap">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head><body>
<div class="topbar"><div class="container">
  <div class="tb-l">
    <a href="mailto:<?= e($email) ?>"><?= ic('mail', 15) ?><span><?= e($email) ?></span></a>
    <a href="tel:<?= e(preg_replace('/\D/', '', $tf)) ?>"><?= ic('phone', 15) ?><span><?= t('toll_free') ?> <?= e($tf) ?></span></a>
    <a class="tb-ts" href="tel:+91<?= e(preg_replace('/\D/', '', (string)setting('tech_support'))) ?>"><?= ic('headset', 15) ?><span><?= t('tech_support_top') ?> <?= e(setting('tech_support')) ?></span></a>
  </div>
  <div class="tb-r">
    <span class="lang"><a class="<?= $lang === 'en' ? 'on' : '' ?>" href="/lang/en">EN</a><a class="<?= $lang === 'hi' ? 'on' : '' ?>" href="/lang/hi">हिंदी</a></span>
    <a href="mailto:<?= e($email) ?>" title="<?= t('email') ?>"><?= ic('mail', 16) ?></a>
    <a href="https://maps.google.com/?q=<?= rawurlencode($addr) ?>" target="_blank" rel="noopener" title="<?= t('location') ?>"><?= ic('pin', 16) ?></a>
    <a href="<?= e(wa_link($wa, 'Hello Jalon Solar Energy')) ?>" target="_blank" rel="noopener" title="WhatsApp"><?= ic('wa', 16) ?></a>
  </div>
</div></div>

<header class="hdr" id="hdr"><div class="container">
  <button class="burger" type="button" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')"><?= ic('menu', 24) ?></button>
  <a class="logo logo-full" href="/"><img src="<?= asset('img/logo.jpg') ?>" alt="Jalon"><div><b>JALON SOLAR ENERGY</b><small>INDIA COMPANY</small></div></a>
  <div class="catmenu">
    <button type="button" class="cm-btn"><?= ic('grid', 18) ?><span><?= t('all_categories') ?></span><?= ic('down', 16) ?></button>
    <div class="cm-drop"><?php foreach (site_categories() as [$k, $href, $img]): $ext = str_starts_with($href, 'http'); ?><a href="<?= e($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>><?= $img ? '<img src="' . asset('img/' . $img) . '" alt="" loading="lazy">' : '<i class="noimg">' . ic($k === 'ct_din' ? 'rail' : 'tray', 22) . '</i>' ?><span><?= t($k) ?></span></a><?php endforeach ?></div>
  </div>
  <form class="search" method="get" action="/shop" role="search"><?= ic('search', 18) ?><input name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="<?= t('search_store') ?>" aria-label="<?= t('search') ?>"><button><?= t('search') ?></button></form>
  <div class="icons">
    <a href="<?= $u ? '/account/wishlist' : '/login?next=/account/wishlist' ?>" title="<?= t('wishlist') ?>"><?= ic('heart', 22) ?><small><?= t('wishlist') ?></small></a>
    <a href="<?= $acct ?>" title="<?= $u ? e($u['name'] ?: t('profile')) : t('login') ?>"><?= ic('user', 22) ?><small><?= $u ? t('account') : t('login') ?></small></a>
    <a href="/cart" title="<?= t('your_cart') ?>"><?= ic('cart', 22) ?><span class="badge" id="cartN" style="<?= $cartN ? '' : 'display:none' ?>"><?= $cartN ?></span><small><?= t('cart') ?></small></a>
  </div>
</div>
<nav class="mainnav" id="menu"><div class="container">
  <a class="<?= $on('/') ?>" href="/"><?= t('nav_home') ?></a>
  <a class="<?= $on('/inverters') ?>" href="/inverters"><?= t('nav_inverters') ?></a>
  <a class="<?= $on('/vfd') ?>" href="/vfd"><?= t('nav_drives') ?></a>
  <a class="<?= $on('/accessories') ?>" href="/accessories"><?= t('nav_accessories') ?></a>
  <a class="<?= $on('/protection') ?>" href="/protection"><?= t('protection') ?></a>
  <a class="<?= $on('/solar-calculator') ?>" href="/solar-calculator"><?= t('nav_calc') ?></a>
  <a class="<?= $on('/warranty-check') ?>" href="/warranty-check"><?= t('nav_warranty') ?></a>
  <a class="<?= $on('/dealers') . $on('/dealer') ?>" href="/dealers"><?= t('nav_dealers') ?></a>
  <a class="<?= $on('/support') ?>" href="/support"><?= t('nav_support') ?></a>
  <a class="<?= $on('/about') ?>" href="/about"><?= t('nav_about') ?></a>
  <a class="nav-cta" href="/solar-calculator#survey"><?= t('get_quote') ?></a>
</div></nav>
</header>
<div class="nav-shade" onclick="document.body.classList.remove('nav-open')"></div>
<?php if ($f): ?><div class="container"><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div></div><?php endif ?>
<main><?= $content ?></main>

<footer>
  <div class="container">
    <div class="f-trust">
      <div><?= ic('flag', 22) ?><span><b><?= t('tr6') ?></b><small><?= t('tr6d') ?></small></span></div>
      <div><?= ic('cash', 22) ?><span><b><?= t('tr2') ?></b><small><?= t('tr2d') ?></small></span></div>
      <div><?= ic('truck', 22) ?><span><b><?= t('tr3') ?></b><small><?= t('tr3d') ?></small></span></div>
      <div><?= ic('shield', 22) ?><span><b><?= t('tr4') ?></b><small><?= t('tr4d') ?></small></span></div>
    </div>
    <div class="fgrid">
      <div class="f-brand">
        <a class="logo" href="/"><img src="<?= asset('img/logo.jpg') ?>" alt=""><div><b>JALON SOLAR ENERGY</b><small>INDIA COMPANY</small></div></a>
        <p><?= t('footer_about') ?></p>
        <div class="pay"><b><?= ic('shield', 16) ?> <?= t('secure_pay') ?></b><div><span>UPI</span><span>GPay</span><span>PhonePe</span><span>Paytm</span><span>Visa</span><span>Mastercard</span><span>RuPay</span><span>Net banking</span><span>EMI</span><span>COD</span></div></div>
      </div>
      <div><h4><?= t('shop') ?></h4><a href="/inverters"><?= t('nav_inverters') ?></a><a href="/vfd"><?= t('nav_drives') ?></a><a href="/accessories"><?= t('nav_accessories') ?></a><a href="/protection"><?= t('protection') ?></a><a href="/shop"><?= t('all_products') ?></a></div>
      <div><h4><?= t('help') ?></h4><a href="/warranty-check"><?= t('warranty_check') ?></a><a href="/support#warranty"><?= t('warranty_reg') ?></a><a href="/support#complaint"><?= t('raise_complaint') ?></a><a href="/support#downloads"><?= t('downloads') ?></a><a href="/app"><?= t('get_app') ?></a></div>
      <div><h4><?= t('for_business') ?></h4><a href="/dealers"><?= t('become_dealer') ?></a><a href="/dealers#stores"><?= t('find_store') ?></a><a href="/solar-calculator"><?= t('nav_calc') ?></a><a href="/about"><?= t('nav_about') ?></a><a href="/terms"><?= t('terms') ?></a><a href="/privacy"><?= t('privacy') ?></a></div>
      <div class="f-contact"><h4><?= t('contact') ?></h4>
        <p><?= ic('pin', 16) ?><span><?= e($addr) ?></span></p>
        <p><?= ic('phone', 16) ?><span><a href="tel:<?= e(preg_replace('/\D/', '', $tf)) ?>"><?= t('toll_free') ?> <?= e($tf) ?></a><?= t('sales') ?> 92868 00952 · <?= t('support') ?> <?= e(setting('tech_support')) ?></span></p>
        <p><?= ic('mail', 16) ?><span><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></span></p>
        <p><?= ic('headset', 16) ?><span><b><?= t('support_hours') ?>:</b> <?= t('sh') ?></span></p>
      </div>
      <div class="f-map"><h4><?= t('location') ?></h4><iframe title="Map" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://maps.google.com/maps?q=<?= rawurlencode($addr) ?>&z=14&output=embed"></iframe></div>
    </div>
    <div class="bottom">
      <span>© <?= date('Y') ?> Jalon Solar Energy India Co. · <a href="/privacy"><?= t('privacy') ?></a> · <a href="/terms"><?= t('terms') ?></a></span>
      <span class="dev-by">Developed by <b>Custom E Solution</b></span>
      <span class="soc"><a href="mailto:<?= e($email) ?>" title="<?= t('email') ?>"><?= ic('mail', 18) ?></a><a href="https://maps.google.com/?q=<?= rawurlencode($addr) ?>" target="_blank" rel="noopener" title="<?= t('location') ?>"><?= ic('pin', 18) ?></a><a href="<?= e(wa_link($wa, 'Hello Jalon Solar Energy')) ?>" target="_blank" rel="noopener" title="WhatsApp"><?= ic('wa', 18) ?></a><a href="tel:<?= e(preg_replace('/\D/', '', $tf)) ?>" title="<?= t('phone') ?>"><?= ic('phone', 18) ?></a></span>
    </div>
  </div>
</footer>
<div class="wa-wrap" id="waWrap">
  <a class="wa-bubble" href="<?= e(wa_link($wa, 'Hello Jalon Solar Energy')) ?>" target="_blank" rel="noopener"><?= t('chat_with') ?></a>
  <button class="wa-x" type="button" aria-label="Close" onclick="this.parentNode.classList.add('min')"><?= ic('x', 12) ?></button>
  <a class="wa-float" href="<?= e(wa_link($wa, 'Hello Jalon Solar Energy')) ?>" target="_blank" rel="noopener" title="WhatsApp"><svg width="30" height="30" viewBox="0 0 32 32" fill="#fff" aria-hidden="true"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.6c-2 0-4-.6-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.6 10.6 0 1 1 16 26.6zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2l-1 1.2c-.2.2-.4.2-.7.1a8.7 8.7 0 0 1-4.3-3.8c-.3-.5.3-.5 1-1.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.8.9 3.8.8a3.3 3.3 0 0 0 2.2-1.5 2.7 2.7 0 0 0 .2-1.5c-.1-.2-.3-.3-.6-.4z"/></svg></a>
</div>
<div class="toast" id="toast"></div>
<script src="<?= asset('js/site.js') ?>"></script>
</body></html>
