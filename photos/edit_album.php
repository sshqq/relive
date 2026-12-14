<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$id = (int)($_GET['id'] ?? 0);
$arr_album = db_row("SELECT * FROM `photos_albums` WHERE `id` = '".$id."' AND `user_id` = '".$user_id."' LIMIT 1");
if (!$arr_album) go(URL.'/photos/?id='.$user_id);

if (isset($_POST['name']))
{
	list($name, $about, $access) = album_post();
	if ($name === '') $err = lang('Укажите название альбома.','Вкажіть назву альбому.');
	else
	{
		$mysqli->query("UPDATE `photos_albums` SET `name` = '".$name."', `about` = '".$about."', `access` = '".$access."' WHERE `id` = '".$id."' LIMIT 1");
		go(URL.'/photos/album.php?id='.$id);
	}
}

$title = lang('Редактировать альбом','Редагувати альбом');
require_once '../incfiles/head.php';
echo title_back('/photos/album.php?id='.$id, $title).err($err).'<div class="block">'.album_form(URL.'/photos/edit_album.php?id='.$id, $arr_album, lang('Сохранить','Зберегти')).'</div>';

require_once '../incfiles/foot.php';
