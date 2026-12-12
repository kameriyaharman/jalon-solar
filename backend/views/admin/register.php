<?php require_once __DIR__ . '/_wrrow.php'; $q = $_GET; ?>
<form class="filters" method="get">
  <input class="f" name="q" placeholder="S.N., customer, mobile, WR no…" value="<?= e($q['q'] ?? '') ?>" style="width:260px">
  <select class="f" name="validity"><option value="">All status</option><?php foreach (['active' => 'Active', 'expiring' => 'Expiring (30 days)', 'expired' => 'Expired'] as $k => $l): ?><option value="<?= $k ?>" <?= ($q['validity'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select>
  <select class="f" name="dealer"><option value="">All dealers</option><?php foreach ($dealers as $d): ?><option value="<?= $d['id'] ?>" <?= ($q['dealer'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['business_name']) ?></option><?php endforeach ?></select>
  <button class="btn sm">Search</button> <span class="small mut"><?= $total ?> verified warranties</span>
</form>
<div class="card" style="padding:0"><div class="tw"><table class="t">
<tr><th>WR no.</th><th>S.N.</th><th>Item</th><th>Customer · WhatsApp</th><th>Dealer</th><th>From</th><th>Till</th><th>Status</th></tr>
<?php foreach ($rows as $w): ?><tr style="cursor:pointer" onclick="location='<?= e('/admin/register?' . http_build_query(array_merge($q, ['sn' => $w['serial_no']]))) ?>#hist'">
  <td class="b"><?= e($w['wr_no']) ?></td><td class="mono"><?= e(sn_short($w['serial_no'])) ?></td><td><?= e(trim($w['capacity'] . ' · ' . $w['volt'], ' ·')) ?></td>
  <td><?= e($w['customer_name']) ?> · <?= e(mask_mobile($w['customer_whatsapp'])) ?></td><td><?= e(explode(',', (string)$w['dealer_name_place'])[0]) ?></td>
  <td><?= fmt_date($w['warranty_start'], 'd M y') ?></td><td><?= fmt_date($w['warranty_end'], 'd M y') ?></td><td><?= status_pill($w) ?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="8" class="empty">No warranties found.</td></tr><?php endif ?>
</table></div></div>
<?php if ($total > 50): ?><div class="pager"><?php for ($p = 1; $p <= ceil($total / 50); $p++): ?><a href="<?= e('/admin/register?' . http_build_query(array_merge($q, ['page' => $p]))) ?>"><?= $p ?></a><?php endfor ?></div><?php endif ?>

<?php if ($sel): ?>
<div class="grid g3" id="hist" style="margin-top:16px">
  <div class="card"><h3>S.N. <?= e($sel['serial_no']) ?> — history</h3><ul class="timeline">
    <?php foreach ($history as $h): ?><li class="<?= $h['event'] === 'invalid' ? 'bad' : '' ?>"><div><b><?= e(ucfirst(str_replace('_', ' ', $h['event']))) ?></b> <?= e($h['note']) ?><div class="small mut"><?= fmt_date($h['created_at'], 'd M Y H:i') ?></div></div></li><?php endforeach ?>
    <?php if (!$history): ?><li><?= $serial ? 'In serial master' : 'No history' ?></li><?php endif ?>
  </ul></div>
  <div class="card"><h3>Customer</h3>
    <div class="b"><?= e($sel['customer_name']) ?></div><div class="small"><?= e(trim($sel['customer_address'] . ' — ' . $sel['customer_pincode'], ' —')) ?></div>
    <div class="small" style="margin:6px 0">💬 <?= e($sel['customer_whatsapp']) ?> · <?= lang_label($sel['lang']) ?></div>
    <div class="small mut">Products: <?= e(implode(', ', array_map(fn($p) => trim($p['item_name'] . ' ' . $p['capacity']), $custProducts)) ?: '—') ?></div>
    <?php if ($sel['status'] === 'verified'): ?><div class="row" style="margin-top:12px"><form method="post" action="/admin/register/<?= $sel['id'] ?>/resend"><?= csrf_field() ?><button class="btn sm">💬 Resend card</button></form><a class="btn sm" target="_blank" href="/admin/card/<?= $sel['id'] ?>">⬇ PDF</a><a class="btn sm" href="/admin/verify/<?= $sel['id'] ?>">Open</a></div><?php endif ?>
  </div>
  <div class="card"><h3>Service / claims</h3>
    <p class="small mut">Warranty claim aane par yahan S.N. se seedha warranty status dikhega — app ki complaint yahin link hogi.</p>
    <?php foreach ($complaints as $c): ?><div class="chk"><a href="/admin/complaints?id=<?= $c['id'] ?>"><?= e($c['ticket_no']) ?></a><span><?= e(ucfirst(str_replace('_', ' ', $c['status']))) ?> · <?= $c['charge'] !== null ? money($c['charge']) : '—' ?><?= $c['under_warranty'] ? ' (warranty)' : '' ?></span></div><?php endforeach ?>
    <?php if (!$complaints): ?><div class="small mut">No complaints for this S.N.</div><?php endif ?>
  </div>
</div>
<?php endif ?>
