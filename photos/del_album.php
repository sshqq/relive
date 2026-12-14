<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$id = (int)($_GET['id'] ?? 0);
$arr_album = db_row("SELECT * FROM `photos_albums` WHERE `id` = '".$id."' AND `user_id` = '".$user_id."' LIMIT 1");
if (!$arr_album) go(URL.'/photos/?id='.$user_id);

if (($_GET['del'] ?? '') == 'yes') {album_del($arr_album); go(URL.'/photos/?id='.$user_id);}

$title = lang('Удалить альбом','Видалити альбом');
require_once '../incfiles/head.php';
echo '<div class="title">'.$title.'</div><div class="block"><b>'.$arr_album['name'].'</b><p>'.lang('Альбом и все его фотографии будут удалены без возможности восстановления.','Альбом і всі його фотографії буде видалено без можливості відновлення.').'</p>'
	.a('/photos/del_album.php?id='.$id.'&del=yes', lang('Удалить','Видалити'), 'class="button2" id="bg_orange"').' '.a('/photos/album.php?id='.$id, lang('Отменить','Скасувати'), 'class="button2" id="bg_gray"').'</div>';

require_once '../incfiles/foot.php';
