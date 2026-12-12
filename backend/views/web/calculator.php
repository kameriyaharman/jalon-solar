<?php $u = Auth::user();
$apps = [['💡', 'LED bulb', 9, 8], ['🌀', 'Ceiling fan', 75, 4], ['📺', 'TV', 100, 1], ['🧊', 'Fridge', 200, 1], ['❄', 'AC 1.5 ton', 1500, 1], ['🚰', 'Water pump 1 HP', 750, 1], ['💻', 'Laptop / computer', 80, 0], ['🧺', 'Washing machine', 500, 0], ['🔌', 'Mixer / iron', 750, 0]]; ?>
<section style="padding-top:36px"><div class="container">
  <div class="kicker"><?= t('calc_kicker') ?></div><h1 class="h2" style="margin:10px 0 24px"><?= t('calc_h') ?></h1>
  <div class="grid2" style="grid-template-columns:1.2fr 1fr">
    <div class="panel" id="calc"><b><?= t('select_appliances') ?></b>
      <?php foreach ($apps as [$ic, $n, $w, $q]): ?><div class="appl" data-w="<?= $w ?>"><span style="font-size:22px"><?= $ic ?></span><div class="n"><?= e($n) ?> <small><?= $w ?> W</small></div><div class="qty"><button data-d="-">−</button><input value="<?= $q ?>" min="0"><button data-d="+">+</button></div></div><?php endforeach ?>
      <div style="display:flex;justify-content:space-between;padding:14px 0 0"><b class="n"><?= t('total_load') ?></b><b id="totalLoad">—</b></div>
    </div>
    <div>
      <div class="reco"><div class="kicker" style="color:#7fd197"><?= t('your_reco') ?></div><h3 id="rName">…</h3><div class="small" style="color:#b9d6c1"><?= t('total_load') ?> <span id="rLoad">—</span> <?= t('safety_margin') ?></div>
        <div class="kv"><span><?= t('battery') ?></span><b id="rBat">—</b></div><div class="kv"><span><?= t('solar_panels') ?></span><b id="rPan">—</b></div><div class="kv"><span><?= t('backup') ?></span><b id="rBack">—</b></div><div class="kv"><span><?= t('bill_saving') ?></span><b id="rSave">—</b></div>
        <div style="display:flex;gap:10px;margin-top:18px;flex-wrap:wrap"><form class="add-cart" method="post" action="/cart/add"><input type="hidden" name="product_id" id="rCart"><button class="btn btn-w"><?= t('add_to_cart') ?></button></form><a class="btn btn-o" id="rLink" href="#" style="background:transparent;color:#fff;border-color:#7fd197">View →</a><a class="btn btn-g" href="#survey"><?= t('book_survey') ?></a></div>
        <p class="small" style="color:#9fc2a9;margin-bottom:0"><?= t('estimate_only') ?></p></div>
      <form class="panel form mt" id="survey" method="post" action="/survey"><?= csrf_field() ?><input type="hidden" name="back" value="/solar-calculator"><input type="hidden" name="load_watts" id="loadW"><b>📅 <?= t('book_survey') ?></b>
        <div class="two"><div><label><?= t('name') ?></label><input class="f" name="name" required value="<?= e($u['name'] ?? '') ?>"></div><div><label><?= t('mobile') ?></label><input class="f" name="mobile" required value="<?= e($u['mobile'] ?? '') ?>"></div></div>
        <label><?= t('address') ?></label><input class="f" name="address">
        <div class="two"><div><label><?= t('pincode') ?></label><input class="f" name="pincode" maxlength="6"></div><div><label>Preferred date</label><input class="f" name="preferred_slot" placeholder="14 Dec · 11 AM–1 PM"></div></div>
        <div class="two"><div><label><?= t('roof_space') ?></label><input class="f" name="roof_space" placeholder="350 sq ft"></div><div><label>Roof type</label><select class="f" name="roof_type"><option>RCC flat roof</option><option>Tin shed</option><option>Ground mount</option></select></div></div>
        <label>Need</label><select class="f" name="need"><option>Hybrid inverter + panels</option><option>Only inverter</option><option>Inverter + battery</option></select>
        <button class="btn btn-g btn-block mt"><?= t('book_survey') ?></button></form>
    </div>
  </div>
  <p class="center mt"><a href="/solar-calculator/savings">💰 <?= t('savings_calc') ?> →</a></p>
</div></section>
