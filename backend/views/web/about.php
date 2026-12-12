<section style="padding-top:36px"><div class="container">
  <div class="grid2" style="align-items:center"><div><div class="kicker"><?= t('about_kicker') ?></div><h1 class="h2" style="margin:10px 0"><?= t('about_title') ?></h1><p class="lead"><?= t('about_sub') ?></p>
    <div class="hero" style="background:none;padding:10px 0"><div class="stats" style="display:flex;gap:40px"><div><b style="font-size:28px">9</b><span><?= t('models') ?></span></div><div><b style="font-size:28px">10+</b><span><?= t('accessories_n') ?></span></div><div><b style="font-size:28px">VFD</b><span><?= t('industrial_range') ?></span></div></div></div></div>
    <img src="<?= asset('img/vfd-range.jpg') ?>" alt="Jalon VFD range" style="border-radius:22px"></div>
  <div class="grid2 mt" id="contact" style="padding-top:20px">
    <div class="panel soft"><div class="kicker"><?= t('contact') ?></div><h2 class="h2" style="font-size:26px;margin:8px 0 14px"><?= t('talk_team') ?></h2>
      <div class="store">☎<div><b><?= t('toll_free') ?></b><div><?= e(setting('toll_free')) ?></div></div></div>
      <div class="store">🛒<div><b><?= t('sales') ?></b><div><?= e(setting('sales_phones')) ?></div></div></div>
      <div class="store">🔧<div><b><?= t('tech_support') ?></b><div><?= e(setting('tech_support')) ?></div></div></div>
      <div class="store">✉<div><b><?= t('email') ?></b><div><?= e(setting('company_email')) ?></div></div></div>
      <div class="store">📍<div><b><?= t('address') ?></b><div><?= e(setting('company_address')) ?></div></div></div>
      <iframe title="map" src="https://maps.google.com/maps?q=<?= e(rawurlencode(setting('company_address'))) ?>&output=embed" style="width:100%;height:220px;border:0;border-radius:14px;margin-top:10px" loading="lazy"></iframe></div>
    <form class="panel form" method="post" action="/contact"><?= csrf_field() ?><h3><?= t('send_msg') ?></h3><input type="text" name="website" style="display:none">
      <div class="two"><div><label><?= t('name') ?></label><input class="f" name="name" required></div><div><label><?= t('mobile') ?></label><input class="f" name="mobile" required placeholder="+91"></div></div>
      <label><?= t('i_am') ?></label><select class="f" name="role"><option><?= t('customer') ?></option><option><?= t('dealer') ?></option><option><?= t('installer') ?></option></select>
      <label><?= t('message') ?></label><textarea class="f" name="message" rows="5" placeholder="<?= t('requirement_ph') ?>"></textarea>
      <button class="btn btn-g mt"><?= t('send') ?></button></form>
  </div>
</div></section>
