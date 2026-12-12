<?php $sub = $_GET['sub'] ?? null; ?>
<div class="container"><div class="crumb"><a href="/"><?= t('nav_home') ?></a> / VFD</div>
<div class="panel" style="background:linear-gradient(120deg,var(--g900),var(--g700));color:#e6f2e9;border:0;display:grid;grid-template-columns:1.3fr 1fr;gap:20px;align-items:center;margin-bottom:26px">
  <div><div class="kicker" style="color:#7fd197"><?= t('vfd_kicker') ?></div><h1 class="h2" style="color:#fff;margin:10px 0"><?= t('vfd_title') ?></h1><p><?= t('vfd_sub') ?></p><div class="chips"><span class="chip">Vector / V-F control</span><span class="chip">0–400 Hz</span><span class="chip">Overload &amp; short-circuit protection</span></div></div>
  <img src="<?= asset('img/vfd-range.jpg') ?>" alt="Jalon VFD range" style="border-radius:16px">
</div>
<div class="shop">
  <div class="side-f"><b><?= t('filters') ?></b><h4><?= t('motor_power') ?></h4>
    <?php foreach (['' => t('all'), 'up_to_5hp' => 'Up to 5 HP', '7_15hp' => '7.5 – 15 HP', '20_25hp' => '20 – 25 HP', '30hp_plus' => '30 HP +'] as $k => $l): ?><label><input type="radio" name="sub" <?= ($sub ?? '') === $k ? 'checked' : '' ?> onchange="location='?sub=<?= $k ?>'"> <?= $l ?></label><?php endforeach ?>
    <h4><?= t('duty') ?></h4><label><input type="checkbox" checked disabled> G — heavy duty (constant torque)</label><label><input type="checkbox" checked disabled> P — light duty (pump / fan)</label>
    <h4><?= t('application') ?></h4><span class="small mut">Pump / borewell · Fan / blower / HVAC · Conveyor · Machine tools</span>
  </div>
  <div><div class="sec-head" style="margin-bottom:16px"><div><h2 class="h2" style="font-size:24px">Jalon VFD — CHF100A series</h2><span class="mut small"><?= count($products) ?> <?= t('products') ?> · Variable frequency drives</span></div></div>
    <div class="grid4"><?php foreach ($products as $p): partial('web/_pcard', ['p' => $p]); endforeach ?></div></div>
</div></div>
