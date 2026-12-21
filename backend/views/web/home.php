<?php
$all = array_slice($latest, 0, 8);
$newest = $latest;
usort($newest, fn($a, $b) => $b['id'] <=> $a['id']);
$newest = array_slice($newest, 0, 8);
$slides = [
    ['s1_tag', 's1_t', 's1_d', '/inverters', 'img/hero-house.jpg', 'img/products/inverter-55.jpg'],
    ['s2_tag', 's2_t', 's2_d', '/vfd', 'img/solar-roof.jpg', 'img/products/vfd.jpg'],
    ['s3_tag', 's3_t', 's3_d', '/accessories', 'img/solar-roof.jpg', 'img/products/acdb-dcdb.jpg'],
];
?>
<section class="hero-slider" id="heroSlider" aria-roledescription="carousel">
  <?php foreach ($slides as $i => [$tag, $tt, $dd, $href, $bg, $prod]): ?>
  <div class="slide <?= $i === 0 ? 'on' : '' ?>" style="--bg:url('<?= asset($bg) ?>')">
    <div class="container">
      <div class="s-txt">
        <span class="s-tag"><?= t($tag) ?></span>
        <h1><?= t($tt) ?></h1>
        <span class="s-line"></span>
        <p><?= t($dd) ?></p>
        <div class="s-cta"><a class="btn btn-y" href="<?= e($href) ?>"><?= t('shop_now') ?> <?= ic('arrow', 18) ?></a><a class="btn btn-ghost" href="/solar-calculator"><?= ic('calc', 18) ?> <?= t('which_inverter') ?></a></div>
      </div>
      <div class="s-img"><div class="glow"></div><img src="<?= asset($prod) ?>" alt="" <?= $i ? 'loading="lazy"' : '' ?>></div>
    </div>
  </div>
  <?php endforeach ?>
  <button class="s-nav prev" type="button" aria-label="Previous"><?= ic('left', 22) ?></button>
  <button class="s-nav next" type="button" aria-label="Next"><?= ic('right', 22) ?></button>
  <div class="dots"><?php foreach ($slides as $i => $_): ?><button type="button" class="<?= $i === 0 ? 'on' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button><?php endforeach ?></div>
</section>

<div class="trust"><div class="trust-track">
  <?php for ($r = 0; $r < 2; $r++): ?>
  <div><?= ic('bill', 26) ?><span><b><?= t('tr1') ?></b><small><?= t('tr1d') ?></small></span></div>
  <div><?= ic('cash', 26) ?><span><b><?= t('tr2') ?></b><small><?= t('tr2d') ?></small></span></div>
  <div><?= ic('truck', 26) ?><span><b><?= t('tr3') ?></b><small><?= t('tr3d') ?></small></span></div>
  <div><?= ic('shield', 26) ?><span><b><?= t('tr4') ?></b><small><?= t('tr4d') ?></small></span></div>
  <div><?= ic('headset', 26) ?><span><b><?= t('tr5') ?> <?= e(setting('toll_free')) ?></b><small><?= t('tr5d') ?></small></span></div>
  <div><?= ic('flag', 26) ?><span><b><?= t('tr6') ?></b><small><?= t('tr6d') ?></small></span></div>
  <?php endfor ?>
</div></div>

<section><div class="container">
  <div class="sec-head"><h2 class="h2"><?= t('shop_by_categories') ?></h2><a class="link-all" href="/shop"><?= t('view_all') ?> <?= ic('right', 16) ?></a></div>
  <div class="catgrid">
    <?php foreach (site_categories() as [$k, $href, $img]): ?>
    <a class="ctile" href="<?= e($href) ?>">
      <span class="ct-im"><img src="<?= asset('img/' . $img) ?>" alt="" loading="lazy"></span>
      <span class="ct-pill"><?= t('view_more') ?> <?= ic('arrow', 15) ?></span>
      <b><?= t($k) ?></b>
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
