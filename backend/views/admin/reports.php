<?php $r = fn($t, $d, $type, $extra = '') => '<div class="card"><h3>' . $t . '</h3><p class="small mut">' . $d . '</p><div class="row">' . $extra . '<a class="btn sm" href="/admin/reports/' . $type . '?format=xlsx">⬇ Excel</a><a class="btn sm" href="/admin/reports/' . $type . '?format=pdf">⬇ PDF</a></div></div>'; ?>
<div class="grid g3">
  <?= $r('Month-wise registrations', 'Registered, verified, invalid, pending', 'monthly') ?>
  <?= $r('Dealer-wise report', 'Dealer / installer performance, invalid %', 'dealers') ?>
  <?= $r('Product-wise report', 'Item · capacity · volt wise installs', 'products') ?>
  <?= $r('Invalid reasons', 'Kaaran-wise count, trend', 'reasons') ?>
  <div class="card"><h3>Expiring warranties</h3><p class="small mut">Agle 30 / 60 / 90 din — renewal / AMC calling</p><div class="row"><?php foreach ([30, 60, 90] as $d): ?><a class="btn sm" href="/admin/reports/expiring?days=<?= $d ?>">⬇ <?= $d ?> days</a><?php endforeach ?><a class="btn sm" href="/admin/reports/expiring?days=90&format=pdf">⬇ PDF</a></div></div>
  <?= $r('WhatsApp delivery log', 'Sent, delivered, read, failed', 'whatsapp') ?>
</div>
<div class="grid g2">
  <div class="card"><h3>Users &amp; roles</h3><table class="t"><tr><th>Role</th><th>Kya kar sakta hai</th><th>Users</th></tr>
    <?php $cnt = array_column($roles, 'c', 'role'); foreach (['admin' => ['Admin (head office)', 'Sab kuch, settings, templates'], 'verifier' => ['Verifier', 'Video dekhna, OK / Invalid'], 'dealer' => ['Dealer (app)', 'Form bharna, apni list, video upload, orders, ledger'], 'installer' => ['Installer (app)', 'Form + checklist + video, apni list'], 'customer' => ['Customer', 'Shop, devices, warranty card, complaints']] as $k => [$l, $d]): ?>
    <tr><td class="b"><?= $l ?></td><td><?= $d ?></td><td><?= (int)($cnt[$k] ?? 0) ?></td></tr><?php endforeach ?></table>
    <a class="btn sm" href="/admin/settings#staff" style="margin-top:8px">Manage head office logins</a></div>
  <div class="card"><div class="row sb"><h3>WhatsApp log — today</h3><a class="small" href="/admin/whatsapp">All →</a></div>
    <?php foreach ($waToday as $w): ?><div class="chk"><span><?= fmt_date($w['created_at'], 'H:i') ?> · <?= e($w['to_name']) ?> · <?= e(ucfirst((string)$w['tkey'])) ?> · <?= e($w['lang']) ?></span><span class="pill p-<?= e($w['status']) ?>"><?= e($w['status']) ?></span></div><?php endforeach ?>
    <?php if (!$waToday): ?><div class="small mut">No messages today.</div><?php endif ?></div>
</div>
