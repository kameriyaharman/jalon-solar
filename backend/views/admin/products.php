<?php $p = $edit ?? []; $specTxt = ''; if (!empty($p['specs'])) foreach (json_decode($p['specs'], true) as $k => $v) $specTxt .= "$k: $v\n"; ?>
<div class="card" id="models" style="margin-bottom:16px"><div class="row sb"><h3>Model codes — S.N. master</h3><span class="small mut"><?= count($models) ?> codes · S.N. in codes se shuru hona chahiye, warna "Invalid S.N."</span></div>
  <div class="tw" style="max-height:640px"><table class="t"><tr><th>Model code</th><th>Item (app / card par)</th><th>Capacity</th><th>Volt</th><th>Warranty</th><th></th></tr>
  <?php foreach ($models as $code => $months): $dm = Warranty::decodeModel($code); ?><tr>
    <td class="mono"><b><?= e($code) ?></b></td><td><?= e($dm['item_name'] ?? '—') ?></td><td><?= e($dm['capacity'] ?? '—') ?></td><td><?= e($dm['volt'] ?? '—') ?></td>
    <td><form method="post" action="/admin/models/save" class="row" style="gap:6px"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($code) ?>"><input type="hidden" name="old_code" value="<?= e($code) ?>"><input class="f" style="width:70px" type="number" min="1" max="240" name="months" value="<?= (int)$months ?>"> <span class="small mut">months (<?= $months % 12 ? $months . ' m' : ($months / 12) . ' yr' ?>)</span><button class="btn sm">Save</button></form></td>
    <td><form method="post" action="/admin/models/delete"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($code) ?>"><button class="btn sm" style="color:#b91c1c">Delete</button></form></td>
  </tr><?php endforeach ?></table></div>
  <form method="post" action="/admin/models/save" class="row" style="gap:8px; margin-top:10px; flex-wrap:wrap"><?= csrf_field() ?><input class="f" style="width:200px" name="code" placeholder="New model code e.g. JSEHBD1248" required><input class="f" style="width:120px" type="number" min="1" max="240" name="months" placeholder="Months e.g. 60" required><button class="btn pri sm">+ Add model code</button></form>
  <p class="small mut">Item name, capacity aur volt code se khud bante hain (HBD/INV = Hybrid Inverter, P = Parallel, IP = IP65, SD = Solar Drive). Ye list CRM → Settings wali S.N. list hi hai.</p>
</div>
<div class="grid g2">
  <div class="card"><div class="row sb"><h3>Products — warranty master</h3><a class="btn sm" href="/admin/products?edit=0#pform">+ New product</a></div>
    <div class="tw" style="max-height:480px"><table class="t"><tr><th>Item</th><th>Capacity</th><th>Volt</th><th>Warranty</th><th>Price</th><th>S.N. prefix</th><th></th></tr>
    <?php foreach ($products as $r): ?><tr style="<?= $r['is_active'] ? '' : 'opacity:.5' ?>"><td><?= e($r['name_en']) ?><div class="small mut"><?= e($r['cat']) ?></div></td><td><?= e($r['capacity']) ?></td><td><?= e($r['volt']) ?></td><td><?= $r['warranty_months'] ? (int)$r['warranty_months'] . ' months' : '—' ?></td>
      <td><?= $r['price_on_request'] ? 'On request' : money($r['price']) ?><div class="small mut">Dealer <?= money($r['dealer_price']) ?></div></td><td class="mono"><?= e($r['serial_prefix']) ?></td><td><a class="btn sm" href="/admin/products?edit=<?= $r['id'] ?>#pform">Edit</a></td></tr><?php endforeach ?></table></div>
    <p class="small mut">Warranty months company policy se. S.N. scan par form khud bharta hai (item, capacity, volt, warranty).</p>
  </div>
  <div class="card" id="serials"><h3>Serial numbers</h3>
    <div class="grid g3"><div class="kpi"><div class="l">In master</div><div class="v"><?= number_format((int)$stats['master']) ?></div></div><div class="kpi ok"><div class="l">Registered</div><div class="v"><?= number_format((int)$stats['registered']) ?></div></div><div class="kpi bad"><div class="l">Duplicates blocked</div><div class="v"><?= (int)$stats['dups'] ?></div></div></div>
    <form class="form" method="post" action="/admin/serials/import" enctype="multipart/form-data" style="margin-top:12px"><?= csrf_field() ?>
      <label>⬆ Excel se serial numbers import karein (S.N., item, capacity, volt, batch, dealer, invoice)</label>
      <div class="row"><input class="f" type="file" name="file" accept=".xlsx,.csv" required><select class="f" name="product_id"><option value="">Product (if not in file)</option><?php foreach ($products as $r): if (!$r['warranty_months']) continue; ?><option value="<?= $r['id'] ?>"><?= e($r['name_en']) ?></option><?php endforeach ?></select><button class="btn pri sm">Import</button></div>
      <a class="small" href="/admin/serials/sample.xlsx">⬇ Sample Excel format</a>
    </form>
    <p class="small mut">Jo S.N. master me nahi ya pehle register ho chuka, woh form me hi rok diya jata hai<?= setting('block_unknown_serial', '1') === '1' ? '' : ' (abhi "not in master" allowed hai — Settings)' ?>.</p>
    <details><summary class="btn sm">Assign serials to dealer (sale)</summary>
      <form class="form" method="post" action="/admin/serials/assign"><?= csrf_field() ?><label>Serial numbers (one per line or comma separated)</label><textarea class="f" name="serials"></textarea>
        <div class="grid g2"><div><label>Dealer</label><select class="f" name="dealer_id"><?php foreach ($dealers as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['business_name']) ?></option><?php endforeach ?></select></div><div><label>Invoice no.</label><input class="f" name="invoice_no"></div></div><button class="btn pri sm" style="margin-top:8px">Assign</button></form></details>
    <form class="filters" style="margin-top:12px"><input class="f" name="sq" placeholder="Search S.N. / batch" value="<?= e($_GET['sq'] ?? '') ?>"><button class="btn sm">Search</button></form>
    <div class="tw" style="max-height:240px"><table class="t"><tr><th>S.N.</th><th>Product</th><th>Batch</th><th>Dealer</th><th>Status</th></tr><?php foreach ($serials as $s): ?><tr><td class="mono"><a href="/admin/register?sn=<?= e(urlencode($s['serial_no'])) ?>#hist"><?= e($s['serial_no']) ?></a></td><td><?= e($s['pname']) ?></td><td><?= e($s['batch']) ?></td><td><?= e($s['business_name']) ?></td><td><?= e($s['status']) ?></td></tr><?php endforeach ?></table></div>
  </div>
</div>

<?php if ($edit !== null || isset($_GET['edit'])): ?>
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
<?php endif ?>

<form class="card form" id="templates" method="post" action="/admin/templates"><?= csrf_field() ?>
  <div class="row sb"><h3>WhatsApp message templates</h3><span class="small mut">WhatsApp Business API · sender: <?= e(setting('company_name')) ?> <?= WhatsApp::configured() ? '✓' : '(not connected)' ?></span></div>
  <p class="small mut">Variables: {{name}} {{item}} {{capacity}} {{volt}} {{sn}} {{months}} {{till}} {{dealer}} {{reason}} {{helpline}} {{card_url}} {{wr_no}} {{app_link}} {{mobile}}. Message dono bhasha me jaata hai (ek hi message me Hindi + English, ya do alag messages — Settings). Templates Meta se approve karwane honge; “Meta template name” wahi naam hai jo Meta me approve hua.</p>
  <div class="grid g2">
  <?php foreach ($templates as $t): ?><div><label><b><?= e($t['tkey']) ?></b> · <?= $t['lang'] === 'hi' ? 'हिंदी' : 'English' ?> <input class="f" name="tpl[<?= $t['id'] ?>][meta]" value="<?= e($t['meta_template_name']) ?>" placeholder="Meta template name" style="width:200px;float:right;padding:3px 6px"></label><textarea class="f" name="tpl[<?= $t['id'] ?>][body]" rows="6"><?= e($t['body']) ?></textarea></div><?php endforeach ?>
  </div>
  <h3 style="margin-top:16px">Invalid reasons</h3>
  <?php foreach ($reasons as $r): ?><div class="grid g2" style="margin-bottom:6px"><input class="f" name="reason[<?= $r['id'] ?>][hi]" value="<?= e($r['label_hi']) ?>"><input class="f" name="reason[<?= $r['id'] ?>][en]" value="<?= e($r['label_en']) ?>"></div><?php endforeach ?>
  <div class="grid g2"><input class="f" name="new_reason_hi" placeholder="+ New reason (हिंदी)"><input class="f" name="new_reason_en" placeholder="+ New reason (English)"></div>
  <button class="btn pri" style="margin-top:10px">Save templates</button>
</form>
