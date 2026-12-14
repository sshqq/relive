<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$title = lang('Сообщества','Спільноти');
require_once '../incfiles/head.php';

$search = text_limit(check($_GET['search'] ?? ''), 100);
$category = (int)($_GET['category'] ?? 0);
$where = "`groups` WHERE 1".($search !== '' ? " AND `name` LIKE '%".like($search)."%'" : '').($category ? " AND `category` = '".$category."'" : '');

$categories = array(0 => lang('Все темы','Усі теми'));
$res = $mysqli->query("SELECT * FROM `groups_category` ORDER BY `id`");
while ($arr = $res->fetch_assoc()) $categories[$arr['id']] = lang($arr['ru_name'], $arr['ua_name']);

$all = db_count($where);
echo '<div class="title"><div class="right">'.$all.'</div>'.$title.'</div><div class="block2"><form class="search_form" action="'.URL.'/groups/all_groups.php" method="get">
	<input class="input2" type="search" name="search" maxlength="100" value="'.$search.'" placeholder="'.lang('Название','Назва').'"/>
	<select class="input2" name="category">'.options($categories, $category).'</select>
	<button class="button2" type="submit">'.icon('magnifying-glass').lang('Найти','Знайти').'</button></form></div>';
if ($all == 0) echo empty_block(lang('Сообществ не найдено','Спільнот не знайдено'), 'users-three');
list($p, $cp, $start) = page_range($all, 15);
$res = $mysqli->query("SELECT `id` FROM ".$where." ORDER BY `count_users` DESC, `id` DESC LIMIT ".$start.", 15");
while ($arr = $res->fetch_assoc()) echo '<div class="block">'.group_name($arr['id']).'</div>';
navi($p, $cp, URL.'/groups/all_groups.php?search='.urlencode(plain($search)).'&category='.$category.'&');

require_once '../incfiles/foot.php';
