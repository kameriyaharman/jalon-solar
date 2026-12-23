<?php $specTxt = ''; $p = $edit ?? []; if (!empty($p['specs'])) foreach ((json_decode($p['specs'], true) ?: []) as $k => $v) $specTxt .= "$k: $v\n"; ?>
<?php if ($edit !== null): ?>
<div class="row sb" style="margin-bottom:8px"><a class="btn sm" href="/admin/website-products">← Back to all products</a><?php if (!empty($p['slug'])): ?><a class="btn sm" href="/product/<?= e($p['slug']) ?>" target="_blank">View on website ↗</a><?php endif ?></div>
<?php include __DIR__ . '/_pform.php'; ?>
<?php else: ?>
<div class="card">
  <div class="row sb" style="flex-wrap:wrap;gap:10px">
    <form class="row" style="gap:8px;flex-wrap:wrap" method="get" action="/admin/website-products">
      <input class="f" name="q" value="<?= e($q) ?>" placeholder="Search name, kW, model…" style="width:240px">
      <select class="f" name="cat" style="width:200px" onchange="this.form.submit()"><option value="0">All categories</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= $cat == $c['id'] ? 'selected' : '' ?>><?= e($c['name_en']) ?></option><?php endforeach ?></select>
      <button class="btn sm">Search</button>
    </form>
    <a class="btn pri" href="/admin/website-products?edit=0">+ Add new product</a>
  </div>
  <p class="small mut" style="margin:8px 0 0">Click <b>Edit</b> on any product to change its name, price, MRP, kW, volt, specs, main photo and gallery photos (3–8 photos from different sides). Untick “Active” to hide a product from the website.</p>
  <div class="tw"><table class="t wp">
    <tr><th>Photo</th><th>Product</th><th>kW / Volt</th><th>Price</th><th>MRP</th><th>Photos</th><th>Status</th><th></th></tr>
    <?php foreach ($products as $r): $n = count(product_photos($r)); ?>
    <tr id="p<?= $r['id'] ?>" style="<?= $r['is_active'] ? '' : 'opacity:.55' ?>">
      <td><img src="<?= e(product_img($r['image'])) ?>" alt="" class="wp-img"></td>
      <td><b><?= e($r['name_en']) ?></b><div class="small mut"><?= e($r['cat']) ?></div></td>
      <td><?= e(trim(($r['capacity'] ?? '') . ' ' . ($r['volt'] ?? ''))) ?: '—' ?></td>
      <td><?= $r['price_on_request'] ? 'On request' : money($r['price']) ?></td>
      <td class="mut"><?= $r['mrp'] ? money($r['mrp']) : '—' ?></td>
      <td><?= $n ?></td>
      <td><?= $r['is_active'] ? '<span style="color:#15803d">● On website</span>' : '<span class="mut">Hidden</span>' ?></td>
      <td><div class="row" style="gap:6px;flex-wrap:nowrap"><a class="btn pri sm" href="/admin/website-products?edit=<?= $r['id'] ?>">✏ Edit</a><a class="btn sm" href="/product/<?= e($r['slug']) ?>" target="_blank">View ↗</a></div></td>
    </tr>
    <?php endforeach ?>
    <?php if (!$products): ?><tr><td colspan="8" class="mut">No products found.</td></tr><?php endif ?>
  </table></div>
</div>
<?php endif ?>
<style>.wp-img{width:56px;height:56px;object-fit:contain;border:1px solid #e5e7eb;border-radius:8px;background:#fff}.t.wp td{vertical-align:middle}.t.wp tr:target{background:#ecfdf3}</style>
