<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(2);
$id = (int)$arr_group['id'];
$link = '/groups/adm/wall_photos.php?id='.$id;

$arr = db_row("SELECT * FROM `groups_wall_photos` WHERE `id` = '".(int)($_GET['del'] ?? 0)."' AND `wall_id` = '".$id."' LIMIT 1");
if ($arr)
{
	db_exec("DELETE FROM `groups_wall_photos` WHERE `id` = ?", array($arr['id']));
	db_exec("UPDATE `groups` SET `count_wall_photos` = ? WHERE `id` = ?", array(db_count("`groups_wall_photos` WHERE `wall_id` = '".$id."'"), $id));
	image_delete('groups/wall/'.$id.'/photos', $arr['name']);
	go(URL.$link);
}

$title = lang('Вложения','Вкладення');
require_once '../../incfiles/head.php';
group_adm_head($arr_group, $title);
echo err($err).ok($ok ?? '');

$all = db_count("`groups_wall_photos` WHERE `wall_id` = '".$id."'");
$dir = URL.'/files/groups/wall/'.$id.'/photos/';
$n = (int)($_GET['n'] ?? 0);
if ($n > 0 && $n <= $all)
{
	$arr = db_row("SELECT * FROM `groups_wall_photos` WHERE `wall_id` = '".$id."' ORDER BY `time` DESC, `id` DESC LIMIT ".($n - 1).", 1");
	echo '<div class="block"><div class="post_photos"><a href="'.$dir.$arr['name'].'" onclick="Photo.Open(this.href); return false"><img class="preview" src="'.$dir.'preview/'.$arr['name'].'" alt=""/></a></div>';
	photo_nav($n, $all, URL.$link.'&');
	echo '<div class="form_panel">'.vtime($arr['time']).' '.a($link.'&del='.$arr['id'], icon('trash').lang('Удалить','Видалити'), 'class="button2" id="bg_orange"').'</div></div>';
}
else
{
	if ($all == 0) echo empty_block(lang('Вложений нет','Вкладень немає'), 'images');
	list($p, $cp, $start) = page_range($all, 24);
	$n = $start;
	echo '<div class="photo_grid">';
	$res = $mysqli->query("SELECT * FROM `groups_wall_photos` WHERE `wall_id` = '".$id."' ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 24");
	while ($arr = $res->fetch_assoc()) echo a($link.'&n='.(++$n), '<img loading="lazy" src="'.$dir.'mini/'.$arr['name'].'" alt=""/>');
	echo '</div>';
	navi($p, $cp, URL.$link.'&');
}

require_once '../../incfiles/foot.php';
