<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_item = item_get('group_avatar', (int)($_GET['id'] ?? 0));
if (!$arr_item || !item_can_view('group_avatar', $arr_item)) go(URL.'/');

$title = lang('Реакции','Реакції');
require_once '../../incfiles/head.php';
reaction_page('group_avatar', $arr_item);
echo '<div class="block"><a class="button2" href="'.URL.'/'.item_mods()['group_avatar']['view'].$arr_item['id'].'" onclick="Page.Go(this.href); return false">Назад</a></div>';
require_once '../../incfiles/foot.php';
