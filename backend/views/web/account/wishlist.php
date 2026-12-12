<div class="container acct"><?php partial('web/account/_nav', ['user' => $user]) ?>
<div><h1 class="h2" style="font-size:28px"><?= t('wishlist') ?></h1>
<?php if ($items): ?><div class="grid3"><?php foreach ($items as $p): partial('web/_pcard', ['p' => $p]); endforeach ?></div>
<p class="small"><a href="?compare=<?= e(implode(',', array_slice(array_column($items, 'id'), 0, 3))) ?>"><?= t('compare') ?> →</a></p><?php else: ?><div class="panel mut">♡ No saved products yet.</div><?php endif ?>
<?php if ($compare): $specRows = []; foreach ($compare as $c) foreach ((array)json_decode((string)$c['specs'], true) as $k => $v) $specRows[$k] = true; ?>
<h3 class="mt"><?= t('compare') ?></h3><div class="panel" style="overflow:auto"><table class="cmp"><tr><th></th><?php foreach ($compare as $c): ?><th><img src="<?= asset('img/' . ($c['image'] ?: 'logo.jpg')) ?>" alt="" style="height:80px"><br><?= e($c['name_en']) ?></th><?php endforeach ?></tr>
<tr><td><?= t('price') ?></td><?php foreach ($compare as $c): $pr = Store::priceFor($c, $user); ?><td><b><?= $pr === null ? t('on_request') : money($pr) ?></b></td><?php endforeach ?></tr>
<tr><td><?= t('capacity') ?></td><?php foreach ($compare as $c): ?><td><?= e($c['capacity']) ?></td><?php endforeach ?></tr>
<tr><td><?= t('battery_voltage') ?></td><?php foreach ($compare as $c): ?><td><?= e($c['volt']) ?></td><?php endforeach ?></tr>
<?php foreach (array_keys($specRows) as $k): ?><tr><td><?= e($k) ?></td><?php foreach ($compare as $c): $s = (array)json_decode((string)$c['specs'], true); ?><td><?= e($s[$k] ?? '—') ?></td><?php endforeach ?></tr><?php endforeach ?>
<tr><td></td><?php foreach ($compare as $c): ?><td><form class="add-cart" method="post" action="/cart/add"><input type="hidden" name="product_id" value="<?= $c['id'] ?>"><button class="btn btn-g btn-sm"><?= t('add_to_cart') ?></button></form></td><?php endforeach ?></tr></table></div><?php endif ?>
</div></div>
