<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_post = item_get('wall', $id);
if (!$arr_post || !item_can_edit('wall', $arr_post) || $arr_post['type'] == 'update_avatar') go(URL.'/');
post_edit_handle('wall', $arr_post);

$title = lang('Редактирование записи','Редагування запису');
require_once '../incfiles/head.php';
echo '<div class="title">'.$title.'</div>';
post_edit_page('wall', $arr_post);
require_once '../incfiles/foot.php';
