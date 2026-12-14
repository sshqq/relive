<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

// Аватарку відкривають за номером (fid), назвою файла (fname) або порядковим номером у спільноті (id та n)
if (!empty($_GET['fname'])) $arr_ava = db_row("SELECT * FROM `groups_avatars` WHERE `name` = '".esc($_GET['fname'])."' LIMIT 1");
else if (!empty($_GET['fid'])) $arr_ava = item_get('group_avatar', (int)$_GET['fid']);
else $arr_ava = db_row("SELECT * FROM `groups_avatars` WHERE `group_id` = '".(int)($_GET['id'] ?? 0)."' ORDER BY `time` DESC, `id` DESC LIMIT ".max(0, (int)($_GET['n'] ?? 1) - 1).", 1");
if (!$arr_ava) go(URL.'/');

$id = (int)$arr_ava['group_id'];
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/');
$admin = group_role($arr_group) >= 2;

if (!empty($_GET['update']) && $admin) {db_exec("UPDATE `groups` SET `avatar` = ? WHERE `id` = ?", array($arr_ava['name'], $id)); go(URL.'/groups/?id='.$id);}
if (!empty($_GET['del_avatar']) && item_can_manage('group_avatar', $arr_ava)) {item_delete('group_avatar', $arr_ava); go(URL.'/groups/avatars/?id='.$id);}

$title = $arr_group['name'].' :: '.lang('Просмотр аватарки','Перегляд аватарки');
require_once '../../incfiles/head.php';
group_access($arr_group);

$all = db_count("`groups_avatars` WHERE `group_id` = '".$id."'");
$n = db_count("`groups_avatars` WHERE `group_id` = '".$id."' AND (`time` > '".$arr_ava['time']."' OR (`time` = '".$arr_ava['time']."' AND `id` > '".$arr_ava['id']."'))") + 1;
$link = '/groups/avatars/preview.php?fid='.$arr_ava['id'];
$dir = URL.'/files/groups/avatars/'.$id.'/';
$menu = '';
if ($admin && $arr_group['avatar'] != $arr_ava['name']) $menu .= a($link.'&update=1', icon('camera').lang('Установить на аватарку','Встановити на аватарку'));
if (item_can_manage('group_avatar', $arr_ava)) $menu .= a($link.'&del_avatar=1', icon('trash').lang('Удалить','Видалити'));
if (!$admin && !empty($user_id)) $menu .= report_link('group_avatar', $arr_ava['id']);

echo title_back('/groups/avatars/?id='.$id, $arr_group['name'].' '.icon('caret-right').' Аватарки').'<div class="block">'.drop_menu($menu).vtime($arr_ava['time']).'<div class="clear"></div>
	<div class="post_photos"><a href="'.$dir.$arr_ava['name'].'" onclick="Photo.Open(this.href); return false"><img class="preview" src="'.$dir.'preview/'.$arr_ava['name'].'" alt=""/></a></div>';
photo_nav($n, $all, URL.'/groups/avatars/preview.php?id='.$id.'&');
echo '<div class="post_panel">'.reaction_button('group_avatar', $arr_ava).'</div></div>';

require_once '../../incfiles/foot.php';
