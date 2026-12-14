<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$title = lang('Музыка','Музика');
$search = text_limit(check($_GET['search'] ?? ''), 100);
require_once '../incfiles/head.php';

echo '<div class="title">'.$title.'</div>
	<div class="block2"><form class="search_form" data-page="1" action="'.URL.'/audio/search.php" method="get">
	<input class="input2" name="search" value="'.stripslashes($search).'" maxlength="100" placeholder="'.lang('Исполнитель или название','Виконавець або назва').'"/>
	<button class="button2" type="submit" title="'.lang('Найти','Знайти').'">'.icon('magnifying-glass').'</button></form></div>';

$like = like($search);
$where = "`audio`".($search !== '' ? " WHERE `artist` LIKE '%".$like."%' OR `name` LIKE '%".$like."%'" : '');
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Ничего не найдено','Нічого не знайдено'), 'music-notes');
else
{
	list($p, $cp, $start) = page_range($all, 15);
	$res = $mysqli->query("SELECT `id` FROM ".$where." ORDER BY `time` DESC LIMIT ".$start.", 15");
	while ($arr = $res->fetch_assoc()) echo '<div class="block">'.(!empty($user_id) ? '<a class="right" href="'.URL.'/ajax/addtrack.php?id='.$arr['id'].'" title="'.lang('Добавить к себе','Додати до себе').'" onclick="Audio.AddTrack('.$arr['id'].'); return false">'.icon('plus').'</a>' : '').track($arr['id']).'</div>';
	navi($p, $cp, URL.'/audio/search.php?'.($search !== '' ? 'search='.urlencode($_GET['search']).'&' : ''));
}

require_once '../incfiles/foot.php';
