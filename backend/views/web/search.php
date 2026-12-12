<section style="padding-top:30px"><div class="container">
  <form method="get" action="/shop" style="display:flex;gap:10px;max-width:640px"><input class="f" name="q" value="<?= e($q) ?>" placeholder="<?= t('search_ph') ?>" autofocus><button class="btn btn-g"><?= t('search') ?></button></form>
  <p class="mut small mt"><?= count($products) ?> <?= t('products') ?><?= $q ? ' · “' . e($q) . '”' : '' ?></p>
  <div class="grid4"><?php foreach ($products as $p): partial('web/_pcard', ['p' => $p]); endforeach ?></div>
</div></section>
