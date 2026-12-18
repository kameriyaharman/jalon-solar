<?php require_once __DIR__ . '/_wrrow.php';
$q = $_GET; $tabUrl = fn($t) => '/admin/queue?' . http_build_query(array_merge($q, ['tab' => $t, 'page' => 1]));
?>
<div class="tabs">
  <?php foreach (['pending' => 'Pending', 'verified' => 'Verified', 'invalid' => 'Invalid', 'resubmitted' => 'Resubmitted', 'all' => 'All'] as $k => $l): ?>
  <a class="<?= $tab === $k ? 'on' : '' ?>" href="<?= e($tabUrl($k)) ?>"><?= $l ?> (<?= (int)($k === 'all' ? $counts['total'] : $counts[$k]) ?>)</a>
  <?php endforeach ?>
</div>
<form class="filters" method="get"><input type="hidden" name="tab" value="<?= e($tab) ?>">
  <select class="f" name="dealer" onchange="this.form.submit()"><option value="">Dealer ▾</option><?php foreach ($dealers as $d): ?><option value="<?= $d['id'] ?>" <?= ($q['dealer'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['business_name']) ?></option><?php endforeach ?></select>
  <select class="f" name="product" onchange="this.form.submit()"><option value="">Product ▾</option><?php foreach ($products as $p): ?><option value="<?= $p['id'] ?>" <?= ($q['product'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= e($p['name_en']) ?></option><?php endforeach ?></select>
  <select class="f" name="source" onchange="this.form.submit()"><option value="">Source ▾</option><?php foreach (['installer' => 'Installer app', 'dealer' => 'Dealer app', 'customer' => 'Customer (bill)'] as $k => $l): ?><option value="<?= $k ?>" <?= ($q['source'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select>
  <input class="f" type="date" name="from" value="<?= e($q['from'] ?? '') ?>"> <input class="f" type="date" name="to" value="<?= e($q['to'] ?? '') ?>">
  <button class="btn sm">Filter</button><?php if (array_diff_key($q, ['tab' => 1])): ?><a class="btn sm" href="/admin/queue?tab=<?= e($tab) ?>">Clear</a><?php endif ?>
</form>
<div class="card" style="padding:0"><div class="tw"><table class="t">
<tr><th>WR no.</th><th>Submitted</th><th>Item · capacity · volt</th><th>S.N.</th><th>Dealer (pin)</th><th>Customer (pin)</th><th>Lang</th><th>Checklist</th><th>Video</th><th>S.N. check</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $w): ?>
<tr class="<?= $w['sn_check'] === 'duplicate' ? 'dup' : '' ?>">
  <td class="b"><?= e($w['wr_no']) ?></td><td class="small"><?= fmt_date($w['submitted_at'], 'd M H:i') ?></td>
  <td><?= e(preg_replace('/^Jalon /', '', $w['item_name'])) ?><div class="small mut"><?= e(trim($w['capacity'] . ' · ' . $w['volt'], ' ·')) ?></div></td>
  <td class="mono"><?= e($w['serial_no']) ?></td>
  <td><?= e(explode(',', (string)$w['dealer_name_place'])[0]) ?><div class="small mut"><?= e($w['dealer_pincode']) ?></div></td>
  <td><?= e($w['customer_name']) ?><div class="small mut"><?= e($w['customer_pincode']) ?></div></td>
  <td><?= lang_label($w['lang']) ?></td>
  <td><?= $w['source'] === 'customer' ? '<span class="small mut">Bill photo</span>' : check_count($w) . '/5 ✓' ?></td>
  <td><?= $w['video_duration_sec'] ? '▶ ' . duration_fmt((int)$w['video_duration_sec']) : '—' ?></td>
  <td><?= sn_pill($w['sn_check']) ?></td><td><?= status_pill($w) ?></td>
  <td><a class="btn sm <?= $w['status'] === 'pending' ? 'pri' : '' ?>" href="/admin/verify/<?= $w['id'] ?>"><?= $w['status'] === 'pending' ? 'Watch &amp; verify' : 'Open' ?></a></td>
</tr>
<?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="12" class="empty">Nothing here.</td></tr><?php endif ?>
</table></div></div>
<p class="small mut">S.N. check: "Valid" = S.N. Products → Model codes (S.N. master) ke kisi code se shuru hota hai. "Not in master" = S.N. kisi model code se match nahi hota. "Duplicate" = yeh S.N. pehle kisi aur naam par register hai (laal dikhegi).</p>
<?php if ($total > 50): ?><div class="pager"><?php for ($p = 1; $p <= ceil($total / 50); $p++): ?><?php if ($p == $page): ?><span><?= $p ?></span><?php else: ?><a href="<?= e('/admin/queue?' . http_build_query(array_merge($q, ['page' => $p]))) ?>"><?= $p ?></a><?php endif ?><?php endfor ?></div><?php endif ?>
