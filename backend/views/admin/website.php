<div class="card">
  <h3>Home banner photos</h3>
  <p class="small mut">These photos change one by one on the right side of the home page banner (every 2 seconds). Best: a clear, big PNG with no background (transparent), at least 1000 px wide. Up to 12 photos.</p>
  <form class="form" method="post" action="/admin/website/hero" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="hs-grid">
      <?php foreach ($slides as $i => $s): ?>
      <div class="hs-item">
        <div class="hs-img"><img src="<?= e(product_img($s['img'])) ?>" alt=""></div>
        <label>Order</label><input class="f" type="number" name="sort[<?= $i ?>]" value="<?= $i + 1 ?>" min="1" style="width:80px">
        <label>Name (shown on hover)</label><input class="f" name="label[<?= $i ?>]" value="<?= e($s['label'] ?? '') ?>">
        <label>Opens page (link)</label><input class="f" name="href[<?= $i ?>]" value="<?= e($s['href'] ?? '') ?>" placeholder="/product/jse-5-5kw-24v">
        <label>Tag on photo (e.g. IP65)</label><input class="f" name="tag[<?= $i ?>]" value="<?= e($s['tag'] ?? '') ?>" placeholder="optional">
        <label style="color:#b42318"><input type="checkbox" name="remove[<?= $i ?>]" value="1"> Remove this photo</label>
      </div>
      <?php endforeach ?>
    </div>
    <div class="hs-new">
      <b>Add new photos</b>
      <input class="f" type="file" name="photos[]" accept=".png,.jpg,.jpeg,.webp" multiple>
      <div class="grid g2"><div><label>Name for new photos</label><input class="f" name="new_label" placeholder="Jalon hybrid inverter"></div><div><label>Link for new photos</label><input class="f" name="new_href" placeholder="/inverters"></div></div>
    </div>
    <button class="btn pri">Save banner photos</button>
  </form>
</div>

<div class="card" id="texts">
  <h3>Website text (English &amp; हिंदी)</h3>
  <p class="small mut">Change any line and press Save. Leave a box empty to go back to the original text (shown in grey). In the banner heading, <code>:price</code> is replaced by the lowest inverter price.</p>
  <form class="form" method="post" action="/admin/website/text"><?= csrf_field() ?>
    <?php foreach ($groups as $g => $keys): ?>
    <details class="tx-grp" <?= $g === 'Home banner' || $g === 'Product page' ? 'open' : '' ?>><summary><?= e($g) ?></summary>
      <table class="tx">
        <tr><th>English</th><th>हिंदी</th></tr>
        <?php foreach ($keys as $k): if (!isset($defEn[$k])) continue; $long = mb_strlen($defEn[$k]) > 70; ?>
        <tr>
          <td><?php if ($long): ?><textarea class="f" rows="2" name="en[<?= $k ?>]" placeholder="<?= e($defEn[$k]) ?>"><?= e($ovEn[$k] ?? '') ?></textarea><?php else: ?><input class="f" name="en[<?= $k ?>]" value="<?= e($ovEn[$k] ?? '') ?>" placeholder="<?= e($defEn[$k]) ?>"><?php endif ?></td>
          <td><?php if ($long): ?><textarea class="f" rows="2" name="hi[<?= $k ?>]" placeholder="<?= e($defHi[$k] ?? '') ?>"><?= e($ovHi[$k] ?? '') ?></textarea><?php else: ?><input class="f" name="hi[<?= $k ?>]" value="<?= e($ovHi[$k] ?? '') ?>" placeholder="<?= e($defHi[$k] ?? '') ?>"><?php endif ?></td>
        </tr>
        <?php endforeach ?>
      </table>
    </details>
    <?php endforeach ?>
    <button class="btn pri">Save website text</button>
  </form>
  <p class="small mut" style="margin-top:10px">Product names, prices, kW, volt, specs and photos: <a href="/admin/products">Products</a>. PDFs (catalogue, manual, error codes): <a href="/admin/content">Downloads</a>. Phone numbers and email: <a href="/admin/settings">Settings</a>.</p>
</div>
<style>
.hs-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;margin:10px 0}
.hs-item{border:1px solid #e3e8e5;border-radius:10px;padding:10px}
.hs-img{height:140px;display:flex;align-items:center;justify-content:center;background:repeating-conic-gradient(#f2f4f3 0 25%,#fff 0 50%) 0 0/16px 16px;border-radius:8px;margin-bottom:6px}
.hs-img img{max-width:100%;max-height:100%;object-fit:contain}
.hs-new{border:1px dashed #b9c6bf;border-radius:10px;padding:12px;margin:8px 0 12px;display:grid;gap:8px}
.tx-grp{border:1px solid #e3e8e5;border-radius:10px;padding:8px 12px;margin-bottom:10px}
.tx-grp summary{cursor:pointer;font-weight:700}
.tx{width:100%;border-collapse:collapse;margin-top:8px}
.tx th{text-align:left;font-size:12px;color:#667}
.tx td{padding:4px 6px 4px 0;width:50%;vertical-align:top}
.tx .f{width:100%}
</style>
