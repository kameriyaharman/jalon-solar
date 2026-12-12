<?php require_once __DIR__ . '/_wrrow.php';
$total = (int)$s['total']; $ver = (int)$s['verified']; $inv = (int)$s['invalid'];
$days = (int)date('t'); $map = array_column($daily, 'c', 'd'); $max = max(1, ...array_values($map ?: [1]));
$rmax = max(1, ...array_map(fn($r) => (int)$r['c'], $reasons ?: [['c' => 1]]));
?>
<div class="grid g5">
  <div class="kpi"><div class="l">Registrations — <?= date('M') ?></div><div class="v"><?= $total ?></div><div class="s">this month</div></div>
  <div class="kpi ok"><div class="l">Verified OK</div><div class="v"><?= $ver ?></div><div class="s"><?= $total ? round($ver / $total * 100) : 0 ?>%</div></div>
  <div class="kpi bad"><div class="l">Invalid</div><div class="v"><?= $inv ?></div><div class="s"><?= $total ? round($inv / $total * 100) : 0 ?>% · resubmit allowed</div></div>
  <div class="kpi warn"><div class="l">Pending video check</div><div class="v"><?= $pendingAll ?></div><div class="s">oldest <?= $oldest ? time_ago($oldest) : '—' ?></div></div>
  <div class="kpi info"><div class="l">WhatsApp sent</div><div class="v"><?= $wa ?></div><div class="s">Hindi + English<?= WhatsApp::configured() ? '' : ' · API not connected' ?></div></div>
</div>
<div class="grid g32" style="margin-top:16px">
  <div class="card"><h3>Daily registrations — <?= date('F') ?></h3>
    <div class="bars"><?php for ($d = 1; $d <= $days; $d++): $c = (int)($map[$d] ?? 0); ?><div class="bar" title="<?= $d ?> <?= date('M') ?>: <?= $c ?>" style="height:<?= max(2, round($c / $max * 100)) ?>%;<?= $d > (int)date('j') ? 'background:#e6eee8' : '' ?>"><?php if ($d % 3 === 1): ?><span><?= $d ?></span><?php endif ?></div><?php endfor ?></div>
  </div>
  <div class="card"><h3>Invalid reasons (<?= date('M') ?>)</h3>
    <?php if (!$reasons): ?><div class="empty">No invalid registrations this month 🎉</div><?php endif ?>
    <?php foreach ($reasons as $r): ?><div class="hbar"><div class="lbl"><?= e($r['r']) ?></div><div class="track"><div class="fill" style="width:<?= round($r['c'] / $rmax * 100) ?>%"></div></div><b><?= (int)$r['c'] ?></b></div><?php endforeach ?>
  </div>
</div>
<div class="card"><div class="row sb"><h3>Waiting for verification <small>(oldest first)</small></h3><a class="btn sm" href="/admin/queue">Open queue →</a></div>
  <div class="tw"><table class="t"><tr><th>WR no.</th><th>Item</th><th>S.N.</th><th>Dealer</th><th>Customer</th><th>Checklist</th><th>Video</th><th>Waiting</th><th></th></tr>
  <?php foreach ($queue as $w): ?><tr class="<?= $w['sn_check'] === 'duplicate' ? 'dup' : '' ?>">
    <td class="b"><?= e($w['wr_no']) ?></td><td><?= e(trim($w['capacity'] . ' · ' . $w['volt'], ' ·')) ?></td><td class="mono"><?= e(sn_short($w['serial_no'])) ?></td>
    <td><?= e($w['dealer_name_place']) ?></td><td><?= e($w['customer_name']) ?></td>
    <td><?= $w['source'] === 'customer' ? '<span class="mut small">bill</span>' : check_count($w) . '/5 ✓' ?></td><td><?= $w['video_duration_sec'] ? '▶ ' . duration_fmt((int)$w['video_duration_sec']) : '—' ?></td>
    <td><?= time_ago($w['submitted_at']) ?></td><td><a class="btn sm pri" href="/admin/verify/<?= $w['id'] ?>">Watch &amp; verify</a></td></tr>
  <?php endforeach ?>
  <?php if (!$queue): ?><tr><td colspan="9" class="empty">Queue is empty — all registrations are checked ✓</td></tr><?php endif ?>
  </table></div>
</div>
