<?php require_once __DIR__ . '/_wrrow.php';
$marks = $wr['video_timestamps'] ? json_decode($wr['video_timestamps'], true) : [];
$hasVideo = (bool)$wr['video_path'];
$pending = $wr['status'] === 'pending';
$needWatch = $hasVideo && $pending;
$end = date('Y-m-d', strtotime($start . ' +' . (int)$wr['warranty_months'] . ' months'));
?>
<div class="row sb" style="margin-bottom:12px">
  <div class="row"><?= status_pill($wr) ?> <?= sn_pill($wr['sn_check']) ?> <span class="small mut">Submitted <?= fmt_date($wr['submitted_at'], 'd M Y, H:i') ?> · <?= e(ucfirst($wr['source'])) ?> app<?= $wr['installer_name'] ? ' · ' . e($wr['installer_name']) : '' ?><?= $wr['is_resubmission'] ? ' · resubmission #' . (int)$wr['resubmit_count'] : '' ?></span></div>
  <div class="row"><?php if ($prev): ?><a class="btn sm" href="/admin/verify/<?= $prev ?>">‹ Prev</a><?php endif ?><?php if ($next): ?><a class="btn sm" href="/admin/verify/<?= $next ?>">Next ›</a><?php endif ?></div>
</div>
<?php if ($lookup['check'] === 'duplicate'): ?><div class="flash err">⚠ Duplicate S.N. — already registered as <?= e($lookup['existing']['wr_no']) ?> (<?= e($lookup['existing']['status']) ?>). Check before verifying.</div><?php endif ?>
<?php if ($lookup['check'] === 'not_in_master'): ?><div class="flash err">⚠ This S.N. does not start with any code in Products → Model codes (S.N. master).</div><?php endif ?>

<div class="grid g32">
  <div>
    <?php if ($hasVideo): ?>
    <div class="video-box"><video id="vid" controls preload="metadata" playsinline src="<?= e(file_url($wr['video_path'])) ?>"></video></div>
    <div class="row sb small mut" style="margin-top:6px"><span id="watchTxt"><?= $needWatch ? 'Video poora dekhein — buttons phir active honge' : 'Video' ?></span><span><?= e($wr['video_original_name']) ?> · <?= duration_fmt((int)$wr['video_duration_sec']) ?> · <?= round(($wr['video_size'] ?? 0) / 1048576) ?> MB</span></div>
    <div class="watch"><div id="watchBar"></div></div>
    <div class="marks" id="marks"></div>
    <div class="row wrapflex" style="margin-top:8px"><span class="small mut">Mark at current time:</span>
      <?php foreach (['S.N. sticker', 'ACDB box', 'DCDB box', 'Protector + battery DC MCB', 'Earthing kit', 'Full setup on'] as $l): ?><button type="button" class="btn sm" data-mark="<?= e($l) ?>">+ <?= e($l) ?></button><?php endforeach ?>
    </div>
    <p class="small mut">Installer video me jo dikhata hai, admin uske timestamp mark kar sakta hai. Mark par click karke wahan jump karein.</p>
    <?php elseif ($wr['bill_photo']): ?>
    <div class="card"><h3>Bill photo (customer self-registration)</h3><a href="<?= e(file_url($wr['bill_photo'])) ?>" target="_blank"><img src="<?= e(file_url($wr['bill_photo'])) ?>" style="max-width:100%;border-radius:10px"></a>
      <div class="kv" style="margin-top:10px"><div class="k">Purchase date</div><div class="v"><?= fmt_date($wr['purchase_date']) ?></div></div></div>
    <?php else: ?><div class="card empty">No video attached (demo entry).</div><?php endif ?>

    <div class="card" style="margin-top:16px"><h3>S.N. history</h3><ul class="timeline">
      <?php foreach ($history as $h): ?><li class="<?= in_array($h['event'], ['invalid', 'sn_warning'], true) ? 'bad' : '' ?>"><div><b><?= e(ucfirst(str_replace('_', ' ', $h['event']))) ?></b> — <?= e($h['note']) ?><div class="small mut"><?= fmt_date($h['created_at'], 'd M Y H:i') ?><?= $h['uname'] ? ' · ' . e($h['uname']) : '' ?></div></div></li><?php endforeach ?>
    </ul>
    <?php if ($others): ?><p class="small"><b>Other registrations of this S.N.:</b> <?php foreach ($others as $o): ?><a href="/admin/verify/<?= $o['id'] ?>"><?= e($o['wr_no']) ?></a> (<?= e($o['status']) ?>, <?= e($o['customer_name']) ?>) <?php endforeach ?></p><?php endif ?>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="sec-t" style="margin-top:0">Product</div>
      <div class="kv"><div class="k">Item</div><div class="v"><?= e($wr['item_name']) ?></div><div class="k">Capacity · Volt</div><div class="v"><?= e(trim($wr['capacity'] . ' · ' . $wr['volt'], ' ·')) ?></div>
        <div class="k">S.N.</div><div class="v mono"><?= e($wr['serial_no']) ?> <?= $lookup['in_master'] ? '<span style="color:var(--g600)">✓ master</span>' : '<span style="color:var(--red)">✕ master</span>' ?></div><div class="k">Warranty</div><div class="v"><?= (int)$wr['warranty_months'] ?> months</div></div>
      <div class="sec-t">Dealer</div>
      <div class="kv"><div class="k">Name · place</div><div class="v"><?= e($wr['dealer_name_place'] ?: '—') ?></div><div class="k">Pin · WhatsApp</div><div class="v"><?= e($wr['dealer_pincode']) ?> · <?= e(mask_mobile($wr['dealer_whatsapp'])) ?></div></div>
      <div class="sec-t">Customer</div>
      <div class="kv"><div class="k">Name</div><div class="v"><?= e($wr['customer_name']) ?></div><div class="k">Address</div><div class="v"><?= e(trim($wr['customer_address'] . ', ' . $wr['customer_pincode'], ', ')) ?></div>
        <div class="k">WhatsApp</div><div class="v"><?= e($wr['customer_whatsapp']) ?> · <?= lang_label($wr['lang']) ?></div></div>
    </div>
    <?php if ($wr['source'] !== 'customer' && Warranty::isSolarDrive((string)$wr['serial_no'])): ?>
    <div class="card"><h3>Mandatory checklist (installer)</h3><p class="small mut">Solar drive (JSESD) — checklist lagu nahi hota.</p></div>
    <?php elseif ($wr['source'] !== 'customer'): ?>
    <div class="card"><h3>Mandatory checklist (installer)</h3>
      <?php foreach (Warranty::CHECKS as $k => [$en, $hi]): ?><div class="chk"><span><?= e($hi) ?> <span class="mut small">/ <?= e($en) ?></span></span><span class="pill <?= $wr[$k] ? 'p-verified' : 'p-invalid' ?>"><?= $wr[$k] ? 'Yes' : 'No' ?></span></div><?php endforeach ?>
    </div>
    <?php endif ?>

    <?php if ($pending): ?>
    <div class="decision"><b>Your decision</b><div class="small mut" id="decHint"><?= $needWatch ? 'Video poora dekhne ke baad buttons active hote hain' : 'Check the details and decide' ?></div>
      <div class="btns"><button class="btn pri lg" id="btnOk" data-open="mOk" <?= $needWatch ? 'disabled' : '' ?>>✓ Warranty Verify OK</button><button class="btn red lg" id="btnNo" data-open="mNo" <?= $needWatch ? 'disabled' : '' ?>>✕ Invalid (No)</button></div>
    </div>
    <?php else: ?>
    <div class="card"><h3>Decision</h3>
      <div class="kv"><div class="k">Status</div><div class="v"><?= status_pill($wr) ?></div><div class="k">By</div><div class="v"><?= e($wr['verifier_name'] ?: '—') ?> · <?= fmt_date($wr['decided_at'], 'd M Y H:i') ?></div>
      <?php if ($wr['status'] === 'verified'): ?><div class="k">Warranty</div><div class="v"><?= fmt_date($wr['warranty_start']) ?> → <?= fmt_date($wr['warranty_end']) ?></div><?php endif ?>
      <?php if ($wr['status'] === 'invalid'): ?><div class="k">Reason</div><div class="v"><?= e($wr['invalid_reason_en']) ?></div><div class="k">Resubmit</div><div class="v"><?= $wr['resubmit_allowed'] ? 'Allowed' : 'Not allowed' ?></div><?php endif ?></div>
      <?php if ($wr['status'] === 'verified'): ?><div class="row" style="margin-top:12px"><a class="btn sm" target="_blank" href="/admin/card/<?= $wr['id'] ?>">📄 Warranty card PDF</a>
        <form method="post" action="/admin/register/<?= $wr['id'] ?>/resend"><?= csrf_field() ?><button class="btn sm">💬 Resend card</button></form></div><?php endif ?>
    </div>
    <?php endif ?>
  </div>
</div>

<?php if ($pending): ?>
<div class="modal" id="mOk"><form class="box" method="post" action="/admin/verify/<?= $wr['id'] ?>/ok"><?= csrf_field() ?>
  <div class="row sb"><h3 style="margin:0">✓ Warranty Verify OK — confirm <span class="mut"><?= e($wr['wr_no']) ?></span></h3><button type="button" class="btn sm" data-close>✕</button></div>
  <div class="grid g3" style="margin-top:14px">
    <div class="form"><label>Warranty start (install date)</label><input class="f" type="date" name="warranty_start" id="wStart" value="<?= e($start) ?>"></div>
    <div class="form"><label>Valid till (auto: +<?= (int)$wr['warranty_months'] ?> months)</label><input class="f" id="wEnd" value="<?= e(fmt_date($end)) ?>" readonly data-months="<?= (int)$wr['warranty_months'] ?>"></div>
    <div class="form"><label>WhatsApp to</label>
      <label style="color:var(--ink)"><input type="checkbox" name="notify_customer" value="1" checked> Customer <?= e(mask_mobile($wr['customer_whatsapp'])) ?></label>
      <?php if ($wr['dealer_whatsapp']): ?><label style="color:var(--ink)"><input type="checkbox" name="notify_dealer" value="1" checked> Dealer <?= e(mask_mobile($wr['dealer_whatsapp'])) ?></label><?php endif ?>
      <span class="small mut">Language: हिंदी + English</span></div>
  </div>
  <div class="grid g2" style="margin-top:10px">
    <div class="wa" id="pvOkHi"></div><div class="wa" id="pvOkEn"></div>
  </div>
  <p class="small mut">📄 <?= e(WarrantyCard::filename($wr)) ?> attached · <?= WhatsApp::configured() ? 'WhatsApp Business API connected' : 'WhatsApp API not connected yet — messages will be saved in the WhatsApp log' ?></p>
  <div class="row" style="justify-content:flex-end"><button type="button" class="btn" data-close>Cancel</button><button class="btn pri lg">Verify &amp; send WhatsApp</button></div>
</form></div>

<div class="modal" id="mNo"><form class="box" method="post" action="/admin/verify/<?= $wr['id'] ?>/invalid"><?= csrf_field() ?>
  <div class="row sb"><h3 style="margin:0">✕ Mark Invalid (No) — reason <span class="mut"><?= e($wr['wr_no']) ?></span></h3><button type="button" class="btn sm" data-close>✕</button></div>
  <div class="grid g2" style="margin-top:14px">
    <div>
      <?php foreach ($reasons as $i => $r): ?><label class="chk" style="cursor:pointer"><span><input type="radio" name="reason" value="<?= e($r['code']) ?>" data-hi="<?= e($r['label_hi']) ?>" data-en="<?= e($r['label_en']) ?>" <?= $i === 0 ? 'checked' : '' ?>> <?= e($r['label_hi']) ?> / <?= e($r['label_en']) ?></span></label><?php endforeach ?>
      <input class="f" name="other" id="otherTxt" placeholder="Other — type reason…" style="width:100%;margin-top:8px;display:none">
      <label class="chk"><span><input type="checkbox" name="allow_resubmit" value="1" checked> Installer ko video dobara bhejne ki permission</span></label>
      <label class="chk"><span><input type="checkbox" name="notify_customer" value="1" checked> WhatsApp customer</span><span><input type="checkbox" name="notify_dealer" value="1" checked> WhatsApp dealer</span></label>
    </div>
    <div><div class="wa" id="pvNoHi"></div><div class="wa" id="pvNoEn" style="margin-top:8px"></div></div>
  </div>
  <div class="row" style="justify-content:flex-end;margin-top:12px"><button type="button" class="btn" data-close>Cancel</button><button class="btn red lg">Mark invalid &amp; send WhatsApp</button></div>
</form></div>
<?php endif ?>

<script>
window.VERIFY = {
  id: <?= (int)$wr['id'] ?>, needWatch: <?= $needWatch ? 'true' : 'false' ?>, marks: <?= json_encode($marks ?: [], JSON_UNESCAPED_UNICODE) ?>,
  vars: <?= json_encode($vars, JSON_UNESCAPED_UNICODE) ?>, tpl: <?= json_encode($tpl, JSON_UNESCAPED_UNICODE) ?>
};
</script>
