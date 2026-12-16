<section><div class="container" style="max-width:800px">
<h1 class="h2"><?= $kind === 'privacy' ? 'Privacy policy' : 'Terms &amp; conditions' ?></h1>
<?php foreach (preg_split('/\n\s*\n/', legal_text($kind)) as $para): ?><p><?= nl2br(e(trim($para))) ?></p><?php endforeach ?>
</div></section>
