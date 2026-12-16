<?php
$v = fn($k, $d = '') => e($s[$k] ?? $d);
$secret = fn($k) => !empty($s[$k]) ? '••••••' : '';
$cb = fn($k, $d = '0') => '<input type="hidden" name="_has_' . $k . '" value="1"><input type="checkbox" name="' . $k . '" value="1" ' . ((($s[$k] ?? $d) === '1') ? 'checked' : '') . '>';
?>
<form method="post" action="/admin/settings" class="form"><?= csrf_field() ?>
<div class="card"><h3>Terms &amp; conditions / Privacy policy</h3>
  <p class="small mut">Yeh text app ke login / register page ke link aur website (/terms, /privacy) par dikhta hai. Khali chhodne par default text dikhega. Paragraph ke beech ek khali line chhodein.</p>
  <label>Terms &amp; conditions</label><textarea class="f" rows="8" name="terms_text"><?= e(legal_text('terms')) ?></textarea>
  <label>Privacy policy</label><textarea class="f" rows="8" name="privacy_text"><?= e(legal_text('privacy')) ?></textarea>
</div>
<div class="grid g2">
  <div class="card"><h3>Company</h3>
    <label>Company name</label><input class="f" name="company_name" value="<?= $v('company_name') ?>">
    <label>Address</label><input class="f" name="company_address" value="<?= $v('company_address') ?>">
    <div class="grid g2"><div><label>Toll free</label><input class="f" name="toll_free" value="<?= $v('toll_free') ?>"></div><div><label>Tech support</label><input class="f" name="tech_support" value="<?= $v('tech_support') ?>"></div>
    <div><label>Sales numbers</label><input class="f" name="sales_phones" value="<?= $v('sales_phones') ?>"></div><div><label>Email</label><input class="f" name="company_email" value="<?= $v('company_email') ?>"></div>
    <div><label>WhatsApp chat number</label><input class="f" name="company_whatsapp" value="<?= $v('company_whatsapp') ?>"></div><div><label>GSTIN (invoice)</label><input class="f" name="company_gstin" value="<?= $v('company_gstin') ?>"></div></div>
  </div>
  <div class="card"><h3>Warranty rules</h3>
    <div class="grid g2"><div><label>Minimum video length (seconds)</label><input class="f" type="number" name="min_video_seconds" value="<?= $v('min_video_seconds', '60') ?>"></div><div><label>Maximum video size (MB)</label><input class="f" type="number" name="max_video_mb" value="<?= $v('max_video_mb', '500') ?>"></div></div>
    <label>Allowed S.N. model codes → warranty months (code:months, comma separated — overrides product master)</label><textarea class="f" rows="4" name="warranty_prefix_rules"><?= $v('warranty_prefix_rules', Warranty::DEFAULT_SN_RULES) ?></textarea>
    <label>Only these model codes are valid (any other S.N. shows "Invalid")</label><select class="f" name="warranty_sn_strict"><option value="1" <?= setting('warranty_sn_strict', '1') === '1' ? 'selected' : '' ?>>Yes</option><option value="0" <?= setting('warranty_sn_strict', '1') === '0' ? 'selected' : '' ?>>No</option></select>
    <p class="small mut">JSEHBD = 5 years · JSEINV = 2 years · JSESD = 1 year. Serials from these series are accepted even if not yet imported in the serial master.</p>
    <label style="color:var(--ink)"><?= $cb('block_unknown_serial', '1') ?> Block S.N. that is not in the serial master (recommended once serials are imported)</label>
    <h3 style="margin-top:16px">Store</h3>
    <div class="grid g3"><div><label>Free delivery above ₹</label><input class="f" name="delivery_free_above" value="<?= $v('delivery_free_above', '25000') ?>"></div><div><label>Delivery charge ₹</label><input class="f" name="delivery_charge" value="<?= $v('delivery_charge', '350') ?>"></div><div><label>Default dealer discount %</label><input class="f" name="dealer_discount_pct" value="<?= $v('dealer_discount_pct', '18') ?>"></div></div>
    <div class="grid g2"><div><label>Razorpay key ID</label><input class="f" name="razorpay_key_id" value="<?= $v('razorpay_key_id') ?>"></div><div><label>Razorpay key secret</label><input class="f" name="razorpay_key_secret" value="<?= $secret('razorpay_key_secret') ?>"></div></div>
  </div>
  <div class="card" id="whatsapp"><h3>WhatsApp Business API (Meta Cloud API)</h3>
    <div class="grid g2"><div><label>Provider</label><select class="f" name="wa_provider"><option value="none">Not connected (log only)</option><option value="meta" <?= ($s['wa_provider'] ?? '') === 'meta' ? 'selected' : '' ?>>Meta WhatsApp Cloud API</option></select></div>
      <div><label>Message mode</label><select class="f" name="wa_mode"><option value="combined">Hindi + English in one message</option><option value="separate" <?= ($s['wa_mode'] ?? '') === 'separate' ? 'selected' : '' ?>>Two separate messages</option></select></div>
      <div><label>Permanent access token</label><input class="f" name="wa_token" value="<?= $secret('wa_token') ?>"></div><div><label>Phone number ID</label><input class="f" name="wa_phone_number_id" value="<?= $v('wa_phone_number_id') ?>"></div>
      <div><label>App secret (webhook signature)</label><input class="f" name="wa_app_secret" value="<?= $secret('wa_app_secret') ?>"></div><div><label>Graph API version</label><input class="f" name="wa_api_version" value="<?= $v('wa_api_version', 'v21.0') ?>"></div></div>
    <label style="color:var(--ink)"><?= $cb('wa_use_templates', '1') ?> Use approved Meta templates (required for business-initiated messages)</label>
    <p class="small mut">Webhook URL: <span class="mono"><?= e(url('/api/whatsapp/webhook')) ?></span> · Verify token: <span class="mono"><?= $v('wa_verify_token') ?></span><input type="hidden" name="wa_verify_token" value="<?= $v('wa_verify_token') ?>"></p>
  </div>
  <div class="card"><h3>Login (OTP &amp; Google)</h3>
    <div class="grid g2"><div><label>OTP delivery</label><select class="f" name="otp_provider"><option value="none">None (dev mode)</option><option value="whatsapp" <?= ($s['otp_provider'] ?? '') === 'whatsapp' ? 'selected' : '' ?>>WhatsApp authentication template</option><option value="msg91" <?= ($s['otp_provider'] ?? '') === 'msg91' ? 'selected' : '' ?>>SMS — MSG91</option></select></div>
      <div><label>WhatsApp OTP template name</label><input class="f" name="wa_otp_template" value="<?= $v('wa_otp_template', 'otp_login') ?>"></div>
      <div><label>MSG91 auth key</label><input class="f" name="msg91_authkey" value="<?= $secret('msg91_authkey') ?>"></div><div><label>MSG91 template ID</label><input class="f" name="msg91_template_id" value="<?= $v('msg91_template_id') ?>"></div>
      <div><label>Google OAuth client ID</label><input class="f" name="google_client_id" value="<?= $v('google_client_id') ?>"></div>
      <div><label>Test OTP (fixed, 4 digits)</label><input class="f" name="test_otp" maxlength="4" value="<?= $v('test_otp', '1234') ?>"></div>
      <div style="grid-column:1/-1"><label>Test mobile numbers (comma separated — these always log in with the test OTP; clear before going live)</label><input class="f" name="test_numbers" value="<?= $v('test_numbers') ?>"></div></div>
    <label style="color:var(--ink)"><?= $cb('otp_dev_mode', '1') ?> Dev mode — show OTP on screen (turn OFF before going live)</label>
  </div>
</div>
<button class="btn pri lg">Save settings</button>
</form>

<div class="grid g2" style="margin-top:18px">
  <div class="card" id="staff"><h3>Head office logins (Admin / Verifier)</h3>
    <table class="t"><?php foreach ($staff as $u): ?><tr><td class="b"><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['role']) ?></td><td><span class="pill p-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
      <td><?php if ($u['id'] != Auth::id()): ?><form method="post" action="/admin/users/<?= $u['id'] ?>/toggle"><?= csrf_field() ?><button class="btn sm"><?= $u['status'] === 'active' ? 'Block' : 'Unblock' ?></button></form><?php endif ?></td></tr><?php endforeach ?></table>
    <form class="form" method="post" action="/admin/staff"><?= csrf_field() ?><div class="grid g2"><div><label>Name</label><input class="f" name="name"></div><div><label>Role</label><select class="f" name="role"><option value="verifier">Verifier</option><option value="admin">Admin</option></select></div><div><label>Email</label><input class="f" type="email" name="email" required></div><div><label>Password</label><input class="f" type="password" name="password" required minlength="6"></div></div><button class="btn pri sm" style="margin-top:8px">Save login</button></form>
    <p class="small mut">Same email again = password reset.</p>
  </div>
  <div class="card"><h3>Demo data</h3>
    <?php if (!empty($s['demo_ids'])): ?><p class="small">Demo dealers, installers, serials and registrations are loaded so you can try the full flow. Remove them before going live.</p>
    <form method="post" action="/admin/demo/remove" data-confirm="Remove all demo data? This cannot be undone."><?= csrf_field() ?><button class="btn red sm">Remove demo data</button></form>
    <?php else: ?><p class="small mut">No demo data loaded.</p><?php endif ?>
    <h3 style="margin-top:16px">Mobile app</h3><p class="small">API base URL for the Android app: <span class="mono"><?= e(url('/api')) ?></span></p>
  </div>
</div>
