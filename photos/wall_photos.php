<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$target = attach_target();
$where = "`wall_photos` WHERE `user_id` = '".$user_id."'";

// Файл лишається на місці: він потрібен записам, до яких прикріплений
if (!empty($_GET['del']))
{
	db_exec("DELETE FROM `wall_photos` WHERE `id` = ? AND `user_id` = ?", array((int)$_GET['del'], $user_id));
	db_exec("UPDATE `users` SET `count_wall_photos` = ? WHERE `id` = ?", array(db_count($where), $user_id));
	go(URL.'/photos/wall_photos.php');
}

$title = lang('Вложения','Вкладення');
require_once '../incfiles/head.php';
$all = db_count($where);
$n = (int)($_GET['n'] ?? 0);
echo title_back($n ? '/photos/wall_photos.php' : '/photos/?id='.$user_id.$target, $title, (string)$all);
if ($n > 0 && $n <= $all)
{
	$arr = db_row("SELECT * FROM ".$where." ORDER BY `time` DESC, `id` DESC LIMIT ".($n - 1).", 1");
	image_view('wall/'.$user_id.'/photos', $arr['name'], $n, $all, URL.'/photos/wall_photos.php?', a('/photos/wall_photos.php?del='.$arr['id'], icon('x').lang('Убрать из альбома','Прибрати з альбому')), '', vtime($arr['time']));
}
else
{
	if ($all == 0) echo empty_block(lang('Здесь появятся фотографии из Ваших записей','Тут з\'являться фотографії з Ваших записів'), 'images');
	list($p, $cp, $start) = page_range($all, 30);
	$n = $start;
	echo '<div class="photo_grid">';
	$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 30");
	while ($arr = $res->fetch_assoc()) {$n++; echo a($target ? '/photos/select.php?album=wall_photos&fid='.$arr['id'].$target : '/photos/wall_photos.php?n='.$n, '<img loading="lazy" src="'.URL.'/files/wall/'.$user_id.'/photos/mini/'.$arr['name'].'" alt=""/>');}
	echo '</div>';
	navi($p, $cp, URL.'/photos/wall_photos.php?'.ltrim($target.'&', '&'));
}

require_once '../incfiles/foot.php';
