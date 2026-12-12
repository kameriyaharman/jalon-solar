<section class="hero"><div class="container grid">
  <div>
    <div class="kicker"><?= t('hero_kicker') ?></div>
    <h1 class="h1" style="margin-top:14px"><?= t('hero_t1') ?><br><span><?= t('hero_t2') ?></span></h1>
    <p class="lead" style="margin-top:16px"><?= t('hero_sub') ?></p>
    <div class="ctas"><a class="btn btn-d" href="/inverters"><?= t('shop_inverters') ?></a><a class="btn btn-o" href="/solar-calculator">🧮 <?= t('which_inverter') ?></a></div>
    <div class="stats"><div><b>1.5–12 KW</b><span>9 <?= t('models') ?></span></div><div><b>Li-ion + lead-acid</b><span><?= t('battery_support') ?></span></div><div><b><?= e(setting('toll_free')) ?></b><span><?= t('tf_support') ?></span></div></div>
  </div>
  <div class="hero-img"><img src="<?= asset('img/hero-house.jpg') ?>" alt="Solar home">
    <div class="chip-float">☀ <b><?= t('solar_charging') ?></b><small><?= t('mppt_inbuilt') ?></small></div>
    <?php if ($hero): ?><a class="float-card" href="/product/<?= e($hero['slug']) ?>" style="color:inherit"><img src="<?= asset('img/' . $hero['image']) ?>" alt=""><div class="r"><div><b style="color:var(--ink);font-size:13px"><?= e($hero['name_en']) ?></b><div class="small mut"><?= t('bestseller') ?></div></div><b><?= money($hero['price']) ?></b></div></a><?php endif ?>
  </div>
</div></section>

<section><div class="container">
  <div class="sec-head"><div><div class="kicker"><?= t('shop_by_cat') ?></div><h2 class="h2" style="margin-top:10px"><?= t('everything') ?></h2></div><a class="btn btn-o btn-sm" href="/shop"><?= t('view_all') ?></a></div>
  <div class="cats"><?php foreach ($cats as $i => $c): ?><a class="cat c<?= $i + 1 ?>" href="/<?= e($c['slug']) ?>"><div class="im"><img src="<?= asset('img/' . $c['image']) ?>" alt=""></div><b><?= e(tr($c, 'name')) ?></b><small><?= e(tr($c, 'subtitle')) ?></small></a><?php endforeach ?></div>
</div></section>

<section style="padding-top:0"><div class="container">
  <div class="sec-head"><div><div class="kicker"><?= t('bestsellers') ?></div><h2 class="h2" style="margin-top:10px"><?= t('for_every_need') ?></h2></div><a class="btn btn-o btn-sm" href="/inverters"><?= t('view_all') ?></a></div>
  <div class="grid4"><?php foreach ($best as $p): partial('web/_pcard', ['p' => $p]); endforeach ?></div>
</div></section>

<section class="dark"><div class="container">
  <div class="kicker"><?= t('how_hybrid') ?></div><h2 class="h2" style="margin-top:10px"><?= t('three_sources') ?></h2>
  <div class="hw"><div><span class="ic">☀</span><b><?= t('hw1') ?></b><p><?= t('hw1d') ?></p></div><div><span class="ic">🔋</span><b><?= t('hw2') ?></b><p><?= t('hw2d') ?></p></div><div><span class="ic">⚡</span><b><?= t('hw3') ?></b><p><?= t('hw3d') ?></p></div><div><span class="ic">📉</span><b><?= t('hw4') ?></b><p><?= t('hw4d') ?></p></div></div>
</div></section>

<section><div class="container grid2">
  <div class="panel soft"><div class="kicker"><?= t('calc_kicker') ?></div><h2 class="h2" style="margin:10px 0 8px;font-size:28px"><?= t('calc_title') ?></h2><p class="mut"><?= t('calc_sub') ?></p>
    <div class="chips" style="margin:16px 0"><span class="chip">💡 LED × 8</span><span class="chip">🌀 Fan × 4</span><span class="chip">📺 TV</span><span class="chip">🧊 Fridge</span><span class="chip">❄ AC 1.5 ton</span><span class="chip">🚰 Pump 1 HP</span></div>
    <a class="btn btn-g" href="/solar-calculator"><?= t('calc_now') ?></a></div>
  <div class="panel" style="background:var(--g900);color:#dfeee3;border:0;position:relative;overflow:hidden"><div class="kicker" style="color:#7fd197"><?= t('dealer_kicker') ?></div><h2 class="h2" style="margin:10px 0 8px;font-size:28px;color:#fff"><?= t('grow') ?></h2><p><?= t('grow_sub') ?></p>
    <div style="display:flex;gap:10px;margin-top:20px;flex-wrap:wrap"><a class="btn btn-w" href="/dealers"><?= t('become_dealer') ?></a><a class="btn btn-o" style="background:transparent;color:#fff;border-color:#7fd197" href="/dealers#stores"><?= t('find_store') ?></a></div>
    <img src="<?= asset('img/store.jpg') ?>" alt="" style="position:absolute;right:-30px;bottom:-30px;width:210px;border-radius:16px;opacity:.9"></div>
</div></section>
