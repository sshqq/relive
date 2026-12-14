<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need();

$status = (int)($_GET['status'] ?? 0);
if (!isset(report_statuses()[$status])) $status = 0;

// Рішення щодо скарги: ok - заходів вжито, no - відхилити, del - видалити матеріал
$arr = db_row("SELECT * FROM `reports` WHERE `id` = '".(int)($_GET['id'] ?? 0)."' LIMIT 1");
if ($arr)
{
	$act = !empty($_GET['del']) ? 'del' : (!empty($_GET['ok']) ? 'ok' : (!empty($_GET['no']) ? 'no' : ''));
	if ($act == 'del') report_target_delete($arr['mod'], $arr['item_id']);
	if ($act)
	{
		report_close($arr['mod'], $arr['item_id'], $act == 'no' ? 2 : 1);
		admin_log('report_'.$act, $arr['mod'].' #'.$arr['item_id']);
		go(URL.'/adm/reports.php');
	}
}

$title = lang('Жалобы','Скарги');
require_once '../incfiles/head.php';

$tabs = array();
foreach (report_statuses() as $key => $name) $tabs['/adm/reports.php?status='.$key] = $name.' <b>'.db_count("`reports` WHERE `status` = '".$key."'").'</b>';
echo adm_title($title).tabs($tabs, '/adm/reports.php?status='.$status);

$where = "`reports` WHERE `status` = '".$status."'";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Жалоб нет','Скарг немає'), 'check-circle');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY ".($status ? "`uptime`" : "`time`")." DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc())
{
	$target = report_target($arr['mod'], $arr['item_id'], false);
	$link = '/adm/reports.php?id='.$arr['id'];
	echo '<div class="block"><div class="right">'.vtime($arr['time']).'</div><span class="label">'.(report_reasons()[$arr['reason']] ?? '').'</span> '.lang('от','від').' '.a('/?id='.$arr['user_id'], user_name3($arr['user_id'])).($arr['text'] !== '' ? '<div class="post_text">'.$arr['text'].'</div>' : '');
	if ($target) echo '<div class="quote"><b>'.$target[1].'</b>'.($target[0] ? ', '.a('/?id='.$target[0], user_name3($target[0])) : '').'<br/>'.adm_text($target[3]).'</div>';
	else echo '<div class="quote time">'.lang('Материал уже удален','Матеріал уже видалено').'</div>';
	echo '<div class="form_panel">';
	if ($target && ($arr['mod'] != 'mail' || is_admin())) echo a($target[2], icon('eye').lang('Открыть','Відкрити'), 'class="button2" id="bg_gray"');
	if ($status == 0)
	{
		if ($target && !in_array($arr['mod'], array('users', 'groups', 'mail'))) echo a($link.'&del=1', icon('trash').lang('Удалить материал','Видалити матеріал'), 'class="button2" id="bg_orange"');
		if ($target && $target[0] && can_moderate_user(user_get($target[0]))) echo a('/adm/user.php?id='.$target[0], icon('prohibit').lang('Автор','Автор'), 'class="button2" id="bg_gray"');
		echo a($link.'&ok=1', icon('check').lang('Меры приняты','Заходів вжито'), 'class="button2"').a($link.'&no=1', icon('x').lang('Отклонить','Відхилити'), 'class="button2" id="bg_gray"');
	}
	else if ($arr['admin_id']) echo '<span class="time">'.lang('Рассмотрел(а)','Розглянув(ла)').' '.user_name3($arr['admin_id']).', '.strip_tags(vtime($arr['uptime'])).'</span>';
	echo '</div></div>';
}
navi($p, $cp, URL.'/adm/reports.php?status='.$status.'&');

require_once '../incfiles/foot.php';
