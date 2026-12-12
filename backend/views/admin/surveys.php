<div class="card" style="padding:0"><div class="tw"><table class="t"><tr><th>Date</th><th>Customer</th><th>Address</th><th>Bill · roof</th><th>Need</th><th>Preferred</th><th>Status</th><th></th></tr>
<?php foreach ($surveys as $s): ?><tr><td class="small"><?= fmt_date($s['created_at'], 'd M') ?></td><td><?= e($s['name']) ?><div class="small mut"><?= e($s['mobile']) ?></div></td><td class="small"><?= e($s['address']) ?> <?= e($s['pincode']) ?></td><td class="small"><?= e($s['monthly_bill']) ?> · <?= e($s['roof_space']) ?> · <?= e($s['roof_type']) ?></td><td class="small"><?= e($s['need']) ?><?= $s['load_watts'] ? ' · ' . (int)$s['load_watts'] . ' W' : '' ?></td><td class="small"><?= e($s['preferred_slot']) ?></td>
<td><form method="post" action="/admin/surveys/<?= $s['id'] ?>/status" class="row"><?= csrf_field() ?><select class="f" name="status" onchange="this.form.submit()"><?php foreach (['new', 'scheduled', 'done', 'quoted', 'cancelled'] as $x): ?><option <?= $s['status'] === $x ? 'selected' : '' ?>><?= $x ?></option><?php endforeach ?></select></form></td>
<td><a class="btn sm" href="/admin/surveys?quote=<?= $s['id'] ?>#q">Quotation</a></td></tr><?php endforeach ?>
<?php if (!$surveys): ?><tr><td colspan="8" class="empty">No survey bookings yet.</td></tr><?php endif ?></table></div></div>

<div class="grid g2">
<form class="card form" id="q" method="post" action="/admin/quotations"><?= csrf_field() ?><h3>New quotation <?= $survey ? '— ' . e($survey['name']) : '' ?></h3>
  <input type="hidden" name="survey_id" value="<?= e($survey['id'] ?? '') ?>">
  <div class="grid g2"><div><label>Customer name</label><input class="f" name="customer_name" required value="<?= e($survey['name'] ?? '') ?>"></div><div><label>Mobile</label><input class="f" name="mobile" required value="<?= e($survey['mobile'] ?? '') ?>"></div></div>
  <?php foreach (['JSE 5.5 KW-24V', 'Battery 150Ah × 2 (if needed)', 'Solar panels 3 kW', 'Structure & wiring', 'Accessories (ACDB, DCDB, earthing)', 'Installation', ''] as $i => $it): ?>
  <div class="grid g2" style="grid-template-columns:3fr 1fr;margin-top:6px"><input class="f" name="item[]" value="<?= e($it) ?>" placeholder="Item"><input class="f" name="amount[]" type="number" placeholder="₹"></div><?php endforeach ?>
  <p class="small mut">Valid 15 days. Customer sees it in app + website account with Accept / Discuss.</p><button class="btn pri sm">Create quotation</button>
</form>
<div class="card"><h3>Quotations</h3><table class="t"><tr><th>No.</th><th>Customer</th><th>Total</th><th>Valid till</th><th>Status</th></tr>
<?php foreach ($quotes as $q): ?><tr><td class="b"><?= e($q['qt_no']) ?></td><td><?= e($q['customer_name']) ?><div class="small mut"><?= e($q['mobile']) ?></div></td><td><?= money($q['total']) ?></td><td><?= fmt_date($q['valid_until'], 'd M') ?></td><td><span class="pill p-<?= e($q['status']) ?>"><?= e($q['status']) ?></span><?= $q['note'] ? '<div class="small">' . e($q['note']) . '</div>' : '' ?></td></tr><?php endforeach ?></table></div>
</div>
