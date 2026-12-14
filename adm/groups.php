<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need();

$search = text_limit(check($_GET['search'] ?? ''), 100);
$link = '/adm/groups.php?search='.urlencode(plain($search));

// Видалення групи незворотне, тому доступне лише адміністратору і після окремого підтвердження
$arr = is_admin() ? group_get((int)($_GET['id'] ?? 0)) : null;
if ($arr && ($_POST['confirm'] ?? '') == 'yes')
{
	group_delete($arr);
	admin_log('group_del', '#'.$arr['id'].' '.plain($arr['name']));
	go(URL.'/adm/groups.php');
}

$title = lang('Сообщества','Спільноти');
require_once '../incfiles/head.php';
if ($arr)
{
	echo adm_title(lang('Удалить сообщество','Видалити спільноту'), '/adm/groups.php').'<form class="js_form block" method="post" action="'.URL.'/adm/groups.php?id='.$arr['id'].'">'.group_name($arr['id']).'
	<p>'.lang('Будут удалены все записи, темы форума, аватарки и вложения сообщества. Восстановить их будет нельзя.','Буде видалено всі записи, теми форуму, аватарки та вкладення спільноти. Відновити їх буде неможливо.').'</p>
	<input type="hidden" name="confirm" value="yes"/><input class="button2" id="bg_orange" type="submit" value="'.lang('Удалить навсегда','Видалити назавжди').'"/> '.a('/adm/groups.php', lang('Отменить','Скасувати'), 'class="button2" id="bg_gray"').'</form>';
	require_once '../incfiles/foot.php'; exit;
}

echo adm_title($title).'<div class="block2"><form class="search_form" action="'.URL.'/adm/groups.php" method="get">
	<input class="input2" type="search" name="search" maxlength="100" value="'.$search.'" placeholder="'.lang('Название','Назва').'"/> <button class="button2" type="submit">'.icon('magnifying-glass').lang('Найти','Знайти').'</button></form></div>';
$where = "`groups`".($search !== '' ? " WHERE `name` LIKE '%".like($search)."%'" : '');
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Ничего не найдено','Нічого не знайдено'), 'users-three');
list($p, $cp, $start) = page_range($all, 20);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC LIMIT ".$start.", 20");
while ($arr = $res->fetch_assoc()) echo '<div class="block list_row"><div>'.group_name($arr['id']).'</div><div class="row_buttons">'.(is_admin() ? a('/groups/adm/?id='.$arr['id'], icon('gear'), 'class="button3" title="'.lang('Управление','Керування').'"').a('/adm/groups.php?id='.$arr['id'], icon('trash'), 'class="button3" title="'.lang('Удалить','Видалити').'"') : '').'</div></div>';
navi($p, $cp, URL.$link.'&');

require_once '../incfiles/foot.php';
