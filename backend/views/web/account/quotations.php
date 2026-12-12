<div class="container acct"><?php partial('web/account/_nav', ['user' => $user]) ?>
<div><h1 class="h2" style="font-size:28px"><?= t('quotations') ?></h1>
<?php if (!$quotes): ?><div class="panel"><p class="mut">No quotations yet. Book a free site survey and our team will send one.</p><a class="btn btn-g" href="/solar-calculator#survey"><?= t('book_survey') ?></a></div><?php endif ?>
<?php foreach ($quotes as $q): $items = json_decode($q['items'], true) ?: []; ?><div class="panel" style="margin-bottom:14px">
  <div style="display:flex;justify-content:space-between"><b><?= e($q['qt_no']) ?></b><span class="pill <?= $q['status'] === 'accepted' ? 'p-ok' : 'p-wait' ?>"><?= e(ucfirst($q['status'])) ?></span></div>
  <table class="spec"><?php foreach ($items as [$n, $a]): ?><tr><td><?= e($n) ?></td><td style="text-align:right"><?= money($a) ?></td></tr><?php endforeach ?><tr><td><b>Total</b></td><td style="text-align:right"><b><?= money($q['total']) ?></b></td></tr></table>
  <?php if ($q['valid_until']): ?><p class="small mut">Valid till <?= fmt_date($q['valid_until']) ?></p><?php endif ?>
  <?php if ($q['status'] === 'sent'): ?><form method="post" action="/account/quotations/<?= $q['id'] ?>" style="display:flex;gap:10px"><?= csrf_field() ?><button class="btn btn-o btn-sm" name="action" value="discuss">💬 <?= t('discuss') ?></button><button class="btn btn-g btn-sm" name="action" value="accept"><?= t('accept_quote') ?></button></form><?php endif ?>
</div><?php endforeach ?>
</div></div>
