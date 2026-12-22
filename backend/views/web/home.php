<?php
$all = array_slice($latest, 0, 8);
$newest = $latest;
usort($newest, fn($a, $b) => $b['id'] <=> $a['id']);
$newest = array_slice($newest, 0, 8);
$invPrices = array_filter(array_map(fn($p) => $p['category_slug'] === 'inverters' ? $p['price'] : null, $latest), fn($v) => $v !== null && $v > 0);
$from = $invPrices ? money(min($invPrices)) : '';
// Product photos that change on the right of the banner (cut-out PNGs), like the reference site.
$heroProducts = [
    ['hero/inverter-ip21.png', t('ct_ip21_24'), '/inverters?ip=21'],
    ['hero/solar-drive.png', t('ct_vfd'), '/vfd'],
    ['hero/acdb-dcdb.png', t('ct_acdb'), '/accessories?sub=distribution'],
    ['hero/inverter-ip21-b.png', t('ct_ip21_48'), '/inverters?volt[]=48V&ip=21'],
    ['hero/dc-mcb.png', t('ct_mcb'), '/shop?q=MCB'],
    ['hero/solar-drive-b.png', t('ct_vfd'), '/vfd'],
];
?>
<section class="hero-banner">
  <div class="container">
    <div class="s-txt">
      <h1 class="s-h"><?= e($from ? str_replace(':price', $from, t('s1_t')) : t('ct_inv')) ?></h1>
      <span class="s-line"></span>
      <p><?= e(t('s1_d')) ?></p>
      <div class="s-cta"><a class="btn btn-y" href="/inverters"><?= t('shop_now') ?> <?= ic('arrow', 18) ?></a><a class="btn btn-ghost" href="/solar-calculator"><?= ic('calc', 18) ?> <?= t('which_inverter') ?></a></div>
    </div>
    <div class="hp-stage">
      <div class="hp-items" id="heroProducts">
        <?php foreach ($heroProducts as $i => [$img, $label, $href]): ?>
        <a class="hp-item<?= $i === 0 ? ' on' : '' ?>" href="<?= e($href) ?>" title="<?= e($label) ?>"><img src="<?= asset('img/' . $img) ?>" alt="<?= e($label) ?>" <?= $i > 1 ? 'loading="lazy"' : '' ?>></a>
        <?php endforeach ?>
      </div>
      <div class="podium" aria-hidden="true"><span></span></div>
    </div>
  </div>
</section>

<div class="badges"><div class="badges-track">
  <?php for ($r = 0; $r < 2; $r++): ?>
  <div class="bdg bd-msme"><b>MSME</b><span><?= t('bd_msme') ?><small><?= t('bd_msme_d') ?></small></span></div>
  <div class="bdg bd-amz"><span class="top">#1 <?= t('bd_amz') ?></span><b>amazon</b><small><?= t('bd_amz_d') ?></small></div>
  <div class="bdg bd-cod"><?= ic('cash', 30) ?><span><b><?= t('tr2') ?></b><small><?= t('tr2d') ?></small></span></div>
  <div class="bdg bd-im"><b>indiamart</b><span><?= t('bd_im') ?><small><?= t('bd_im_d') ?></small></span></div>
  <div class="bdg bd-fk"><span class="top"><?= t('bd_fk') ?></span><b>Flipkart</b><small><?= t('bd_fk_d') ?></small></div>
  <div class="bdg bd-ship"><?= ic('truck', 30) ?><span><b><?= t('tr3') ?></b><small><?= t('tr3d') ?></small></span></div>
  <div class="bdg bd-plain"><?= ic('shield', 30) ?><span><b><?= t('tr4') ?></b><small><?= t('tr4d') ?></small></span></div>
  <div class="bdg bd-plain"><?= ic('headset', 30) ?><span><b><?= t('tech_support_top') ?></b><small><?= e(setting('tech_support')) ?> · <?= t('toll_free') ?> <?= e(setting('toll_free')) ?></small></span></div>
  <?php endfor ?>
</div></div>

<section><div class="container">
  <div class="sec-head"><h2 class="h2"><?= t('shop_by_categories') ?></h2><a class="link-all" href="/shop"><?= t('view_all') ?> <?= ic('right', 16) ?></a></div>
  <div class="catgrid">
    <?php foreach (site_categories() as [$k, $href, $img, $sub]): $ext = str_starts_with($href, 'http'); ?>
    <a class="ctile" href="<?= e($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>>
      <span class="ct-im<?= $img ? '' : ' noim' ?>"><?= $img ? '<img src="' . asset('img/' . $img) . '" alt="" loading="lazy">' : ic($k === 'ct_din' ? 'rail' : 'tray', 64) ?></span>
      <span class="ct-pill"><?= $ext ? t('enquire') : t('view_more') ?> <?= ic('arrow', 15) ?></span>
      <b><?= t($k) ?></b><?php if ($sub): ?><small><?= t($sub) ?></small><?php endif ?>
    </a>
    <?php endforeach ?>
  </div>
</div></section>

<section class="soft-bg"><div class="container">
  <div class="sec-head"><h2 class="h2"><?= t('all_products') ?></h2><a class="link-all" href="/shop"><?= t('view_all') ?> <?= ic('right', 16) ?></a></div>
  <div class="pgrid"><?php foreach ($all as $p): partial('web/_pcard', ['p' => $p]); endforeach ?></div>
</div></section>

<section class="banners"><div class="container">
  <a class="banner" href="/shop?q=IP65" style="--bg:url('<?= asset('img/hero-house.jpg') ?>')"><img class="b-prod" src="<?= asset('img/products/inverter-wide.jpg') ?>" alt="" loading="lazy"><div><span class="btn btn-g btn-sm"><?= t('shop_now') ?></span><p><?= t('b1') ?></p></div></a>
  <div class="banner-2">
    <a class="banner" href="/vfd" style="--bg:url('<?= asset('img/vfd-range.jpg') ?>')"><div><span class="btn btn-g btn-sm"><?= t('shop_now') ?></span><p><?= t('b2') ?></p></div></a>
    <a class="banner" href="/accessories" style="--bg:url('<?= asset('img/solar-roof.jpg') ?>')"><img class="b-prod" src="<?= asset('img/products/earthing-kit.jpg') ?>" alt="" loading="lazy"><div><span class="btn btn-g btn-sm"><?= t('shop_now') ?></span><p><?= t('b3') ?></p></div></a>
  </div>
</div></section>

<section><div class="container">
  <div class="sec-head"><h2 class="h2"><?= t('latest_products') ?></h2><a class="link-all" href="/shop"><?= t('view_all') ?> <?= ic('right', 16) ?></a></div>
  <div class="pgrid"><?php foreach ($newest as $p): partial('web/_pcard', ['p' => $p]); endforeach ?></div>
</div></section>

<section style="padding-top:0"><div class="container promo2">
  <a class="promo" href="/solar-calculator" style="--bg:url('<?= asset('img/hero-house.jpg') ?>')">
    <small><?= t('p1_k') ?></small><h3><?= t('p1_t') ?></h3><span class="ln"></span><p><?= t('p1_d') ?></p><span class="btn btn-y"><?= t('calc_now') ?></span>
  </a>
  <a class="promo" href="/dealers" style="--bg:url('<?= asset('img/store.jpg') ?>')">
    <small><?= t('p2_k') ?></small><h3><?= t('p2_t') ?></h3><span class="ln"></span><p><?= t('p2_d') ?></p><span class="btn btn-y"><?= t('become_dealer') ?></span>
  </a>
</div></section>

<section class="ewarranty"><div class="container ew-grid">
  <div>
    <span class="s-tag"><?= t('ew_k') ?></span>
    <h2 class="h2"><?= t('ew_t') ?></h2>
    <p><?= t('ew_d') ?></p>
    <form method="get" action="/warranty-check" class="ew-form"><input name="sn" placeholder="<?= t('serial_number') ?> — JSEHBD5524…" required><button class="btn btn-y"><?= ic('shield', 18) ?> <?= t('ew_btn') ?></button></form>
  </div>
  <ol class="ew-steps">
    <li><span><?= ic('app', 22) ?></span><b><?= t('ew_s1') ?></b></li>
    <li><span><?= ic('video', 22) ?></span><b><?= t('ew_s2') ?></b></li>
    <li><span><?= ic('wa', 22) ?></span><b><?= t('ew_s3') ?></b></li>
  </ol>
</div></section>

<section><div class="container">
  <div class="sec-head"><h2 class="h2"><?= t('guides') ?></h2><a class="link-all" href="/support"><?= t('view_all') ?> <?= ic('right', 16) ?></a></div>
  <div class="guides">
    <a class="guide" href="/solar-calculator"><span class="g-im" style="--bg:url('<?= asset('img/hero-house.jpg') ?>')"></span><div><small><?= ic('calc', 14) ?> <?= t('nav_calc') ?></small><h3><?= t('g1') ?></h3><p><?= t('g1d') ?></p><span class="more"><?= t('read_more') ?> <?= ic('arrow', 15) ?></span></div></a>
    <a class="guide" href="/solar-calculator/savings"><span class="g-im" style="--bg:url('<?= asset('img/solar-roof.jpg') ?>')"></span><div><small><?= ic('sun', 14) ?> <?= t('savings_calc') ?></small><h3><?= t('g2') ?></h3><p><?= t('g2d') ?></p><span class="more"><?= t('read_more') ?> <?= ic('arrow', 15) ?></span></div></a>
    <a class="guide" href="/support"><span class="g-im" style="--bg:url('<?= asset('img/store.jpg') ?>')"></span><div><small><?= ic('headset', 14) ?> <?= t('nav_support') ?></small><h3><?= t('g3') ?></h3><p><?= t('g3d') ?></p><span class="more"><?= t('read_more') ?> <?= ic('arrow', 15) ?></span></div></a>
  </div>
</div></section>
