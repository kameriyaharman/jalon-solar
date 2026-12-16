<section><div class="container" style="max-width:800px;font-size:10px;line-height:1.45">
<h1 style="font-size:14px;margin:0 0 8px"><?= $kind === 'privacy' ? 'Privacy policy' : 'Terms &amp; conditions' ?></h1>
<?php foreach (preg_split('/\n\s*\n/', legal_text($kind)) as $para): ?><p style="margin:0 0 6px"><?= nl2br(e(trim($para))) ?></p><?php endforeach ?>
</div></section>
