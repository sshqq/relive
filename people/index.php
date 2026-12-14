<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$title = lang('Люди','Люди');
require_once '../incfiles/head.php';

$act = $_GET['act'] ?? '';
if (!in_array($act, array('online', 'search'))) $act = '';
$search = text_limit(check($_GET['search'] ?? ''), 60);
$region = (int)($_GET['r'] ?? 0);
$sex = (int)($_GET['sex'] ?? 0);

echo '<div class="title">'.$title.'</div>'.tabs(array('/people/' => lang('Новые','Нові'), '/people/?act=online' => 'Онлайн', '/people/?act=search' => lang('Поиск','Пошук')), '/people/'.($act ? '?act='.$act : ''));

$where = "`users` WHERE `ban` = 0";
$order = "`regtime` DESC";
$link = '/people/?';
if ($act == 'online') {$where .= " AND `online` = 1 AND `access_online` = 0"; $order = "`visit` DESC"; $link .= 'act=online&';}
if ($act == 'search')
{
	$order = "`visit` DESC";
	$link .= 'act=search&search='.urlencode(plain($search)).'&r='.$region.'&sex='.$sex.'&';
	echo '<div class="block2"><form class="search_form" action="'.URL.'/people/" method="get"><input type="hidden" name="act" value="search"/>
	<input class="input2" type="search" name="search" maxlength="60" value="'.$search.'" placeholder="'.lang('Имя и фамилия','Ім\'я та прізвище').'"/>
	<select class="input2" name="r">'.options(regions(), $region).'</select>
	<select class="input2" name="sex">'.options(array(lang('Пол','Стать'), lang('Мужской','Чоловіча'), lang('Женский','Жіноча')), $sex).'</select>
	<button class="button2" type="submit">'.icon('magnifying-glass').lang('Найти','Знайти').'</button></form></div>';
	foreach (array_slice(preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY), 0, 4) as $word) $where .= " AND (`name` LIKE '".like($word)."%' OR `surname` LIKE '".like($word)."%')";
	// Область і стать - особисті дані, тож пошук за ними враховує налаштування приватності
	if ($region || $sex) $where .= " AND `access_page` = 0 AND `access_info` = 0";
	if ($region) $where .= " AND `region` = '".$region."'";
	if ($sex) $where .= " AND `sex` = '".$sex."'";
}
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Никого не найдено','Нікого не знайдено'), 'users');
list($p, $cp, $start) = page_range($all, 20);
$res = $mysqli->query("SELECT `id` FROM ".$where." ORDER BY ".$order." LIMIT ".$start.", 20");
while ($arr = $res->fetch_assoc()) echo friend_row($arr['id']);
navi($p, $cp, URL.$link);

require_once '../incfiles/foot.php';
