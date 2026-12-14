<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

// Фото відкривають за номером (fid), назвою файла (fname) або порядковим номером в альбомі (id та n)
if (!empty($_GET['fname'])) $arr_photo = db_row("SELECT * FROM `photos_file` WHERE `name` = '".esc($_GET['fname'])."' LIMIT 1");
else if (!empty($_GET['fid'])) $arr_photo = item_get('photo', (int)$_GET['fid']);
else $arr_photo = db_row("SELECT * FROM `photos_file` WHERE `aid` = '".(int)($_GET['id'] ?? 0)."' ORDER BY `time` DESC, `id` DESC LIMIT ".max(0, (int)($_GET['n'] ?? 1) - 1).", 1");
if (!$arr_photo) go(URL.'/');

$fid = (int)$arr_photo['id'];
$arr_album = db_row("SELECT * FROM `photos_albums` WHERE `id` = '".(int)$arr_photo['aid']."' LIMIT 1");
$arr_user = user_get($arr_photo['user_id']);
if (!$arr_album || !item_can_view('photo', $arr_photo)) go(URL.'/photos/?id='.$arr_photo['user_id']);
$own = !empty($user_id) && $user_id == $arr_photo['user_id'];

if (!empty($_GET['update']) && $own) {avatar_from_photo($arr_photo); go(URL.'/?id='.$user_id);}
if (!empty($_GET['del_photo']) && item_can_manage('photo', $arr_photo)) {item_delete('photo', $arr_photo); go(URL.'/photos/album.php?id='.$arr_album['id']);}
comments_handle('photo', $arr_photo);
$arr_photo = item_get('photo', $fid);

$title = $arr_album['name'].' :: '.$arr_user['name'].' '.$arr_user['surname'];
require_once '../incfiles/head.php';

$link = '/photos/preview.php?fid='.$fid;
$menu = '';
if ($own) $menu .= a($link.'&update=1', icon('camera').lang('Установить на аватарку','Встановити на аватарку'));
if (item_can_manage('photo', $arr_photo)) $menu .= a($link.'&del_photo=1', icon('trash').lang('Удалить','Видалити'));
if (!$own && !empty($user_id)) $menu .= report_link('photo', $fid);

echo title_back('/photos/album.php?id='.$arr_album['id'], $arr_album['name']);
image_view('photos/'.$arr_photo['user_id'], $arr_photo['name'], image_number('photos_file', "`aid` = '".(int)$arr_album['id']."'", $arr_photo), $arr_album['count_photos'], URL.'/photos/preview.php?id='.$arr_album['id'].'&', $menu, reaction_button('photo', $arr_photo), user_name($arr_photo['user_id']).'<br/>'.vtime($arr_photo['time']));
comments_show('photo', $arr_photo, URL.$link);

require_once '../incfiles/foot.php';
