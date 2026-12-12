<?php $cur = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); $items = ['/account/orders' => ['📦', 'my_orders'], '/account/wishlist' => ['♡', 'wishlist'], '/account/devices' => ['🛡', 'my_devices'], '/account/complaints' => ['🔧', 'complaints'], '/account/quotations' => ['📄', 'quotations'], '/account/addresses' => ['📍', 'addresses'], '/account/profile' => ['👤', 'profile']]; ?>
<nav><div class="who"><i><?= e(mb_strtoupper(mb_substr($user['name'] ?: 'J', 0, 1))) ?></i><div><b><?= e($user['name'] ?: t('customer')) ?></b><div class="small mut">+91 <?= e($user['mobile']) ?></div></div></div>
<?php if ($user['role'] === 'dealer'): ?><a href="/dealer">🏪 <?= t('dealer_portal') ?></a><?php endif ?>
<?php foreach ($items as $h => [$ic, $k]): ?><a href="<?= $h ?>" class="<?= $cur === $h ? 'on' : '' ?>"><?= $ic ?> <?= t($k) ?></a><?php endforeach ?>
<a href="/logout">↩ <?= t('logout') ?></a></nav>
