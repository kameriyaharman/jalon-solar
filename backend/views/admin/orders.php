<div class="tabs"><?php foreach (['' => 'All', 'placed' => 'New', 'packed' => 'Packed', 'shipped' => 'Shipped', 'out_for_delivery' => 'Out for delivery', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $k => $l): ?><a class="<?= $st === $k ? 'on' : '' ?>" href="/admin/orders?status=<?= $k ?>"><?= $l ?></a><?php endforeach ?></div>
<div class="grid <?= $sel ? 'g23' : '' ?>">
<div class="card" style="padding:0"><div class="tw"><table class="t"><tr><th>Order</th><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th></tr>
<?php foreach ($rows as $o): ?><tr style="cursor:pointer" onclick="location='/admin/orders?id=<?= $o['id'] ?>&status=<?= e($st) ?>'"><td class="b"><?= e($o['order_no']) ?><?= $o['is_dealer_order'] ? ' <span class="pill p-sent">dealer</span>' : '' ?></td><td class="small"><?= fmt_date($o['created_at'], 'd M H:i') ?></td><td><?= e($o['ship_name']) ?><div class="small mut"><?= e($o['ship_pincode']) ?></div></td><td><?= (int)$o['items'] ?></td><td><?= money($o['total']) ?></td><td><?= e(strtoupper($o['payment_method'])) ?> · <span class="pill p-<?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td><td><span class="pill p-<?= e($o['status']) ?>"><?= e(str_replace('_', ' ', $o['status'])) ?></span></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">No orders yet.</td></tr><?php endif ?></table></div></div>
<?php if ($sel): ?>
<div class="card"><div class="row sb"><h3><?= e($sel['order_no']) ?></h3><?php if ($sel['invoice_no']): ?><a class="btn sm" target="_blank" href="/invoice/<?= e($sel['order_no']) ?>">🧾 Invoice <?= e($sel['invoice_no']) ?></a><?php endif ?></div>
  <div class="small"><?= e($sel['ship_name']) ?> · <?= e($sel['ship_mobile']) ?><br><?= e($sel['ship_address']) ?> — <?= e($sel['ship_pincode']) ?><?= $sel['gstin'] ? '<br>GSTIN ' . e($sel['gstin']) : '' ?></div>
  <table class="t" style="margin-top:10px"><?php foreach ($sel['items'] as $i): ?><tr><td><?= e($i['name']) ?> × <?= (int)$i['qty'] ?></td><td style="text-align:right"><?= money($i['line_total']) ?></td></tr><?php endforeach ?>
    <tr><td>Delivery</td><td style="text-align:right"><?= money($sel['delivery_charge']) ?></td></tr><tr><td class="b">Total (GST incl.)</td><td class="b" style="text-align:right"><?= money($sel['total']) ?></td></tr></table>
  <?php if ($sel['installation_slot']): ?><p class="small">🛠 Installation: <?= e($sel['installation_slot']) ?></p><?php endif ?>
  <form class="form" method="post" action="/admin/orders/<?= $sel['id'] ?>"><?= csrf_field() ?><div class="grid g3">
    <div><label>Status</label><select class="f" name="status"><?php foreach (['placed', 'packed', 'shipped', 'out_for_delivery', 'delivered', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= $sel['status'] === $s ? 'selected' : '' ?>><?= str_replace('_', ' ', $s) ?></option><?php endforeach ?></select></div>
    <div><label>Payment</label><select class="f" name="payment_status"><?php foreach (['pending', 'paid', 'failed', 'refunded'] as $s): ?><option <?= $sel['payment_status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select></div>
    <div><label>AWB / tracking</label><input class="f" name="awb" value="<?= e($sel['awb']) ?>"></div></div><button class="btn pri sm" style="margin-top:8px">Update</button></form>
  <ul class="timeline" style="margin-top:10px"><?php foreach ($sel['events'] as $ev): ?><li><div><?= e($ev['note'] ?: $ev['status']) ?><div class="small mut"><?= fmt_date($ev['created_at'], 'd M H:i') ?></div></div></li><?php endforeach ?></ul>
</div>
<?php endif ?>
</div>
