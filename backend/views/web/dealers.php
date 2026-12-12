<section style="padding-top:36px"><div class="container grid2">
  <form class="panel form" method="post" action="/dealers/apply" enctype="multipart/form-data"><?= csrf_field() ?>
    <div class="kicker"><?= t('dealer_kicker') ?></div><h1 class="h2" style="margin:10px 0 6px"><?= t('become_title') ?></h1><p class="mut"><?= t('become_sub') ?></p>
    <div class="two"><div><label><?= t('business_name') ?></label><input class="f" name="business_name" required></div><div><label><?= t('owner_name') ?></label><input class="f" name="owner_name" required></div></div>
    <div class="two"><div><label><?= t('mobile') ?></label><input class="f" name="mobile" required placeholder="+91"></div><div><label><?= t('city') ?></label><input class="f" name="city"></div></div>
    <div class="two"><div><label><?= t('gstin') ?></label><input class="f" name="gstin" placeholder="09XXXXX…"></div><div><label><?= t('expected_sale') ?></label><select class="f" name="expected_sale"><option>₹1 – 2 lakh</option><option selected>₹2 – 5 lakh</option><option>₹5 – 10 lakh</option><option>₹10 lakh +</option></select></div></div>
    <div class="two"><div><label><?= t('pincode') ?></label><input class="f" name="pincode" maxlength="6"></div><div><label><?= t('shop_photo') ?> / <?= t('gst_cert') ?></label><input class="f" type="file" name="shop_photo" accept="image/*"></div></div>
    <input type="file" name="gst_certificate" class="f" style="margin-top:8px" accept="image/*,.pdf">
    <button class="btn btn-g btn-block mt"><?= t('apply_now') ?></button>
  </form>
  <div>
    <div class="panel" style="padding:0;overflow:hidden"><img src="<?= asset('img/store.jpg') ?>" alt="Jalon dealer store" style="width:100%;display:block"><div style="padding:16px"><b><?= t('join_family') ?></b></div></div>
    <div class="panel mt" id="stores"><div class="kicker"><?= t('store_kicker') ?></div><h2 class="h2" style="font-size:24px;margin:8px 0 12px"><?= t('store_title') ?></h2>
      <input class="f" id="storePin" placeholder="📍 <?= t('enter_pin') ?>" oninput="const v=this.value;document.querySelectorAll('.store[data-pin]').forEach(s=>s.style.order=Math.abs((+s.dataset.pin||0)-(+v||0)))">
      <div style="display:flex;flex-direction:column"><?php foreach ($stores as $s): ?><div class="store" data-pin="<?= e($s['pincode']) ?>"><span class="pin">📍</span><div style="flex:1"><b><?= e($s['name']) ?></b><div class="small mut"><?= e($s['address']) ?> <?= e($s['pincode']) ?></div></div><a class="btn btn-o btn-sm" target="_blank" href="https://www.google.com/maps/search/?api=1&query=<?= e(rawurlencode($s['name'] . ' ' . $s['address'] . ' ' . $s['pincode'])) ?>"><?= t('directions') ?></a></div><?php endforeach ?></div>
    </div>
  </div>
</div></section>
