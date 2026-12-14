<?php

// Інформаційні блоки правої колонки. Набір блоків обирає адміністратор (налаштування info_blocks)

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if ($ajax_query == false) go(URL.'/');

$blocks = explode(',', setting('info_blocks', 'birthdays,friends,groups'));

if (!empty($user_id) && in_array('birthdays', $blocks))
{
	$list = '';
	foreach (array(lang('Сегодня','Сьогодні') => time(), 'Завтра' => time() + 86400) as $when => $t)
	{
		$res = $mysqli->query("SELECT `users`.`id` FROM `friends` JOIN `users` ON `users`.`id` = `friends`.`friend_id` WHERE `friends`.`user_id` = '".$user_id."' AND `users`.`day` = '".date('j', $t)."' AND `users`.`month` = '".date('n', $t)."' AND `users`.`access_info` < 2 AND `users`.`ban` = 0 LIMIT 5");
		while ($arr = $res->fetch_assoc()) $list .= '<div class="info_row">'.user_name($arr['id']).'<br/><span class="time">'.$when.'</span></div>';
	}
	if ($list) echo '<div class="info_block"><div class="title">'.icon('cake').' '.lang('Дни рождения','Дні народження').'</div>'.$list.'</div>';
}

if (!empty($user_id) && in_array('friends', $blocks))
{
	$res = $mysqli->query("SELECT `users`.`id` FROM `friends` JOIN `users` ON `users`.`id` = `friends`.`friend_id` WHERE `friends`.`user_id` = '".$user_id."' AND `users`.`online` = 1 AND `users`.`access_online` < 2 AND `users`.`ban` = 0 ORDER BY `users`.`visit` DESC LIMIT 6");
	if ($res->num_rows)
	{
		echo '<div class="info_block"><div class="title"><a href="'.URL.'/friends/online.php?id='.$user_id.'" onclick="Page.Go(this.href); return false">'.icon('users').' '.lang('Друзья онлайн','Друзі онлайн').'</a></div>';
		while ($arr = $res->fetch_assoc()) echo '<div class="info_row">'.user_name($arr['id']).'</div>';
		echo '</div>';
	}
}

if (in_array('groups', $blocks))
{
	$res = $mysqli->query("SELECT `id`, `name`, `avatar` FROM `groups` WHERE `avatar` != '' AND `avatar` != '0' AND `type` != 1 ORDER BY RAND() LIMIT 2");
	if ($res->num_rows)
	{
		echo '<div class="info_block"><div class="title">'.icon('users-three').' '.lang('Сообщества','Спільноти').'</div>';
		while ($arr = $res->fetch_assoc()) echo '<a class="info_group" href="'.URL.'/groups/?id='.$arr['id'].'" onclick="Page.Go(this.href); return false"><img loading="lazy" src="'.URL.'/files/groups/avatars/'.$arr['id'].'/mini/'.$arr['avatar'].'" alt=""/>'.$arr['name'].'</a>';
		echo '</div>';
	}
}
