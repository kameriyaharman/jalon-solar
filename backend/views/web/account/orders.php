<?php $steps = ['placed' => t('order_placed_s'), 'packed' => t('packed'), 'shipped' => t('shipped'), 'out_for_delivery' => t('out_for_delivery'), 'delivered' => t('delivered')]; ?>
<div class="container acct"><?php partial('web/account/_nav', ['user' => $user]) ?>
<div><h1 class="h2" style="font-size:28px"><?= t('my_orders') ?></h1>
<?php if (!$orders): ?><div class="panel center"><p class="mut">No orders yet.</p><a class="btn btn-g" href="/inverters"><?= t('shop_inverters') ?></a></div><?php else: ?>
<div class="grid2" style="grid-template-columns:1fr 1.2fr;align-items:start">
  <div class="panel"><?php foreach ($orders as $o): ?><a class="store" href="?id=<?= $o['id'] ?>" style="<?= $sel && $sel['id'] == $o['id'] ? 'background:var(--g50);border-radius:12px' : '' ?>;color:inherit"><div style="flex:1"><b><?= e($o['order_no']) ?></b><div class="small mut"><?= e(mb_strimwidth((string)$o['summary'], 0, 60, '…')) ?></div><div class="small mut"><?= fmt_date($o['created_at']) ?></div></div><div style="text-align:right"><b><?= money($o['total']) ?></b><div><span class="pill <?= $o['status'] === 'delivered' ? 'p-ok' : ($o['status'] === 'cancelled' ? 'p-no' : 'p-wait') ?>"><?= e($steps[$o['status']] ?? $o['status']) ?></span></div></div></a><?php endforeach ?></div>
  <?php if ($sel): $reached = array_search($sel['status'], array_keys($steps)); ?>
  <div class="panel"><h3 style="margin-top:0"><?= t('track_order') ?> · <?= e($sel['order_no']) ?></h3>
    <?php if ($sel['awb']): ?><p class="small">AWB <?= e($sel['awb']) ?><?= $sel['expected_delivery'] ? ' · Expected ' . fmt_date($sel['expected_delivery']) : '' ?></p><?php endif ?>
    <ul class="tl"><?php $i = 0; foreach ($steps as $k => $lbl): $ev = array_values(array_filter($sel['events'], fn($x) => $x['status'] === $k)); ?><li class="<?= $reached !== false && $i < $reached ? 'done' : ($i === $reached ? 'done cur' : '') ?>"><i><?= $reached !== false && $i <= $reached ? '✓' : '' ?></i><div><b><?= e($lbl) ?></b><?= $ev ? '<div class="small mut">' . fmt_date($ev[0]['created_at'], 'd M, h:i A') . '</div>' : '' ?></div></li><?php $i++; endforeach ?></ul>
    <table class="spec"><?php foreach ($sel['items'] as $it): ?><tr><td><?= e($it['name']) ?> × <?= (int)$it['qty'] ?></td><td style="text-align:right"><?= money($it['line_total']) ?></td></tr><?php endforeach ?><tr><td><?= t('delivery') ?></td><td style="text-align:right"><?= $sel['delivery_charge'] > 0 ? money($sel['delivery_charge']) : t('free') ?></td></tr><tr><td><b><?= t('order_total') ?></b></td><td style="text-align:right"><b><?= money($sel['total']) ?></b></td></tr></table>
    <p class="small mut"><?= e($sel['ship_name']) ?> · <?= e($sel['ship_address']) ?> <?= e($sel['ship_pincode']) ?> · <?= e(strtoupper($sel['payment_method'])) ?> (<?= e($sel['payment_status']) ?>)</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <?php if ($sel['invoice_no']): ?><a class="btn btn-o btn-sm" href="/invoice/<?= e($sel['order_no']) ?>" target="_blank">📄 <?= t('tax_invoice') ?></a><?php endif ?>
      <?php if ($sel['payment_status'] !== 'paid' && $sel['payment_method'] !== 'cod' && setting('razorpay_key_id')): ?><a class="btn btn-g btn-sm" href="/pay/<?= e($sel['order_no']) ?>"><?= t('pay') ?></a><?php endif ?>
    </div>
    <form class="form mt" method="post" action="/account/orders/<?= $sel['id'] ?>/installation"><?= csrf_field() ?><label>🛠 <?= t('book_slot') ?></label><div style="display:flex;gap:8px"><input class="f" name="slot" value="<?= e($sel['installation_slot']) ?>" placeholder="16 Dec · 10 AM – 1 PM" required><button class="btn btn-d btn-sm"><?= t('installation') ?></button></div></form>
  </div><?php endif ?>
</div><?php endif ?>
</div></div>
