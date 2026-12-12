<?php if (!WhatsApp::configured()): ?><div class="flash err">WhatsApp Business API is not connected yet. Every message is still written here (status “not configured”). Add the token and phone number ID in <a href="/admin/settings#whatsapp">Settings</a> to start sending.</div><?php endif ?>
<div class="grid g5">
  <div class="kpi"><div class="l">This month</div><div class="v"><?= (int)$stats['total'] ?></div></div>
  <div class="kpi info"><div class="l">Sent</div><div class="v"><?= (int)$stats['sent'] ?></div></div>
  <div class="kpi ok"><div class="l">Delivered</div><div class="v"><?= (int)$stats['delivered'] ?></div></div>
  <div class="kpi ok"><div class="l">Read</div><div class="v"><?= (int)$stats['readc'] ?></div></div>
  <div class="kpi bad"><div class="l">Failed</div><div class="v"><?= (int)$stats['failed'] ?></div><div class="s"><?= (int)$stats['nc'] ?> not configured</div></div>
</div>
<form class="filters" method="get" style="margin-top:14px">
  <input class="f" name="q" placeholder="Number or name" value="<?= e($_GET['q'] ?? '') ?>">
  <select class="f" name="status"><option value="">All status</option><?php foreach (['sent', 'delivered', 'read', 'failed', 'not_configured'] as $s): ?><option <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach ?></select>
  <input class="f" type="date" name="date" value="<?= e($_GET['date'] ?? '') ?>"><button class="btn sm">Filter</button>
</form>
<div class="card" style="padding:0"><div class="tw"><table class="t"><tr><th>Time</th><th>To</th><th>Type</th><th>WR</th><th>Message</th><th>Lang</th><th>Status</th></tr>
<?php foreach ($rows as $r): ?><tr><td class="small"><?= fmt_date($r['created_at'], 'd M H:i') ?></td><td><?= e($r['to_name']) ?><div class="small mut"><?= e(mask_mobile($r['to_number'])) ?></div></td><td><?= e($r['recipient_type']) ?></td>
<td><?= $r['wr_id'] ? '<a href="/admin/verify/' . (int)$r['wr_id'] . '">' . e($r['wr_no']) . '</a>' : '—' ?></td>
<td><details><summary class="small"><?= e($r['tkey']) ?> — <?= e(mb_substr(str_replace("\n", ' ', (string)$r['body']), 0, 60)) ?>…</summary><div class="wa" style="margin-top:6px"><?= e($r['body']) ?></div><?php if ($r['media_url']): ?><a class="small" href="<?= e($r['media_url']) ?>" target="_blank">📄 attachment</a><?php endif ?></details></td>
<td><?= e($r['lang']) ?></td><td><span class="pill p-<?= e($r['status']) ?>"><?= ['read' => '✓✓ read', 'delivered' => '✓✓ delivered', 'sent' => '✓ sent'][$r['status']] ?? e($r['status']) ?></span><?php if ($r['error']): ?><div class="small" style="color:var(--red)"><?= e($r['error']) ?></div><?php endif ?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty">No messages yet.</td></tr><?php endif ?></table></div></div>
