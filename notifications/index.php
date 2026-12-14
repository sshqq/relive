<?php

/*
 * Лічильники меню та спливаючі сповіщення. Сторінка запитує їх кожні 10 секунд (jscript/page.js).
 */

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

header('Content-Type: application/json; charset=utf-8');
if (empty($user_id) || $ajax_query == false) die('{}');

// Нові записи друзів і спільнот рахуємо не частіше ніж раз на хвилину
if ($user['notifications_feed_uptime'] < time() - 60)
{
	$since = (int)$user['notifications_feed_uptime'];
	$new = 0;
	if ($since > 0)
	{
		$new = (int)(db_row("SELECT COUNT(*) AS `n` FROM `friends` JOIN `wall` ON `friends`.`friend_id` = `wall`.`user_id` AND `wall`.`wall_id` = `wall`.`user_id` WHERE `friends`.`user_id` = '".$user_id."' AND `wall`.`time` > '".$since."'")['n'] ?? 0);
		$new += db_count("`groups_wall` WHERE `wall_id` IN (".id_list_sql(my_groups($user_id)).") AND `user_id` != '".$user_id."' AND `time` > '".$since."'");
	}
	$mysqli->query("UPDATE `users` SET `notifications_feed_uptime` = '".time()."', `notifications_feed` = `notifications_feed` + ".$new." WHERE `id` = '".$user_id."' LIMIT 1");
	$user['notifications_feed'] += $new;
}

$blocks = array();

// Показуємо лише те, що з'явилося після попереднього запиту цієї сесії
$last_n = (int)(db_row("SELECT MAX(`id`) AS `id` FROM `notifications` WHERE `for_id` = '".$user_id."'")['id'] ?? 0);
if (isset($_SESSION['last_n']) && $last_n > $_SESSION['last_n'])
{
	$where = ($_GET['location'] ?? '') == 'chat' ? " AND `mod` != 'chat'" : '';
	$res = $mysqli->query("SELECT * FROM `notifications` WHERE `for_id` = '".$user_id."' AND `id` > '".(int)$_SESSION['last_n']."'".$where." ORDER BY `id` DESC LIMIT 3");
	while ($arr = $res->fetch_assoc()) $blocks[] = notifications_journal($arr, 'notifications');
}
$_SESSION['last_n'] = $last_n;

$last_m = (int)(db_row("SELECT MAX(`id`) AS `id` FROM `mail_msg` WHERE `for_id` = '".$user_id."'")['id'] ?? 0);
if (isset($_SESSION['last_m']) && $last_m > $_SESSION['last_m'])
{
	$res = $mysqli->query("SELECT * FROM `mail_msg` WHERE `for_id` = '".$user_id."' AND `np` = 1 AND `id` > '".(int)$_SESSION['last_m']."' AND `from_id` != '".(int)($_GET['id'] ?? 0)."' ORDER BY `id` DESC LIMIT 3");
	while ($arr = $res->fetch_assoc()) $blocks[] = '<div class="block_notification"><a class="right" href="#" title="'.lang('Закрыть','Закрити').'" onclick="Notifications.Close(this); return false">'.icon('x').'</a>'.user_name($arr['from_id']).'<div class="journal_text"><a href="'.URL.'/mail/?id='.$arr['from_id'].'" onclick="Page.Go(this.href); return false">'.(no_tags($arr['text']) !== '' ? smiles(text_limit($arr['text'], 100)) : icon('paperclip').' '.lang('Вложение','Вкладення')).'</a></div></div>';
}
$_SESSION['last_m'] = $last_m;

echo json_encode(array(
	'counts' => array('feed' => count_label('feed'), 'friends' => count_label('friends'), 'mail' => count_label('mail'), 'journal' => count_label('journal')),
	'blocks' => $blocks,
), JSON_UNESCAPED_UNICODE);
