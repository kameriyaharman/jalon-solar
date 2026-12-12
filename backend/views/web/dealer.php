<?php $target = $scheme ? (float)$scheme['target_amount'] : 0; $pct = $target ? min(100, round($purchases / $target * 100)) : 0; ?>
<section style="padding-top:28px"><div class="container">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px"><div><div class="kicker"><?= t('dealer_portal') ?></div><h1 class="h2" style="margin:6px 0"><?= e($dealer['business_name'] ?? '') ?></h1><div class="small mut"><?= e($dealer['owner_name'] ?? '') ?> · <?= e($dealer['city'] ?? '') ?><?= !empty($dealer['gstin']) ? ' · GSTIN ' . e($dealer['gstin']) : '' ?></div></div><a class="btn btn-o btn-sm" href="/account/orders">📦 <?= t('my_orders') ?></a></div>
  <div class="grid4 mt">
    <div class="panel"><div class="small mut"><?= t('dec_purchases') ?></div><b style="font-size:24px"><?= money($purchases) ?></b></div>
    <div class="panel"><div class="small mut"><?= t('outstanding') ?></div><b style="font-size:24px;color:<?= $outstanding > 0 ? 'var(--red)' : 'var(--g700)' ?>"><?= money($outstanding) ?></b></div>
    <div class="panel"><div class="small mut"><?= t('scheme_target') ?></div><b style="font-size:24px"><?= $pct ?>%</b><div style="height:8px;background:var(--g50);border-radius:6px;margin-top:6px"><div style="height:8px;width:<?= $pct ?>%;background:var(--g600);border-radius:6px"></div></div></div>
    <div class="panel"><div class="small mut"><?= t('open_orders') ?></div><b style="font-size:24px"><?= $open ?></b></div>
  </div>
  <?php if ($scheme): ?><div class="panel soft mt">🎯 <b><?= e($scheme['title']) ?></b> — <?= e($scheme['description']) ?> · <?= money($purchases) ?> / <?= money($target) ?> · till <?= fmt_date($scheme['ends_on']) ?></div><?php endif ?>
  <div class="grid2 mt" style="grid-template-columns:1.4fr 1fr;align-items:start">
    <form class="panel" method="post" action="/dealer/order" id="bulk"><?= csrf_field() ?><h3 style="margin-top:0"><?= t('bulk_order') ?></h3><p class="small mut">Dealer price (incl. GST). Enter quantity and place the order — billed on credit to your ledger.</p>
      <div style="max-height:520px;overflow:auto"><table class="cmp"><tr><th><?= t('model') ?></th><th>MRP</th><th>Dealer</th><th style="width:120px">Qty</th></tr>
      <?php foreach ($products as $p): $dp = Store::priceFor($p, $user); if ($dp === null) continue; ?><tr><td><?= e(tr($p, 'name')) ?></td><td class="mut"><s><?= money($p['mrp'] ?: $p['price']) ?></s></td><td><b><?= money($dp) ?></b></td><td><input class="f" type="number" min="0" name="qty[<?= $p['id'] ?>]" data-p="<?= $dp ?>" placeholder="0" style="padding:6px 10px"></td></tr><?php endforeach ?></table></div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px"><b><?= t('order_total') ?>: <span id="bulkTotal">₹0</span></b><button class="btn btn-g"><?= t('place_order') ?></button></div>
    </form>
    <div>
      <div class="panel"><div style="display:flex;justify-content:space-between;align-items:center"><h3 style="margin:0"><?= t('ledger') ?></h3><a class="btn btn-o btn-sm" href="/dealer/ledger.pdf">⬇ <?= t('ledger_pdf') ?></a></div>
        <table class="spec"><?php foreach ($ledger as $l): ?><tr><td><?= fmt_date($l['entry_date'], 'd M') ?><div class="small mut"><?= e(ucwords(str_replace('_', ' ', $l['type']))) ?> <?= e($l['ref']) ?></div></td><td style="text-align:right;color:<?= $l['amount'] < 0 ? 'var(--g700)' : 'inherit' ?>"><?= $l['amount'] < 0 ? '− ' . money(-$l['amount']) : money($l['amount']) ?></td></tr><?php endforeach ?><?php if (!$ledger): ?><tr><td class="mut">No entries yet.</td></tr><?php endif ?></table></div>
      <div class="panel mt"><h3 style="margin-top:0">🛡 Warranty registrations</h3>
        <?php foreach ($wr as $w): ?><div class="store"><div style="flex:1"><b><?= e($w['wr_no']) ?></b> · <?= e($w['customer_name']) ?><div class="small mut"><?= e($w['serial_no']) ?> · <?= fmt_date($w['created_at']) ?></div></div><span class="pill <?= ['verified' => 'p-ok', 'invalid' => 'p-no'][$w['status']] ?? 'p-wait' ?>"><?= e(ucfirst($w['status'])) ?></span></div><?php endforeach ?>
        <?php if (!$wr): ?><p class="small mut">Registrations from your installers appear here. Use the Jalon Android app to register warranty with the installation video.</p><?php endif ?></div>
    </div>
  </div>
</div></section>
<script>(function(){const f=document.getElementById('bulk');const up=()=>{let t=0;f.querySelectorAll('input[data-p]').forEach(i=>t+=(+i.value||0)*(+i.dataset.p));document.getElementById('bulkTotal').textContent='₹'+t.toLocaleString('en-IN');};f.addEventListener('input',up);})();</script>
