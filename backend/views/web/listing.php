<?php $q = $_GET; $chk = fn($k, $v) => in_array($v, (array)($q[$k] ?? []), true) ? 'checked' : ''; ?>
<div class="container"><div class="crumb"><a href="/"><?= t('nav_home') ?></a> / <?= e(tr($cat, 'name')) ?></div>
<div class="shop">
  <form class="side-f" method="get"><b><?= t('filters') ?></b><?php if (!empty($q['ip'])): ?><input type="hidden" name="ip" value="<?= e($q['ip']) ?>"><?php endif ?>
    <h4><?= t('battery_voltage') ?></h4><?php foreach (['12V', '24V', '48V'] as $v): ?><label><input type="checkbox" name="volt[]" value="<?= $v ?>" <?= $chk('volt', $v) ?> onchange="this.form.submit()"> <?= $v ?></label><?php endforeach ?>
    <h4><?= t('capacity') ?></h4><?php foreach (['upto4', '4to7', 'above7'] as $v): ?><label><input type="checkbox" name="cap[]" value="<?= $v ?>" <?= $chk('cap', $v) ?> onchange="this.form.submit()"> <?= t($v) ?></label><?php endforeach ?>
    <h4><?= t('battery_type') ?></h4><label><input type="checkbox" checked disabled> Lithium-ion</label><label><input type="checkbox" checked disabled> Lead-acid</label>
    <h4><?= t('price') ?></h4><div style="display:flex;gap:6px"><input class="f" name="min" placeholder="₹10,000" value="<?= e($q['min'] ?? '') ?>"><input class="f" name="max" placeholder="₹70,000" value="<?= e($q['max'] ?? '') ?>"></div>
    <button class="btn btn-g btn-sm btn-block mt"><?= t('apply') ?></button><?php if ($q): ?><a class="btn btn-o btn-sm btn-block" style="margin-top:8px" href="?"><?= t('clear') ?></a><?php endif ?>
  </form>
  <div>
    <div class="sec-head" style="margin-bottom:16px"><div><h1 class="h2"><?= e(tr($cat, 'name')) ?></h1><span class="mut small"><?= count($products) ?> <?= t('products') ?></span></div>
      <form method="get"><?php if (!empty($q['ip'])): ?><input type="hidden" name="ip" value="<?= e($q['ip']) ?>"><?php endif ?><?php foreach ((array)($q['volt'] ?? []) as $v): ?><input type="hidden" name="volt[]" value="<?= e($v) ?>"><?php endforeach ?><select class="f" name="sort" onchange="this.form.submit()" style="width:auto"><option value=""><?= t('sort') ?>: <?= t('sort_popular') ?></option><option value="price_asc" <?= ($q['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>><?= t('sort_low') ?></option><option value="price_desc" <?= ($q['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>><?= t('sort_high') ?></option></select></form></div>
    <div class="grid3"><?php foreach ($products as $p): partial('web/_pcard', ['p' => $p]); endforeach ?>
      <div class="pcard" style="background:var(--g50);justify-content:center;text-align:center;border-style:dashed"><div style="font-size:40px">🧮</div><h3><?= t('not_sure') ?></h3><p class="mut small"><?= t('calc_1min') ?></p><a class="btn btn-g btn-sm" href="/solar-calculator"><?= t('use_calc') ?></a></div>
    </div>
  </div>
</div></div>
