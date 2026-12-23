<form class="card form" id="pform" method="post" action="/admin/products/save" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($p['id'] ?? '') ?>">
  <h3><?= $p ? 'Edit ' . e($p['name_en']) : 'New product' ?></h3>
  <div class="grid g4">
    <div><label>Category</label><select class="f" name="category_id"><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($p['category_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>><?= e($c['name_en']) ?></option><?php endforeach ?></select></div>
    <div><label>Name (English)</label><input class="f" name="name_en" required value="<?= e($p['name_en'] ?? '') ?>"></div>
    <div><label>Name (हिंदी)</label><input class="f" name="name_hi" value="<?= e($p['name_hi'] ?? '') ?>"></div>
    <div><label>Item type on warranty card</label><input class="f" name="item_type" value="<?= e($p['item_type'] ?? '') ?>" placeholder="Hybrid Solar Inverter"></div>
    <div><label>Model</label><input class="f" name="model" value="<?= e($p['model'] ?? '') ?>"></div>
    <div><label>Capacity</label><input class="f" name="capacity" value="<?= e($p['capacity'] ?? '') ?>" placeholder="5.5 KW"></div>
    <div><label>Volt</label><input class="f" name="volt" value="<?= e($p['volt'] ?? '') ?>" placeholder="24V"></div>
    <div><label>Warranty (months)</label><input class="f" type="number" name="warranty_months" value="<?= e($p['warranty_months'] ?? 24) ?>"></div>
    <div><label>S.N. prefix (auto-detect)</label><input class="f" name="serial_prefix" value="<?= e($p['serial_prefix'] ?? '') ?>" placeholder="JSE55"></div>
    <div><label>Price (₹, GST incl.)</label><input class="f" name="price" value="<?= e($p['price'] ?? '') ?>"></div>
    <div><label>MRP (₹)</label><input class="f" name="mrp" value="<?= e($p['mrp'] ?? '') ?>"></div>
    <div><label>Dealer price (₹)</label><input class="f" name="dealer_price" value="<?= e($p['dealer_price'] ?? '') ?>"></div>
    <div><label>Unit (m, pcs…)</label><input class="f" name="unit" value="<?= e($p['unit'] ?? '') ?>"></div>
    <div><label>Tagline (English)</label><input class="f" name="tagline_en" value="<?= e($p['tagline_en'] ?? '') ?>"></div>
    <div><label>Tagline (हिंदी)</label><input class="f" name="tagline_hi" value="<?= e($p['tagline_hi'] ?? '') ?>"></div>
    <div><label>Filter group (12V / wiring / 7_15hp…)</label><input class="f" name="sub_group" value="<?= e($p['sub_group'] ?? '') ?>"></div>
    <div><label>Badge</label><input class="f" name="badge" value="<?= e($p['badge'] ?? '') ?>"></div>
    <div><label>Battery type</label><input class="f" name="battery_type" value="<?= e($p['battery_type'] ?? '') ?>"></div>
    <div><label>Best for</label><input class="f" name="best_for" value="<?= e($p['best_for'] ?? '') ?>"></div>
    <div><label>HSN · GST %</label><div class="row"><input class="f" name="hsn" value="<?= e($p['hsn'] ?? '') ?>"><input class="f" name="gst_rate" value="<?= e($p['gst_rate'] ?? 18) ?>" style="width:70px"></div></div>
    <div><label>Stock · sort</label><div class="row"><input class="f" name="stock" value="<?= e($p['stock'] ?? 100) ?>"><input class="f" name="sort" value="<?= e($p['sort'] ?? 0) ?>" style="width:70px"></div></div>
    <div><label>Main photo</label><?php if (!empty($p['image'])): ?><img src="<?= e(product_img($p['image'])) ?>" alt="" style="width:64px;height:64px;object-fit:contain;border:1px solid #e5e7eb;border-radius:8px;display:block;margin-bottom:6px"><?php endif ?><input class="f" type="file" name="image" accept="image/*"></div>
  </div>
  <div><label>More photos (different sides, up to 8) — shown as a gallery on the product page</label>
    <?php $gal = json_decode((string)($p['gallery'] ?? ''), true) ?: []; if ($gal): ?><div class="row" style="flex-wrap:wrap;gap:10px;margin-bottom:8px"><?php foreach ($gal as $g): ?><label style="display:flex;flex-direction:column;align-items:center;gap:4px;color:var(--ink);font-size:12px"><img src="<?= e(product_img($g)) ?>" alt="" style="width:72px;height:72px;object-fit:contain;border:1px solid #e5e7eb;border-radius:8px"><span><input type="checkbox" name="gallery_remove[]" value="<?= e($g) ?>"> remove</span></label><?php endforeach ?></div><?php endif ?>
    <input class="f" type="file" name="gallery[]" accept="image/*" multiple></div>
  <div class="grid g2"><div><label>Specifications (one per line, “Key: value”)</label><textarea class="f" name="specs" rows="6"><?= e($specTxt) ?></textarea></div>
    <div><label>Feature chips (comma separated)</label><input class="f" name="features" value="<?= e(implode(', ', json_decode($p['features'] ?? '[]', true) ?: [])) ?>"><label>Description</label><textarea class="f" name="description_en"><?= e($p['description_en'] ?? '') ?></textarea></div></div>
  <div class="row"><label style="color:var(--ink)"><input type="checkbox" name="is_active" value="1" <?= ($p['is_active'] ?? 1) ? 'checked' : '' ?>> Active</label><label style="color:var(--ink)"><input type="checkbox" name="is_bestseller" value="1" <?= !empty($p['is_bestseller']) ? 'checked' : '' ?>> Bestseller (home page)</label><label style="color:var(--ink)"><input type="checkbox" name="price_on_request" value="1" <?= !empty($p['price_on_request']) ? 'checked' : '' ?>> Price on request</label></div>
  <button class="btn pri" style="margin-top:10px">Save product</button>
</form>
