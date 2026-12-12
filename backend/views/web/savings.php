<section style="padding-top:36px"><div class="container grid2">
  <div class="panel" id="savings"><div class="kicker"><?= t('savings_calc') ?></div><h1 class="h2" style="margin:10px 0 18px"><?= t('how_much_save') ?></h1>
    <div class="form two"><div><label><?= t('monthly_bill') ?> (₹)</label><input class="f" id="bill" type="number" value="2500"></div><div><label><?= t('roof_space') ?> (sq ft)</label><input class="f" id="roof" type="number" value="350"></div></div>
    <table class="spec mt"><tr><td><?= t('suggested_solar') ?></td><td><b id="sKw">—</b></td></tr><tr><td><?= t('bill_saving') ?></td><td><b id="sSave" style="color:var(--g600)">—</b></td></tr><tr><td><?= t('payback') ?></td><td><b id="sPay">—</b></td></tr><tr><td><?= t('without_solar') ?></td><td><b id="sWo">—</b></td></tr><tr><td><?= t('with_solar') ?></td><td><b id="sWi">—</b></td></tr></table>
    <p class="small mut">Estimate only — actual depends on sunlight, usage and tariff.</p><a class="btn btn-g" href="/solar-calculator#survey"><?= t('book_survey') ?></a></div>
  <div class="panel soft"><div class="kicker"><?= t('your_quotation') ?></div>
    <?php if ($quote): $items = json_decode($quote['items'], true) ?: []; ?>
      <h3 style="margin:10px 0"><?= e($quote['qt_no']) ?> · <?= e($quote['customer_name']) ?></h3>
      <table class="spec"><?php foreach ($items as [$n, $a]): ?><tr><td><?= e($n) ?></td><td style="text-align:right"><?= money($a) ?></td></tr><?php endforeach ?><tr><td><b>Total (est.)</b></td><td style="text-align:right"><b><?= money($quote['total']) ?></b></td></tr></table>
      <p class="small mut"><?= t('quote_note') ?></p>
      <?php if ($quote['status'] === 'sent'): ?><form method="post" action="/account/quotations/<?= $quote['id'] ?>" style="display:flex;gap:10px"><?= csrf_field() ?><button class="btn btn-o" name="action" value="discuss">💬 <?= t('discuss') ?></button><button class="btn btn-g" name="action" value="accept"><?= t('accept_quote') ?></button></form><?php else: ?><span class="pill p-ok"><?= e($quote['status']) ?></span><?php endif ?>
    <?php else: ?><p class="mut" style="margin-top:12px"><?= t('quote_note') ?></p><a class="btn btn-o" href="/solar-calculator#survey"><?= t('book_survey') ?></a><?php endif ?>
  </div>
</div></section>
