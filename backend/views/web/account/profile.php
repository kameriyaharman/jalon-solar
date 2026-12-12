<div class="container acct"><?php partial('web/account/_nav', ['user' => $user]) ?>
<div><h1 class="h2" style="font-size:28px"><?= t('profile') ?></h1>
<form class="panel form" method="post"><?= csrf_field() ?>
  <div class="two"><div><label><?= t('name') ?></label><input class="f" name="name" value="<?= e($user['name']) ?>"></div><div><label><?= t('mobile') ?></label><input class="f" value="+91 <?= e($user['mobile']) ?>" disabled></div></div>
  <div class="two"><div><label><?= t('email') ?></label><input class="f" name="email" type="email" value="<?= e($user['email']) ?>"></div><div><label><?= t('city') ?></label><input class="f" name="city" value="<?= e($user['city']) ?>"></div></div>
  <div class="two"><div><label><?= t('pincode') ?></label><input class="f" name="pincode" value="<?= e($user['pincode']) ?>"></div><div><label>Property type</label><select class="f" name="property_type"><?php foreach (['', 'Independent house', 'Flat', 'Shop', 'Farm', 'Factory'] as $o): ?><option <?= $user['property_type'] === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach ?></select></div></div>
  <div class="two"><div><label><?= t('monthly_bill') ?> (₹)</label><input class="f" name="monthly_bill" value="<?= e($user['monthly_bill']) ?>"></div><div><label>Current battery / inverter</label><input class="f" name="battery_info" value="<?= e($user['battery_info']) ?>"></div></div>
  <button class="btn btn-g mt">Save</button></form>
</div></div>
