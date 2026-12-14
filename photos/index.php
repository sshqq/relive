<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? $user_id);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');
$own = !empty($user_id) && $user_id == $id;
$target = $own ? attach_target() : '';

if ($own && isset($_POST['name']))
{
	list($name, $about, $access) = album_post();
	if ($name === '') $err = lang('Укажите название альбома.','Вкажіть назву альбому.');
	else
	{
		$mysqli->query("INSERT INTO `photos_albums` SET `user_id` = '".$user_id."', `name` = '".$name."', `about` = '".$about."', `access` = '".$access."', `uptime` = '".time()."', `time` = '".time()."'");
		go(URL.'/photos/album.php?id='.(int)$mysqli->insert_id);
	}
}

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Фотографии','Фотографії');
require_once '../incfiles/head.php';
user_access_page($arr_user, 'photos');

echo '<div class="title">'.($own && !$target ? '<a class="right" href="#" onclick="Title.Open(); return false">'.icon('plus').lang('Новый альбом','Новий альбом').'</a>' : '').user_link($arr_user).' '.icon('caret-right').' '.lang('Фотоальбомы','Фотоальбоми').'</div>'.err($err);
if ($own && !$target) echo '<div id="title_menu" class="block">'.album_form(URL.'/photos/?id='.$id, array(), lang('Создать','Створити')).'</div>';

$album = function ($url, $src, $name, $count, $info = '') { return a($url, ($src ? '<img loading="lazy" src="'.$src.'" alt=""/>' : '<span class="no_image">'.icon('images').'</span>').'<b>'.$name.'</b><span class="time">'.$count.' фото'.$info.'</span>', 'class="album"'); };
echo '<div class="albums">';
if (!$target && ($_GET['p'] ?? 1) == 1) echo $album('/avatars/?id='.$id, $arr_user['avatar'] ? URL.'/files/avatars/'.$id.'/mini/'.$arr_user['avatar'] : '', 'Аватарки', $arr_user['count_avatars']);
if ($own && ($_GET['p'] ?? 1) == 1)
{
	$last = db_row("SELECT `name` FROM `wall_photos` WHERE `user_id` = '".$id."' ORDER BY `time` DESC, `id` DESC LIMIT 1");
	echo $album('/photos/wall_photos.php'.($target ? '?'.ltrim($target, '&') : ''), $last ? URL.'/files/wall/'.$id.'/photos/mini/'.$last['name'] : '', lang('Вложения','Вкладення'), $user['count_wall_photos'], ' &middot; '.lang('только я','тільки я'));
}
$where = "`photos_albums` WHERE `user_id` = '".$id."' AND `access` <= '".($own || is_moder() ? 2 : (is_friend($id, $user_id) ? 1 : 0))."'";
$all = db_count($where);
list($p, $cp, $start) = page_range($all, 18);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `uptime` DESC, `id` DESC LIMIT ".$start.", 18");
while ($arr = $res->fetch_assoc()) echo $album('/photos/album.php?id='.$arr['id'].$target, $arr['cover'] ? URL.'/files/photos/'.$id.'/mini/'.$arr['cover'] : '', $arr['name'], $arr['count_photos'], $arr['access'] ? ' '.icon('lock-simple') : '');
echo '</div>';
navi($p, $cp, URL.'/photos/?id='.$id.$target.'&');

require_once '../incfiles/foot.php';
