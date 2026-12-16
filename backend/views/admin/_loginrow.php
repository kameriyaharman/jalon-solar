<?php /** One dealer / installer login row with password, app-link and block actions. */ ?>
<div class="chk"><span><?= $i['role'] === 'dealer' ? '🏪' : '🔧' ?> <b><?= e($i['name']) ?></b> <span class="small mut"><?= e($i['mobile']) ?> · <?= e($i['role']) ?></span></span>
      <span class="row"><span class="small"><?= (int)$i['regs'] ?> regs · <?= (int)$i['inv'] ?> invalid</span>
        <form method="post" action="/admin/users/<?= $i['id'] ?>/applink"><?= csrf_field() ?><button class="btn sm" title="Send app link">💬</button></form>
        <form method="post" action="/admin/users/<?= $i['id'] ?>/password" class="row"><?= csrf_field() ?><input class="f" style="width:130px;margin:0" name="password" placeholder="New app password" minlength="6" required><button class="btn sm" title="Set app login password">🔑</button></form>
        <form method="post" action="/admin/users/<?= $i['id'] ?>/toggle"><?= csrf_field() ?><button class="btn sm"><?= $i['status'] === 'active' ? 'Block' : 'Unblock' ?></button></form></span></div>
