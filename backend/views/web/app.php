<section><div class="container grid2" style="align-items:center">
  <div><div class="kicker">ANDROID APP</div><h1 class="h2" style="margin:10px 0"><?= t('get_app') ?></h1>
    <p class="lead">Customers: shop, track orders, warranty card, complaints. Dealers: dealer price, bulk order, ledger. Installers: warranty registration with checklist + installation video.</p>
    <?php if (config('app_download_url')): ?><a class="btn btn-g" href="<?= e(config('app_download_url')) ?>">⬇ Download for Android</a><?php else: ?><p class="small mut">The Android app download link will appear here once published.</p><?php endif ?>
    <p class="small mut mt">Login with your registered mobile number (OTP). Dealer / installer logins are created by Jalon head office.</p></div>
  <img src="<?= asset('img/solar-roof.jpg') ?>" alt="" style="border-radius:22px">
</div></section>
