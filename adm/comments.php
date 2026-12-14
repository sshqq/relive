<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need();

$mods = array('wall' => lang('Стены','Стіни'), 'group_wall' => lang('Сообщества','Спільноти'), 'photo' => 'Фото', 'avatar' => 'Аватарки', 'video' => lang('Видео','Відео'));
$mod = isset($mods[$_GET['mod'] ?? '']) ? $_GET['mod'] : 'wall';
$info = item_mods()[$mod];
$search = text_limit(check($_GET['search'] ?? ''), 100);
$link = '/adm/comments.php?mod='.$mod.($search !== '' ? '&search='.urlencode(plain($search)) : '');

if (!empty($_GET['del']) && ($arr = db_row("SELECT * FROM `".$info['comm']."` WHERE `id` = '".(int)$_GET['del']."' LIMIT 1")))
{
	comment_delete($mod, $arr);
	admin_log('comm_del', $mod.' #'.$arr['id'].', '.user_name3($arr['user_id']));
	go(URL.$link.'&p='.(int)($_GET['p'] ?? 1));
}

$title = lang('Модерация комментариев','Модерація коментарів');
require_once '../incfiles/head.php';
$tabs = array();
foreach ($mods as $key => $name) $tabs['/adm/comments.php?mod='.$key] = $name;
echo adm_title($title).tabs($tabs, '/adm/comments.php?mod='.$mod).'
	<div class="block2"><form class="search_form" action="'.URL.'/adm/comments.php" method="get"><input type="hidden" name="mod" value="'.$mod.'"/>
	<input class="input2" type="search" name="search" maxlength="100" value="'.$search.'" placeholder="'.lang('Текст комментария','Текст коментаря').'"/> <button class="button2" type="submit">'.icon('magnifying-glass').lang('Найти','Знайти').'</button></form></div>';

$where = "`".$info['comm']."`".($search !== '' ? " WHERE `text` LIKE '%".like($search)."%'" : '');
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Ничего не найдено','Нічого не знайдено'), 'chat-circle-dots');
list($p, $cp, $start) = page_range($all, 20);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 20");
while ($arr = $res->fetch_assoc()) echo '<div class="block list_row"><div>'.a('/?id='.$arr['user_id'], '<b>'.user_name3($arr['user_id']).'</b>').' '.vtime($arr['time']).'<br/>'.adm_text($arr['text']).'</div><div class="row_buttons">'
	.a('/'.$info['view'].$arr[$info['key']], icon('eye'), 'class="button3" title="'.lang('Открыть','Відкрити').'"').a($link.'&p='.$p.'&del='.$arr['id'], icon('trash'), 'class="button3" title="'.lang('Удалить','Видалити').'"').'</div></div>';
navi($p, $cp, URL.$link.'&');

require_once '../incfiles/foot.php';
