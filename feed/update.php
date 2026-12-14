<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$mysqli->query("DELETE FROM `feed` WHERE `time` < '".(time() - 3600 * 24 * 7)."'");

$title = lang('Новости','Новини');
require_once '../incfiles/head.php';
$tabs = array('/feed/' => lang('Друзья','Друзі'), '/feed/groups.php' => lang('Сообщества','Спільноти'), '/feed/photos.php' => 'Фото', '/feed/update.php' => lang('Обновления','Оновлення'), '/feed/search.php' => lang('Поиск','Пошук'));
echo '<div class="title">'.$title.'</div>'.tabs($tabs, '/feed/update.php');

// Хто з друзів кого додав до друзів за останній тиждень
$where = "`friends` JOIN `feed` ON `feed`.`user_id` = `friends`.`friend_id` JOIN `users` ON `users`.`id` = `friends`.`friend_id` WHERE `friends`.`user_id` = '".$user_id."' AND `feed`.`type` = 'friends' AND `users`.`access_friends` < 2";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Обновлений нет','Оновлень немає'), 'arrows-clockwise');
list($p, $cp, $start) = page_range($all, 15);
$res = $mysqli->query("SELECT `feed`.* FROM ".$where." ORDER BY `feed`.`uptime` DESC LIMIT ".$start.", 15");
while ($arr = $res->fetch_assoc())
{
	$list = array();
	foreach (id_list($arr['refid']) as $u) $list[] = a('/?id='.$u, user_name3($u));
	echo '<div class="block">'.user_name($arr['user_id']).'<br/>'.vtime($arr['uptime']).'<div class="post_text">'.icon('user-plus').' '.($arr['sex'] == 2 ? lang('добавила в друзья','додала у друзі') : lang('добавил в друзья','додав у друзі')).': '.implode(', ', $list).'</div></div>';
}
navi($p, $cp, URL.'/feed/update.php?');

require_once '../incfiles/foot.php';
