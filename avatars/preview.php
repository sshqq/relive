<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

// Аватарку відкривають за номером (fid), назвою файла (fname) або порядковим номером користувача (id та n)
if (!empty($_GET['fname'])) $arr_ava = db_row("SELECT * FROM `avatars` WHERE `name` = '".esc($_GET['fname'])."' LIMIT 1");
else if (!empty($_GET['fid'])) $arr_ava = item_get('avatar', (int)$_GET['fid']);
else $arr_ava = db_row("SELECT * FROM `avatars` WHERE `user_id` = '".(int)($_GET['id'] ?? 0)."' ORDER BY `time` DESC, `id` DESC LIMIT ".max(0, (int)($_GET['n'] ?? 1) - 1).", 1");
if (!$arr_ava) go(URL.'/');

$fid = (int)$arr_ava['id'];
$arr_user = user_get($arr_ava['user_id']);
$own = !empty($user_id) && $user_id == $arr_ava['user_id'];

if (!empty($_GET['update']) && $own) {db_exec("UPDATE `users` SET `avatar` = ? WHERE `id` = ?", array($arr_ava['name'], $user_id)); go(URL.'/?id='.$user_id);}
if (!empty($_GET['del_avatar']) && item_can_manage('avatar', $arr_ava)) {item_delete('avatar', $arr_ava); go(URL.'/avatars/?id='.$arr_ava['user_id']);}
comments_handle('avatar', $arr_ava);
$arr_ava = item_get('avatar', $fid);

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Просмотр аватарки','Перегляд аватарки');
require_once '../incfiles/head.php';
user_access_page($arr_user, 'photos');

$link = '/avatars/preview.php?fid='.$fid;
$menu = '';
if ($own && $user['avatar'] != $arr_ava['name']) $menu .= a($link.'&update=1', icon('camera').lang('Установить на аватарку','Встановити на аватарку'));
if (item_can_manage('avatar', $arr_ava)) $menu .= a($link.'&del_avatar=1', icon('trash').lang('Удалить','Видалити'));
if (!$own && !empty($user_id)) $menu .= report_link('avatar', $fid);

echo title_back('/avatars/?id='.$arr_ava['user_id'], 'Аватарки');
$where = "`user_id` = '".(int)$arr_ava['user_id']."'";
image_view('avatars/'.$arr_ava['user_id'], $arr_ava['name'], image_number('avatars', $where, $arr_ava), db_count("`avatars` WHERE ".$where), URL.'/avatars/preview.php?id='.$arr_ava['user_id'].'&', $menu, reaction_button('avatar', $arr_ava), user_name($arr_ava['user_id']).'<br/>'.vtime($arr_ava['time']));
comments_show('avatar', $arr_ava, URL.$link);

require_once '../incfiles/foot.php';
