<?php
/** @var array $p */
$u = Auth::user();
static $wl = null;
if ($wl === null) $wl = $u ? array_flip(array_map('intval', array_column(DB::all('SELECT product_id FROM wishlist WHERE user_id = ?', [$u['id']]), 'product_id'))) : [];
$price = Store::priceFor($p, $u);
$catLabel = ['inverters' => 'HYBRID SOLAR INVERTER', 'vfd' => 'JALON VFD · 3-PHASE 415V', 'accessories' => 'SOLAR ACCESSORY', 'protection' => 'SAFETY & PROTECTION'][$p['category_slug'] ?? ''] ?? '';
$isOn = isset($wl[(int)$p['id']]);
?>
<div class="pcard">
  <?php if ($p['badge']): ?><span class="tag <?= $p['badge'] === 'IP65' ? 'amb' : '' ?>"><?= e($p['badge'] === 'Bestseller' ? t('bestseller') : $p['badge']) ?></span><?php endif ?>
  <button class="wl <?= $isOn ? 'on' : '' ?>" data-id="<?= $p['id'] ?>" title="<?= t('wishlist') ?>"><?= $isOn ? '♥' : '♡' ?></button>
  <a href="/product/<?= e($p['slug']) ?>" class="im"><img loading="lazy" src="<?= asset('img/' . ($p['image'] ?: 'logo.jpg')) ?>" alt="<?= e($p['name_en']) ?>"></a>
  <?php if (empty($compact)): ?><div class="cat-l"><?= $catLabel ?></div><?php endif ?>
  <a href="/product/<?= e($p['slug']) ?>"><h3><?= e(tr($p, 'name')) ?></h3></a>
  <div class="sub"><?= e(tr($p, 'tagline')) ?></div>
  <div class="row">
    <div class="price"><?php if ($price === null): ?><span style="font-size:15px"><?= t('on_request') ?></span><?php else: ?><?= money($price) ?><?= $p['unit'] ? '<span class="small mut" style="font-weight:400"> / ' . e($p['unit']) . '</span>' : '' ?><?php if ($u && $u['role'] === 'dealer'): ?><span class="mrp"><?= money($p['mrp']) ?></span><?php endif ?><?php endif ?></div>
    <?php if ($price === null): ?><a class="btn btn-o btn-sm" href="<?= e(wa_link(setting('company_whatsapp', '919286800955'), 'Price for ' . $p['name_en'] . '?')) ?>" target="_blank"><?= t('get_quote') ?></a>
    <?php else: ?><form class="add-cart" method="post" action="/cart/add"><input type="hidden" name="product_id" value="<?= $p['id'] ?>"><button class="btn btn-d btn-sm"><?= !empty($compact) ? t('add') : t('add_to_cart') ?></button></form><?php endif ?>
  </div>
</div>
