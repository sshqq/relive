<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (!empty($_GET['name']))
{
	// Посилання із запису: спершу відео автора запису, потім будь-яке з таким самим id
	$name = esc($_GET['name']);
	$arr_video = db_row("SELECT * FROM `video` WHERE BINARY `name` = '".$name."' ORDER BY `user_id` = '".(int)($_GET['id_user'] ?? 0)."' DESC, `id` ASC LIMIT 1");
	go($arr_video ? URL.'/video/preview.php?id='.$arr_video['id'] : URL.'/');
}
$id = (int)($_GET['id'] ?? 0);
$arr_video = item_get('video', $id);
if (!$arr_video) go(URL.'/');
$arr_user = user_get($arr_video['user_id']);

if (!empty($_GET['del']) && item_can_manage('video', $arr_video)) {item_delete('video', $arr_video); go(URL.'/video/?id='.$arr_video['user_id']);}
comments_handle('video', $arr_video);
$arr_video = item_get('video', $id);

$title = $arr_video['title'];
require_once '../incfiles/head.php';
user_access_page($arr_user, 'media');

$menu = '';
if (item_can_manage('video', $arr_video)) $menu .= a('/video/preview.php?id='.$id.'&del=ok', icon('trash').lang('Удалить','Видалити'));
if (!empty($user_id) && $user_id != $arr_video['user_id']) $menu .= report_link('video', $id);

echo title_back('/video/?id='.$arr_video['user_id'], $arr_video['title']).'<div class="block">'.drop_menu($menu).user_name($arr_video['user_id']).'<br/>'.vtime($arr_video['time']).'<div class="clear"></div>
	<div class="video"><iframe src="https://www.youtube-nocookie.com/embed/'.h($arr_video['name']).'" title="'.$arr_video['title'].'" loading="lazy" allow="encrypted-media; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>
	'.(!empty($arr_video['about']) ? '<div class="post_text">'.links(smiles($arr_video['about'])).'</div>' : '').'
	<div class="post_panel">'.reaction_button('video', $arr_video).'</div></div>';
comments_show('video', $arr_video, URL.'/video/preview.php?id='.$id);

require_once '../incfiles/foot.php';
