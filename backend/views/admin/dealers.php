<div class="card" style="padding:0"><div class="tw"><table class="t">
<tr><th>Dealer</th><th>Place · pin</th><th>WhatsApp</th><th>Installers</th><th>Registrations (<?= date('M') ?>)</th><th>Verified</th><th>Invalid</th><th>Invalid %</th><th>App login</th></tr>
<?php foreach ($rows as $d): $pct = $d['regs'] ? round($d['inv'] / $d['regs'] * 100) : 0; ?>
<tr style="cursor:pointer" onclick="location='/admin/dealers?id=<?= $d['id'] ?>'"><td class="b"><?= e($d['business_name']) ?></td><td><?= e($d['place']) ?> · <?= e($d['pincode']) ?></td><td><?= e(mask_mobile($d['whatsapp'])) ?></td>
<td><?= (int)$d['installers'] ?></td><td><?= (int)$d['regs'] ?></td><td><?= (int)$d['ver'] ?></td><td><?= (int)$d['inv'] ?></td><td><span class="pill <?= $pct > 10 ? 'p-invalid' : 'p-verified' ?>"><?= $pct ?>%</span></td>
<td><span class="pill p-<?= $d['status'] === 'active' && $d['logins'] ? 'active' : 'blocked' ?>"><?= $d['status'] === 'active' && $d['logins'] ? 'Active' : ucfirst($d['status']) ?></span></td></tr>
<?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="9" class="empty">No dealers yet — add one below.</td></tr><?php endif ?>
</table></div></div>

<div class="grid g2">
  <form class="card form" method="post" action="/admin/dealers/add" id="add"><?= csrf_field() ?><h3>Add dealer / installer login</h3>
    <div class="grid g2"><div><label>Type</label><select class="f" name="type" id="addType" onchange="document.getElementById('dealerPick').style.display=this.value==='installer'?'block':'none';document.getElementById('ownerBox').style.display=this.value==='dealer'?'block':'none'"><option value="dealer">Dealer</option><option value="installer">Installer</option></select></div>
      <div><label>Name (business name for dealer)</label><input class="f" name="name" required></div></div>
    <div id="ownerBox" class="grid g2"><div><label>Owner name</label><input class="f" name="owner"></div><div><label>GSTIN</label><input class="f" name="gstin"></div></div>
    <div id="dealerPick" style="display:none"><label>Dealer (installer works under)</label><select class="f" name="dealer_id"><option value="">— independent —</option><?php foreach ($rows as $d): ?><option value="<?= $d['id'] ?>" <?= ($sel['id'] ?? 0) == $d['id'] ? 'selected' : '' ?>><?= e($d['business_name']) ?></option><?php endforeach ?></select></div>
    <div class="grid g2"><div><label>Place</label><input class="f" name="place" placeholder="City / area"></div><div><label>Pin code</label><input class="f" name="pincode" maxlength="6"></div></div>
    <div class="grid g2"><div><label>WhatsApp no. (login mobile)</label><input class="f" name="whatsapp" required placeholder="+91"></div><div><label>Preferred language</label><select class="f" name="lang"><option value="hi">हिंदी</option><option value="en">English</option></select></div></div>
    <label style="color:var(--ink)"><input type="checkbox" name="send_link" value="1" checked> Send app link on WhatsApp</label>
    <button class="btn pri" style="margin-top:10px">Create &amp; send app link on WhatsApp</button>
  </form>

  <?php if ($sel): ?>
  <div class="card"><div class="row sb"><h3><?= e($sel['business_name']) ?> — logins</h3><span class="pill p-<?= e($sel['status']) ?>"><?= e($sel['status']) ?></span></div>
    <?php foreach ($installers as $i): ?><div class="chk"><span><?= $i['role'] === 'dealer' ? '🏪' : '🔧' ?> <b><?= e($i['name']) ?></b> <span class="small mut"><?= e($i['mobile']) ?> · <?= e($i['role']) ?></span></span>
      <span class="row"><span class="small"><?= (int)$i['regs'] ?> regs · <?= (int)$i['inv'] ?> invalid</span>
        <form method="post" action="/admin/users/<?= $i['id'] ?>/applink"><?= csrf_field() ?><button class="btn sm" title="Send app link">💬</button></form>
        <form method="post" action="/admin/users/<?= $i['id'] ?>/toggle"><?= csrf_field() ?><button class="btn sm"><?= $i['status'] === 'active' ? 'Block' : 'Unblock' ?></button></form></span></div><?php endforeach ?>
    <?php if (!$installers): ?><div class="small mut">No logins yet.</div><?php endif ?>
    <p class="small mut">Jis dealer / installer ke invalid zyada hon, unhe training ya warning.</p>
    <details><summary class="btn sm">Edit dealer</summary>
      <form class="form" method="post" action="/admin/dealers/<?= $sel['id'] ?>"><?= csrf_field() ?>
        <div class="grid g2"><div><label>Business name</label><input class="f" name="business_name" value="<?= e($sel['business_name']) ?>"></div><div><label>Owner</label><input class="f" name="owner_name" value="<?= e($sel['owner_name']) ?>"></div>
        <div><label>Place</label><input class="f" name="place" value="<?= e($sel['place']) ?>"></div><div><label>Pin</label><input class="f" name="pincode" value="<?= e($sel['pincode']) ?>"></div>
        <div><label>WhatsApp</label><input class="f" name="whatsapp" value="<?= e($sel['whatsapp']) ?>"></div><div><label>GSTIN</label><input class="f" name="gstin" value="<?= e($sel['gstin']) ?>"></div>
        <div><label>Latitude (store locator)</label><input class="f" name="lat" value="<?= e($sel['lat']) ?>"></div><div><label>Longitude</label><input class="f" name="lng" value="<?= e($sel['lng']) ?>"></div>
        <div><label>Language</label><select class="f" name="lang"><option value="hi">हिंदी</option><option value="en" <?= $sel['lang'] === 'en' ? 'selected' : '' ?>>English</option></select></div>
        <div><label>Status</label><select class="f" name="status"><option value="active">Active</option><option value="blocked" <?= $sel['status'] === 'blocked' ? 'selected' : '' ?>>Blocked</option></select></div></div>
        <label style="color:var(--ink)"><input type="checkbox" name="show_in_locator" value="1" <?= $sel['show_in_locator'] ? 'checked' : '' ?>> Show in store locator</label>
        <button class="btn pri sm" style="margin-top:8px">Save</button></form></details>
  </div>
  <?php endif ?>
</div>

<?php if ($sel): $ledger = DB::all('SELECT * FROM ledger_entries WHERE dealer_id = ? ORDER BY entry_date DESC, id DESC LIMIT 30', [$sel['id']]); $out = (float)DB::val('SELECT COALESCE(SUM(amount),0) FROM ledger_entries WHERE dealer_id = ?', [$sel['id']]); ?>
<div class="card" id="ledger"><div class="row sb"><h3>Ledger — <?= e($sel['business_name']) ?></h3><b>Outstanding <?= money($out) ?></b></div>
  <div class="grid g2"><table class="t"><tr><th>Date</th><th>Type</th><th>Ref</th><th>Amount</th></tr><?php foreach ($ledger as $l): ?><tr><td><?= fmt_date($l['entry_date'], 'd M y') ?></td><td><?= e(str_replace('_', ' ', $l['type'])) ?></td><td><?= e($l['ref']) ?></td><td><?= money($l['amount']) ?></td></tr><?php endforeach ?></table>
  <form class="form" method="post" action="/admin/dealers/<?= $sel['id'] ?>/ledger"><?= csrf_field() ?><div class="grid g2"><div><label>Type</label><select class="f" name="type"><option value="invoice">Invoice</option><option value="payment">Payment</option><option value="credit_note">Credit note</option><option value="opening">Opening balance</option></select></div><div><label>Date</label><input class="f" type="date" name="entry_date" value="<?= date('Y-m-d') ?>"></div><div><label>Ref / invoice no.</label><input class="f" name="ref"></div><div><label>Amount (₹)</label><input class="f" name="amount" type="number" step="0.01" required></div></div><label>Note</label><input class="f" name="note"><button class="btn pri sm" style="margin-top:8px">Add entry</button></form></div>
</div>
<?php endif ?>
