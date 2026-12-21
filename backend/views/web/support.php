<?php $labels = ['registered' => 'Complaint registered', 'remote_check' => 'Remote check by support', 'technician_assigned' => 'Technician assigned', 'resolved' => 'Resolved', 'closed' => 'Closed']; ?>
<section style="padding-top:36px"><div class="container">
  <div class="kicker"><?= t('support_kicker') ?></div><h1 class="h2" style="margin:10px 0 22px"><?= t('how_help') ?></h1>
  <div class="support-cards"><a href="#warranty">🛡<b><?= t('reg_warranty') ?></b><span class="small mut"><?= t('reg_warranty_d') ?></span></a><a href="#complaint">🔧<b><?= t('raise_complaint') ?></b><span class="small mut"><?= t('complaint_d') ?></span></a><a href="#downloads">📄<b><?= t('downloads') ?></b><span class="small mut"><?= t('downloads_d') ?></span></a><a href="tel:18005704555">☎<b><?= t('call_us') ?></b><span class="small mut"><?= t('toll_free') ?> <?= e(setting('toll_free')) ?></span></a></div>
  <div class="grid2 mt">
    <form class="panel form" id="warranty" method="post" action="/support/warranty" enctype="multipart/form-data"><?= csrf_field() ?><h3><?= t('register_product') ?></h3>
      <?php if (!$user): ?><p class="small mut"><?= t('login_to_register') ?> — <a href="/login?next=/support%23warranty"><?= t('login') ?></a></p><?php endif ?>
      <div class="two"><div><label><?= t('serial_number') ?></label><input class="f" name="serial_no" placeholder="JSE55-24-…" required></div><div><label><?= t('model') ?></label><select class="f" name="product_id"><?php foreach ($models as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['name_en']) ?></option><?php endforeach ?></select></div></div>
      <div class="two"><div><label><?= t('purchase_date') ?></label><input class="f" type="date" name="purchase_date" required></div><div><label><?= t('dealer') ?></label><input class="f" name="dealer" placeholder="Store name"></div></div>
      <div class="two"><div><label><?= t('name') ?></label><input class="f" name="customer_name" value="<?= e($user['name'] ?? '') ?>"></div><div><label><?= t('pincode') ?></label><input class="f" name="pincode" value="<?= e($user['pincode'] ?? '') ?>"></div></div>
      <label><?= t('address') ?></label><input class="f" name="address">
      <label>📷 <?= t('upload_bill') ?></label><input class="f" type="file" name="bill_photo" accept="image/*" required>
      <button class="btn btn-g btn-block mt" <?= $user ? '' : 'disabled' ?>><?= t('reg_warranty') ?></button>
      <p class="small mut"><?= t('installer_note') ?></p></form>
    <div>
      <form class="panel form" id="complaint" method="post" action="/support/complaint" enctype="multipart/form-data"><?= csrf_field() ?><h3><?= t('raise_complaint') ?></h3>
        <div class="two"><div><label><?= t('serial_number') ?></label><input class="f" name="serial_no" placeholder="JSE55-24-…"></div><div><label><?= t('mobile') ?></label><input class="f" name="mobile" required value="<?= e($user['mobile'] ?? '') ?>" placeholder="+91"></div></div>
        <div class="two"><div><label><?= t('problem') ?></label><select class="f" name="problem"><option>Battery not charging</option><option>Solar not charging</option><option>Display error code</option><option>No output / shutdown</option><option>Noise / heating</option><option>Other</option></select></div><div><label><?= t('error_code') ?></label><input class="f" name="error_code" placeholder="E-04"></div></div>
        <label><?= t('details') ?></label><textarea class="f" name="details" rows="2"></textarea>
        <div class="two"><div><label><?= t('photo_video') ?></label><input class="f" type="file" name="media"></div><div><label><?= t('visit_time') ?></label><input class="f" name="visit_slot" placeholder="Tomorrow 10 AM – 1 PM"></div></div>
        <input type="hidden" name="name" value="<?= e($user['name'] ?? '') ?>"><button class="btn btn-d btn-block mt"><?= t('submit_ticket') ?></button></form>
      <form class="panel mt" id="track" method="get" action="/support#track"><b><?= t('track_ticket') ?></b><div style="display:flex;gap:8px;margin-top:8px"><input class="f" name="ticket" placeholder="SR-0384" value="<?= e($_GET['ticket'] ?? '') ?>"><button class="btn btn-o"><?= t('track') ?></button></div>
        <?php if ($track): $ev = DB::all('SELECT * FROM complaint_events WHERE complaint_id = ? ORDER BY id', [$track['id']]); ?><p class="small"><b><?= e($track['ticket_no']) ?></b> · <?= e($labels[$track['status']]) ?><?= $track['technician_name'] ? ' · ' . e($track['technician_name']) : '' ?><?= $track['visit_at'] ? ' · Visit ' . fmt_date($track['visit_at'], 'd M, h:i A') : '' ?></p>
          <ul class="tl"><?php foreach ($ev as $x): ?><li class="done"><i>✓</i><div><?= e($x['note']) ?><div class="small mut"><?= fmt_date($x['created_at'], 'd M, H:i') ?></div></div></li><?php endforeach ?></ul>
        <?php elseif (!empty($_GET['ticket'])): ?><p class="small" style="color:var(--red)">Ticket not found</p><?php endif ?></form>
    </div>
  </div>
  <div class="panel mt" id="downloads"><h3><?= t('downloads') ?></h3><div class="grid4"><?php foreach ($downloads as $d): ?><div class="store"><span>📄</span><div style="flex:1"><b><?= e(I18n::lang() === 'hi' && $d['title_hi'] ? $d['title_hi'] : $d['title_en']) ?></b><div class="small mut"><?= e($d['subtitle']) ?></div></div><?= ($du = download_url($d)) ? '<a href="' . $du . '" target="_blank">⬇</a>' : '' ?></div><?php endforeach ?></div>
    <p class="small"><a href="/warranty-check">🔎 <?= t('check_warranty') ?></a></p></div>
</div></section>
