<?php
$price = Store::priceFor($p, $user);
$specs = $p['specs'] ? json_decode($p['specs'], true) : [];
$features = $p['features'] ? json_decode($p['features'], true) : [];
$isVfd = $p['category_slug'] === 'vfd';
$catUrl = '/' . $p['category_slug'];
$wa = wa_link(setting('company_whatsapp', '919286800954'), 'Hello, I want to know about ' . $p['name_en'] . ' — ' . url('/product/' . $p['slug']));
$downloads = DB::all('SELECT * FROM downloads WHERE dealer_only = 0 ORDER BY sort LIMIT 4');
?>
<div class="container"><div class="crumb"><a href="/"><?= t('nav_home') ?></a> / <a href="<?= $catUrl ?>"><?= e(tr(['name_en' => $p['category_en'], 'name_hi' => $p['category_hi']], 'name')) ?></a> / <?= e($p['name_en']) ?></div>
<div class="pd">
  <?php $photos = product_photos($p) ?: ['logo.jpg']; ?>
  <div class="pgal" id="pgal">
    <div class="pgal-main">
      <?php foreach ($photos as $i => $ph): ?><img class="<?= $i === 0 ? 'on' : '' ?>" src="<?= e(product_img($ph)) ?>" alt="<?= e($p['name_en']) ?> — <?= $i + 1 ?>" <?= $i ? 'loading="lazy"' : '' ?>><?php endforeach ?>
      <?php if (count($photos) > 1): ?><button type="button" class="pg-nav prev" aria-label="Previous photo"><?= ic('left', 20) ?></button><button type="button" class="pg-nav next" aria-label="Next photo"><?= ic('right', 20) ?></button><span class="pg-count"><b>1</b> / <?= count($photos) ?></span><?php endif ?>
    </div>
    <?php if (count($photos) > 1): ?><div class="pgal-thumbs"><?php foreach ($photos as $i => $ph): ?><button type="button" class="<?= $i === 0 ? 'on' : '' ?>" aria-label="Photo <?= $i + 1 ?>"><img src="<?= e(product_img($ph)) ?>" alt="" loading="lazy"></button><?php endforeach ?></div><?php endif ?>
  </div>
  <div>
    <?php if ($p['badge']): ?><span class="pill p-ok"><?= e($p['badge']) ?></span><?php endif ?>
    <h1 class="h2" style="margin:10px 0"><?= $isVfd ? 'Jalon VFD ' : 'Jalon Hybrid Solar Inverter ' ?><?= e($p['category_slug'] === 'inverters' || $isVfd ? $p['name_en'] : '') ?><?= in_array($p['category_slug'], ['inverters', 'vfd'], true) ? '' : e(tr($p, 'name')) ?></h1>
    <div class="price"><?= $price === null ? t('on_request') : money($price) ?><?= $p['unit'] ? '<span class="mut" style="font-size:16px;font-weight:400"> / ' . e($p['unit']) . '</span>' : '' ?></div>
    <?php if ($user && $user['role'] === 'dealer'): ?><div class="small mut"><?= t('mrp') ?> <?= money($p['mrp']) ?> · Dealer price</div><?php endif ?>
    <div class="mut small"><?= t('incl_gst') ?></div>
    <?php if ($p['description_en']): ?><p class="mut"><?= e($p['description_en']) ?></p><?php elseif ($isVfd): ?><p class="mut">High-performance, energy-efficient variable frequency drive for industrial automation and motor control — pumps, fans, HVAC systems and heavy-duty machinery.</p><?php endif ?>
    <div class="chips" style="margin:14px 0"><?php foreach ($features as $f): ?><span class="chip"><?= e($f) ?></span><?php endforeach ?></div>
    <?php if ($price !== null): ?>
    <form class="add-cart" method="post" action="/cart/add" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center"><input type="hidden" name="product_id" value="<?= $p['id'] ?>">
      <div class="qty"><button data-d="-">−</button><input name="qty" value="1" min="1"><button data-d="+">+</button></div>
      <button class="btn btn-d"><?= t('add_to_cart') ?></button>
      <button class="btn btn-g" name="buy" value="1" onclick="this.form.dataset.buy=1"><?= $isVfd ? t('get_bulk') : t('buy_now') ?></button>
      <a class="btn btn-wa" href="<?= e($wa) ?>" target="_blank">💬 <?= t('whatsapp') ?></a></form>
    <?php else: ?><a class="btn btn-wa" href="<?= e($wa) ?>" target="_blank">💬 <?= t('get_quote') ?></a><?php endif ?>
    <div class="strip" style="grid-template-columns:1fr 2fr"><div>🚚 <b><?= t('delivery_days') ?></b><?= t('charges_pin') ?></div><div>🛡 <b><?= t('warranty') ?></b><a href="/terms"><?= t('wty_policy_terms') ?></a></div></div>
    <div style="display:flex;gap:8px;align-items:center"><span class="small b"><?= t('check_delivery') ?></span><input class="f" id="pin" placeholder="<?= t('enter_pin') ?>" maxlength="6" style="width:140px"><button class="btn btn-o btn-sm" id="pinCheck" type="button"><?= t('check') ?></button></div>
    <div class="small" id="pinRes" style="color:var(--g700);margin-top:6px"></div>
    <?php if ($series): ?><div class="mt"><b class="small"><?= t('same_series') ?></b><div class="chips" style="margin-top:8px"><?php foreach ($series as $s): ?><a class="chip <?= $s['id'] == $p['id'] ? 'on' : '' ?>" href="/product/<?= e($s['slug']) ?>"><?= e(explode(' ', (string)$s['capacity'])[0]) ?> KW</a><?php endforeach ?></div></div><?php endif ?>
  </div>
</div>
<div data-tabs style="padding-bottom:40px">
  <div class="tabs"><button class="on" data-t="specs"><?= t('specs') ?></button><button data-t="dl"><?= t('downloads') ?></button><button data-t="faq"><?= t('faqs') ?></button><?php if ($isVfd): ?><button data-t="app"><?= t('applications') ?></button><?php endif ?></div>
  <div data-pane="specs" class="grid2"><table class="spec"><?php foreach ($specs as $k => $v): ?><tr><td><?= e($k) ?></td><td><b><?= e($v) ?></b></td></tr><?php endforeach ?><?php if (!$specs): ?><tr><td><?= t('model') ?></td><td><?= e($p['name_en']) ?></td></tr><?php endif ?></table>
    <div class="panel soft"><b><?= t('downloads') ?></b><?php foreach ($downloads as $d): ?><div class="store" style="padding:10px 0"><span>📄</span><div style="flex:1"><?= e(tr(['name_en' => $d['title_en'], 'name_hi' => $d['title_hi']], 'name')) ?></div><?= ($du = download_url($d)) ? '<a href="' . $du . '" target="_blank">⬇</a>' : '<span class="small mut">soon</span>' ?></div><?php endforeach ?></div></div>
  <div data-pane="dl" style="display:none"><?php foreach ($downloads as $d): ?><div class="store"><span>📄</span><div style="flex:1"><b><?= e($d['title_en']) ?></b><div class="small mut"><?= e($d['subtitle']) ?></div></div><?= ($du = download_url($d)) ? '<a class="btn btn-o btn-sm" href="' . $du . '" target="_blank">⬇ PDF</a>' : '' ?></div><?php endforeach ?></div>
  <div data-pane="faq" style="display:none">
    <details class="store"><summary><b>Does it work without battery?</b></summary><p class="mut">Jalon hybrid inverters run on solar + grid; a battery is needed for backup during power cuts.</p></details>
    <details class="store"><summary><b>Which battery can I use?</b></summary><p class="mut">Both lithium-ion and lead-acid batteries are supported at the rated battery voltage.</p></details>
    <details class="store"><summary><b>How do I register warranty?</b></summary><p class="mut">Your installer registers the warranty from the Jalon app with an installation video. You get the digital warranty card on WhatsApp in Hindi + English once verified. You can also register from <a href="/support#warranty">Support</a>.</p></details>
  </div>
  <?php if ($isVfd): ?><div data-pane="app" style="display:none"><div class="chips"><span class="chip">💧 Pumps &amp; borewell</span><span class="chip">🌀 Fans &amp; blowers</span><span class="chip">❄ HVAC systems</span><span class="chip">🏭 Conveyors</span><span class="chip">⚙ Machine tools</span><span class="chip">🏗 Heavy machinery</span></div></div><?php endif ?>
</div>
<?php if ($related): ?><h3 class="h2" style="font-size:24px;margin-bottom:16px"><?= t('related') ?></h3><div class="grid4" style="padding-bottom:50px"><?php foreach (array_slice($related, 0, 4) as $r): partial('web/_pcard', ['p' => $r]); endforeach ?></div><?php endif ?>
</div>
