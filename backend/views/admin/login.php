<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login · Jalon Warranty CRM</title>
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>"></head><body>
<div class="login"><form class="box form" method="post" action="/admin/login">
  <div class="row" style="margin-bottom:10px"><img src="<?= asset('img/logo.jpg') ?>" width="52" style="border-radius:50%"><div><b style="font-size:18px">JALON</b><div class="small" style="color:#c98a0b;font-weight:700;letter-spacing:1px">WARRANTY CRM</div></div></div>
  <p class="mut small">Head office login — Admin / Verifier</p>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif ?>
  <?= csrf_field() ?>
  <label>Email</label><input class="f" type="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
  <label>Password</label><input class="f" type="password" name="password" required>
  <button class="btn pri lg" style="width:100%;justify-content:center;margin-top:16px">Login</button>
</form></div></body></html>
