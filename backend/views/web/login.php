<section style="padding-top:40px"><div class="container grid2" style="align-items:center">
  <div class="panel" id="loginForm" data-next="<?= e($_GET['next'] ?? '') ?>">
    <div class="kicker"><?= t('login_kicker') ?></div><h1 class="h2" style="margin:10px 0 18px"><?= t('welcome') ?></h1>
    <div class="role" style="margin-bottom:14px"><label><input type="radio" name="role" value="customer" checked><span>🏠 <?= t('customer') ?></span></label><label><input type="radio" name="role" value="dealer"><span>🏪 <?= t('dealer_dist') ?></span></label><label><input type="radio" name="role" value="installer"><span>🔧 <?= t('installer') ?></span></label></div>
    <div class="form"><label><?= t('mobile') ?></label><div style="display:flex;gap:8px"><span class="f" style="width:70px;text-align:center">+91</span><input class="f" id="mobile" inputmode="numeric" maxlength="10" placeholder="98XXXXXXXX"></div></div>
    <button class="btn btn-g btn-block mt" id="getOtp" type="button"><?= t('get_otp') ?></button>
    <div id="step2" style="display:none;margin-top:16px"><p class="small" id="otpMsg"></p><div class="otp"><input inputmode="numeric"><input inputmode="numeric"><input inputmode="numeric"><input inputmode="numeric"></div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px"><button class="btn btn-o btn-sm" id="resend" type="button" data-l="<?= t('resend_in') ?>" data-r="<?= t('resend') ?>" disabled><?= t('resend') ?></button><button class="btn btn-g" id="verifyBtn" type="button"><?= t('verify') ?></button></div></div>
  </div>
  <div class="panel soft"><h3><?= t('one_account') ?></h3><p class="mut"><?= t('one_account_d') ?></p><img src="<?= asset('img/hero-house.jpg') ?>" alt="" style="border-radius:16px"></div>
</div></section>
