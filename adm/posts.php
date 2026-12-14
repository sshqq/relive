<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need();

$mod = ($_GET['mod'] ?? '') == 'group_wall' ? 'group_wall' : 'wall';
$table = item_mods()[$mod]['table'];
$search = text_limit(check($_GET['search'] ?? ''), 100);
$link = '/adm/posts.php?mod='.$mod.($search !== '' ? '&search='.urlencode(plain($search)) : '');

if (!empty($_GET['del']) && ($arr = item_get($mod, (int)$_GET['del'])))
{
	item_delete($mod, $arr);
	admin_log('post_del', $mod.' #'.$arr['id'].', '.user_name3($arr['user_id']));
	go(URL.$link.'&p='.(int)($_GET['p'] ?? 1));
}

$title = lang('Модерация записей','Модерація записів');
require_once '../incfiles/head.php';
echo adm_title($title).tabs(array('/adm/posts.php?mod=wall' => lang('Стены пользователей','Стіни користувачів'), '/adm/posts.php?mod=group_wall' => lang('Сообщества','Спільноти')), '/adm/posts.php?mod='.$mod).'
	<div class="block2"><form class="search_form" action="'.URL.'/adm/posts.php" method="get"><input type="hidden" name="mod" value="'.$mod.'"/>
	<input class="input2" type="search" name="search" maxlength="100" value="'.$search.'" placeholder="'.lang('Текст записи','Текст запису').'"/> <button class="button2" type="submit">'.icon('magnifying-glass').lang('Найти','Знайти').'</button></form></div>';

$where = "`".$table."`".($search !== '' ? " WHERE `text` LIKE '%".like($search)."%'" : '');
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Ничего не найдено','Нічого не знайдено'), 'newspaper');
list($p, $cp, $start) = page_range($all, 20);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 20");
while ($arr = $res->fetch_assoc()) echo '<div class="block list_row"><div>'.a('/?id='.$arr['user_id'], '<b>'.user_name3($arr['user_id']).'</b>').' '.vtime($arr['time']).'<br/>'.adm_text($arr['text']).'</div><div class="row_buttons">'
	.a('/'.item_mods()[$mod]['view'].$arr['id'], icon('eye'), 'class="button3" title="'.lang('Открыть','Відкрити').'"').a($link.'&p='.$p.'&del='.$arr['id'], icon('trash'), 'class="button3" title="'.lang('Удалить','Видалити').'"').'</div></div>';
navi($p, $cp, URL.$link.'&');

require_once '../incfiles/foot.php';
