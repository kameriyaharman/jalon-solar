<section style="padding-top:40px"><div class="container" style="max-width:720px">
  <div class="kicker"><?= t('warranty_check') ?></div><h1 class="h2" style="margin:10px 0 18px"><?= t('check_warranty') ?></h1>
  <form method="get" style="display:flex;gap:10px"><input class="f" name="sn" value="<?= e($sn) ?>" placeholder="<?= t('serial_number') ?> — JSE55-24-…" required><button class="btn btn-g"><?= t('check') ?></button></form>
  <?php if ($sn && !$wr): ?><div class="flash err"><?= t('not_found') ?></div><?php endif ?>
  <?php if ($wr): $v = Warranty::validity($wr); ?>
  <div class="wcard mt"><b class="wbrand">JALON SOLAR ENERGY INDIA CO.</b><small><?= t('digital_card') ?></small><h3><?= e($wr['item_name']) ?> <?= e($wr['capacity']) ?> · <?= e($wr['volt']) ?></h3><div>SN <?= e($wr['serial_no']) ?></div>
    <div style="display:flex;justify-content:space-between;margin-top:16px;flex-wrap:wrap;gap:10px"><div><small><?= t('customer') ?></small><div><b><?= e(mb_substr($wr['customer_name'], 0, 1)) ?>*****</b></div></div><div><small><?= t('valid_till') ?></small><div><b><?= $wr['warranty_end'] ? fmt_date($wr['warranty_end']) : '—' ?></b></div></div><div><small>STATUS</small><div><b><?= e($v['label']) ?></b></div></div></div></div>
  <?php if ($wr['status'] === 'pending'): ?><p class="small mut">Registration <?= e($wr['wr_no']) ?> is waiting for verification by Jalon head office.</p><?php endif ?>
  <?php endif ?>
</div></section>
