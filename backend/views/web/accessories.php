<?php $sub = $_GET['sub'] ?? ''; $groups = $cat['slug'] === 'protection' ? ['' => 'all', 'dc_protection' => 'dc_protection', 'protection' => 'protection'] : ['' => 'all', 'wiring' => 'wiring', 'earthing' => 'earthing', 'dc_protection' => 'dc_protection', 'distribution' => 'distribution']; ?>
<section style="padding-top:36px"><div class="container">
  <div class="kicker"><?= t('acc_kicker') ?></div><h1 class="h2" style="margin:10px 0 6px"><?= t('acc_title') ?></h1><p class="lead"><?= t('acc_sub') ?></p>
  <div class="chips" style="margin:20px 0">
    <a class="chip <?= $cat['slug'] === 'accessories' && !$sub ? 'on' : '' ?>" href="/accessories"><?= t('nav_accessories') ?></a>
    <?php foreach ($groups as $k => $l): if ($k === '') continue; ?><a class="chip <?= $sub === $k ? 'on' : '' ?>" href="/<?= e($cat['slug']) ?>?sub=<?= $k ?>"><?= t($l) ?></a><?php endforeach ?>
    <a class="chip <?= $cat['slug'] === 'protection' && !$sub ? 'on' : '' ?>" href="/protection"><?= t('protection') ?></a>
  </div>
  <div class="grid4" style="grid-template-columns:repeat(5,1fr)"><?php foreach ($products as $p): partial('web/_pcard', ['p' => $p, 'compact' => true]); endforeach ?></div>
  <?php if (!$products): ?><p class="mut">—</p><?php endif ?>
  <div class="panel soft mt" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap"><div><b style="font-size:18px">🧰 <?= t('installer_kit') ?></b><div class="mut small"><?= t('installer_kit_d') ?></div></div><a class="btn btn-g" target="_blank" href="<?= e(wa_link(setting('company_whatsapp', '919286800954'), 'Installer kit price please')) ?>"><?= t('view_kit') ?></a></div>
</div></section>
<style>@media(max-width:1000px){.grid4[style]{grid-template-columns:repeat(2,1fr)!important}}</style>
