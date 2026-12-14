<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$tabs = array(
	''     => array(lang('Все','Усі'), ""),
	'like' => array(lang('Реакции','Реакції'), " AND `type` = 'like'"),
	'comm' => array(lang('Комментарии','Коментарі'), " AND `type` IN ('comm', 're_comm')"),
	'chat' => array(lang('Мини-чат','Міні-чат'), " AND `mod` = 'chat'"),
);
$act = isset($tabs[$_GET['act'] ?? '']) ? ($_GET['act'] ?? '') : '';

// Сповіщення зберігаються тиждень
$mysqli->query("DELETE FROM `notifications` WHERE `type` != 'new_friend' AND `time` < '".(time() - 3600 * 24 * 7)."'");
if ($user['notifications_journal'] > 0) {$mysqli->query("UPDATE `users` SET `notifications_journal` = 0 WHERE `id` = '".$user_id."' LIMIT 1"); $user['notifications_journal'] = 0;}

$title = lang('Уведомления','Сповіщення');
require_once '../incfiles/head.php';

echo '<div class="title">'.$title.'</div><div class="tabs">';
foreach ($tabs as $key => $t) echo '<a'.($act == $key ? ' class="tab_on"' : '').' href="'.URL.'/user/journal.php'.($key ? '?act='.$key : '').'" onclick="Page.Go(this.href); return false">'.$t[0].'</a>';
echo '</div>';

$where = "`notifications` WHERE `for_id` = '".$user_id."'".$tabs[$act][1];
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Уведомлений нет','Сповіщень немає'), 'bell');
else
{
	list($p, $cp, $start) = page_range($all, 15);
	$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 15");
	while ($arr = $res->fetch_assoc()) echo notifications_journal($arr, 'list');
	$mysqli->query("UPDATE `notifications` SET `new` = 0 WHERE `for_id` = '".$user_id."' AND `new` = 1");
	navi($p, $cp, URL.'/user/journal.php?'.($act ? 'act='.$act.'&' : ''));
}

require_once '../incfiles/foot.php';
