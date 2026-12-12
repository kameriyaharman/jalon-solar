<div class="container acct"><?php partial('web/account/_nav', ['user' => $user]) ?>
<div><h1 class="h2" style="font-size:28px"><?= t('addresses') ?></h1>
<div class="grid2"><?php foreach ($addresses as $a): ?><div class="panel"><b><?= e($a['label']) ?></b> · <?= e($a['name']) ?><div class="small mut"><?= e($a['line']) ?>, <?= e($a['city']) ?> <?= e($a['pincode']) ?> · +91 <?= e($a['mobile']) ?></div><form method="post" class="mt"><?= csrf_field() ?><button class="btn btn-o btn-sm" name="delete" value="<?= $a['id'] ?>">Remove</button></form></div><?php endforeach ?></div>
<form class="panel form mt" method="post"><?= csrf_field() ?><h3>+ New address</h3>
  <div class="two"><div><label>Label</label><select class="f" name="label"><option>Home</option><option>Shop</option><option>Office</option></select></div><div><label><?= t('name') ?></label><input class="f" name="name" required value="<?= e($user['name']) ?>"></div></div>
  <label><?= t('address') ?></label><input class="f" name="line" required>
  <div class="two"><div><label><?= t('city') ?></label><input class="f" name="city"></div><div><label><?= t('pincode') ?></label><input class="f" name="pincode" maxlength="6" required></div></div>
  <input type="hidden" name="mobile" value="<?= e($user['mobile']) ?>"><button class="btn btn-g mt">Save</button></form>
</div></div>
