<section style="padding-top:30px"><div class="container">
<h1 class="h2" style="margin-bottom:18px"><?= t('your_cart') ?> <span class="mut" style="font-size:18px">(<?= count($cart['lines']) ?>)</span></h1>
<?php if (!$cart['lines']): ?><div class="panel center"><p class="mut"><?= t('empty_cart') ?></p><a class="btn btn-g" href="/inverters"><?= t('shop_inverters') ?></a></div>
<?php else: ?>
<div class="grid2" style="grid-template-columns:1.4fr 1fr;align-items:start">
  <div>
    <form class="panel" method="post" action="/cart/update">
      <?php foreach ($cart['lines'] as $l): $p = $l['p']; ?>
      <div class="store" style="align-items:center"><img src="<?= asset('img/' . ($p['image'] ?: 'logo.jpg')) ?>" alt="" style="width:70px;height:70px;object-fit:contain;border-radius:12px;background:var(--g50)">
        <div style="flex:1"><a href="/product/<?= e($p['slug']) ?>"><b><?= e(tr($p, 'name')) ?></b></a><div class="small mut"><?= e($p['capacity'] ?? '') ?> <?= e($p['volt'] ?? '') ?> · <span style="color:var(--g600)">● <?= t('in_stock') ?></span></div></div>
        <div class="qty"><button data-d="-">−</button><input name="qty[<?= $p['id'] ?>]" value="<?= $l['qty'] ?>" min="0"><button data-d="+">+</button></div>
        <b style="min-width:90px;text-align:right"><?= money($l['total']) ?></b></div>
      <?php endforeach ?>
      <button class="btn btn-o btn-sm mt"><?= t('update') ?></button>
    </form>
    <?php if ($kit): ?><div class="panel soft mt"><b>🛠 <?= t('add_install') ?></b><div class="grid4 mt"><?php foreach ($kit as $k): partial('web/_pcard', ['p' => $k, 'compact' => true]); endforeach ?></div></div><?php endif ?>
  </div>
  <form class="panel form" method="post" action="/checkout"><?= csrf_field() ?>
    <h3><?= t('checkout') ?></h3>
    <?php if (!$user): ?><p class="small"><?= t('login_to_checkout') ?></p><a class="btn btn-g btn-block" href="/login?next=/cart"><?= t('login') ?></a>
    <?php else: ?>
      <b class="small"><?= t('delivery_address') ?></b>
      <?php foreach ($addresses as $i => $a): ?><label class="store" style="cursor:pointer"><input type="radio" name="address_id" value="<?= $a['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>><div><b><?= e($a['label']) ?> · <?= e($a['name']) ?></b><div class="small mut"><?= e($a['line']) ?>, <?= e($a['city']) ?> <?= e($a['pincode']) ?></div></div></label><?php endforeach ?>
      <?php if ($addresses): ?><label class="store" style="cursor:pointer"><input type="radio" name="address_id" value="" onclick="document.getElementById('newAddr').style.display=''"> + New address</label><?php endif ?>
      <div id="newAddr" style="<?= $addresses ? 'display:none' : '' ?>">
        <div class="two"><div><label><?= t('name') ?></label><input class="f" name="name" value="<?= e($user['name']) ?>"></div><div><label><?= t('mobile') ?></label><input class="f" name="mobile" value="<?= e($user['mobile']) ?>"></div></div>
        <label><?= t('address') ?></label><input class="f" name="line">
        <div class="two"><div><label><?= t('city') ?></label><input class="f" name="city"></div><div><label><?= t('pincode') ?></label><input class="f" name="pincode" maxlength="6"></div></div>
        <label class="small"><input type="checkbox" name="save_address" value="1" checked> <?= t('save_address') ?></label>
      </div>
      <label><?= t('gst_optional') ?></label><input class="f" name="gstin" placeholder="09XXXXX…">
      <label><?= t('payment') ?></label><div class="role" style="margin-bottom:8px"><?php foreach (['upi' => 'UPI', 'card' => 'Card', 'netbanking' => 'Net banking', 'emi' => 'EMI', 'cod' => 'Cash on delivery'] as $k => $v): ?><label><input type="radio" name="payment" value="<?= $k ?>" <?= $k === (setting('razorpay_key_id') ? 'upi' : 'cod') ? 'checked' : '' ?>><span><?= $v ?></span></label><?php endforeach ?></div>
    <?php endif ?>
    <table class="spec"><tr><td><?= t('subtotal') ?></td><td style="text-align:right"><?= money($cart['subtotal']) ?></td></tr><tr><td><?= t('delivery_pin') ?></td><td style="text-align:right"><?= $cart['delivery'] ? money($cart['delivery']) : t('free') ?></td></tr><tr><td><b><?= t('total_gst') ?></b></td><td style="text-align:right"><b style="font-size:20px"><?= money($cart['total']) ?></b></td></tr></table>
    <?php if ($user): ?><button class="btn btn-g btn-block mt"><?= t('place_order') ?> · <?= money($cart['total']) ?></button><p class="small mut center">🔒 <?= t('gst_invoice') ?></p><?php endif ?>
  </form>
</div>
<?php endif ?>
</div></section>
