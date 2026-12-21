<?php
/** @var array $p */
$u = Auth::user();
static $wl = null;
if ($wl === null) $wl = $u ? array_flip(array_map('intval', array_column(DB::all('SELECT product_id FROM wishlist WHERE user_id = ?', [$u['id']]), 'product_id'))) : [];
$price = Store::priceFor($p, $u);
$catLabel = ['inverters' => 'HYBRID SOLAR INVERTER', 'vfd' => 'JALON SOLAR DRIVE · 415V', 'accessories' => 'SOLAR ACCESSORY', 'protection' => 'SAFETY & PROTECTION'][$p['category_slug'] ?? ''] ?? '';
$isOn = isset($wl[(int)$p['id']]);
$mrp = (float)($p['mrp'] ?? 0);
$off = ($price !== null && $mrp > $price) ? (int)round(($mrp - $price) / $mrp * 100) : 0;
$wm = (int)($p['warranty_months'] ?? 0);
?>
<div class="pcard">
  <?php if ($off): ?><span class="tag sale"><?= $off ?>% <?= t('off') ?></span><?php elseif ($p['badge']): ?><span class="tag <?= $p['badge'] === 'IP65' ? 'amb' : '' ?>"><?= e($p['badge'] === 'Bestseller' ? t('bestseller') : $p['badge']) ?></span><?php endif ?>
  <button class="wl <?= $isOn ? 'on' : '' ?>" data-id="<?= $p['id'] ?>" title="<?= t('wishlist') ?>"><?= $isOn ? '♥' : '♡' ?></button>
  <a href="/product/<?= e($p['slug']) ?>" class="im"><img loading="lazy" src="<?= asset('img/' . ($p['image'] ?: 'logo.jpg')) ?>" alt="<?= e($p['name_en']) ?>"></a>
  <div class="body">
    <?php if (empty($compact)): ?><div class="cat-l"><?= $catLabel ?></div><?php endif ?>
    <a href="/product/<?= e($p['slug']) ?>"><h3><?= e(tr($p, 'name')) ?></h3></a>
    <?php if ($wm): ?><div class="wty"><?= ic('shield', 13) ?> <?= $wm % 12 === 0 ? ($wm / 12) . ' ' . t('yr_warranty') : $wm . ' ' . t('m_warranty') ?></div><?php endif ?>
    <div class="prices">
      <?php if ($price === null): ?><span class="price por"><?= t('on_request') ?></span>
      <?php else: ?>
        <?php if ($off || ($u && $u['role'] === 'dealer' && $mrp > $price)): ?><s class="mrp"><?= money($mrp) ?></s><?php endif ?>
        <span class="price"><?= money($price) ?><?= $p['unit'] ? '<small> / ' . e($p['unit']) . '</small>' : '' ?></span>
        <small class="gst">(<?= t('gst_incl') ?>)</small>
      <?php endif ?>
    </div>
  </div>
  <?php if ($price === null): ?><a class="btn btn-cart" href="<?= e(wa_link(setting('company_whatsapp', '919286800954'), 'Price for ' . $p['name_en'] . '?')) ?>" target="_blank" rel="noopener"><?= t('get_quote') ?></a>
  <?php else: ?><form class="add-cart" method="post" action="/cart/add"><input type="hidden" name="product_id" value="<?= $p['id'] ?>"><button class="btn btn-cart"><?= ic('cart', 17) ?> <?= t('add_to_cart') ?></button></form><?php endif ?>
</div>
