<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(1);
$id = (int)$arr_group['id'];
$link = '/groups/adm/banlist.php?id='.$id;

if (!empty($_GET['del']))
{
	db_exec("DELETE FROM `groups_ban` WHERE `group_id` = ? AND `ban_id` = ?", array($id, (int)$_GET['del']));
	db_exec("UPDATE `groups` SET `banlist` = ? WHERE `id` = ?", array(list_del($arr_group['banlist'], $_GET['del']), $id));
	$arr_group = group_get($id, true);
}

$title = lang('Временно заблокированные','Тимчасово заблоковані');
require_once '../../incfiles/head.php';
group_adm_head($arr_group, $title);
echo err($err).ok($ok ?? '');

$q = id_list($arr_group['banlist']);
if (!$q) echo empty_block(lang('Список пуст','Список порожній'), 'prohibit');
list($p, $cp, $start) = page_range(count($q), 20);
foreach (array_slice($q, $start, 20) as $u)
{
	$arr = db_row("SELECT * FROM `groups_ban` WHERE `group_id` = '".$id."' AND `ban_id` = '".$u."' LIMIT 1");
	echo '<div class="block list_row"><div>'.user_name($u).($arr ? '<div class="time">До '.date('d.m.Y H:i', $arr['do']).($arr['text'] ? '. '.lang('Причина','Причина').': '.$arr['text'] : '').'</div>' : '').'</div>'.a($link.'&del='.$u, lang('Разблокировать','Розблокувати'), 'class="button2" id="bg_gray"').'</div>';
}
navi($p, $cp, URL.$link.'&');

require_once '../../incfiles/foot.php';
