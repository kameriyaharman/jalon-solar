<?php $labels = ['registered' => 'Registered', 'remote_check' => 'Remote check', 'technician_assigned' => 'Technician assigned', 'resolved' => 'Resolved', 'closed' => 'Closed']; ?>
<div class="tabs"><a class="<?= $st === '' ? 'on' : '' ?>" href="/admin/complaints">All</a><?php foreach ($labels as $k => $l): ?><a class="<?= $st === $k ? 'on' : '' ?>" href="/admin/complaints?status=<?= $k ?>"><?= $l ?></a><?php endforeach ?></div>
<div class="grid <?= $sel ? 'g23' : '' ?>">
<div class="card" style="padding:0"><div class="tw"><table class="t"><tr><th>Ticket</th><th>Date</th><th>Customer</th><th>Product / S.N.</th><th>Problem</th><th>Warranty</th><th>Status</th></tr>
<?php foreach ($rows as $c): ?><tr style="cursor:pointer" onclick="location='/admin/complaints?id=<?= $c['id'] ?>'"><td class="b"><?= e($c['ticket_no']) ?></td><td class="small"><?= fmt_date($c['created_at'], 'd M H:i') ?></td><td><?= e($c['name']) ?><div class="small mut"><?= e($c['mobile']) ?></div></td><td><?= e($c['product_name']) ?><div class="small mono"><?= e($c['serial_no']) ?></div></td><td><?= e($c['problem']) ?> <?= $c['error_code'] ? '<span class="pill p-sent">' . e($c['error_code']) . '</span>' : '' ?></td><td><?= $c['under_warranty'] === null ? '—' : ($c['under_warranty'] ? '<span class="pill p-active">Yes</span>' : '<span class="pill p-expired">No</span>') ?></td><td><span class="pill p-<?= e($c['status']) ?>"><?= e($labels[$c['status']]) ?></span></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">No tickets.</td></tr><?php endif ?></table></div></div>
<?php if ($sel): ?>
<div class="card"><h3><?= e($sel['ticket_no']) ?> · <?= e($sel['problem']) ?></h3>
  <div class="small"><?= e($sel['details']) ?></div>
  <?php if ($wr): ?><div class="flash ok" style="margin-top:8px">Warranty <?= e($wr['wr_no']) ?> · <?= e(Warranty::validity($wr)['label']) ?> till <?= fmt_date($wr['warranty_end']) ?> · <a href="/admin/register?sn=<?= e(urlencode($wr['serial_no'])) ?>#hist">S.N. history</a></div><?php endif ?>
  <?php foreach (json_decode($sel['media'] ?? '[]', true) ?: [] as $m): ?><a href="<?= e(file_url($m)) ?>" target="_blank" class="btn sm">📎 <?= e(basename($m)) ?></a> <?php endforeach ?>
  <p class="small">Preferred visit: <?= e($sel['visit_slot'] ?: '—') ?><?= $sel['rating'] ? ' · Rating ' . str_repeat('★', (int)$sel['rating']) . ' ' . e($sel['feedback']) : '' ?></p>
  <form class="form" method="post" action="/admin/complaints/<?= $sel['id'] ?>"><?= csrf_field() ?><div class="grid g2">
    <div><label>Status</label><select class="f" name="status"><?php foreach ($labels as $k => $l): ?><option value="<?= $k ?>" <?= $sel['status'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
    <div><label>Visit time</label><input class="f" type="datetime-local" name="visit_at" value="<?= $sel['visit_at'] ? date('Y-m-d\TH:i', strtotime($sel['visit_at'])) : '' ?>"></div>
    <div><label>Technician</label><input class="f" name="technician_name" value="<?= e($sel['technician_name']) ?>"></div><div><label>Technician mobile</label><input class="f" name="technician_mobile" value="<?= e($sel['technician_mobile']) ?>"></div>
    <div><label>Visit report — issue</label><input class="f" name="report_issue" value="<?= e($sel['report_issue']) ?>"></div><div><label>Action</label><input class="f" name="report_action" value="<?= e($sel['report_action']) ?>"></div>
    <div><label>Parts</label><input class="f" name="report_parts" value="<?= e($sel['report_parts']) ?>"></div><div><label>Charge (₹)</label><input class="f" name="charge" value="<?= e($sel['charge']) ?>"></div></div>
    <label>Note for timeline</label><input class="f" name="note"><button class="btn pri sm" style="margin-top:8px">Update ticket</button></form>
  <ul class="timeline" style="margin-top:10px"><?php foreach ($events as $ev): ?><li><div><?= e($ev['note']) ?><div class="small mut"><?= fmt_date($ev['created_at'], 'd M H:i') ?></div></div></li><?php endforeach ?></ul>
</div>
<?php endif ?>
</div>
