<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$title = lang('Новости','Новини');
require_once '../incfiles/head.php';
$tabs = array('/feed/' => lang('Друзья','Друзі'), '/feed/groups.php' => lang('Сообщества','Спільноти'), '/feed/photos.php' => 'Фото', '/feed/update.php' => lang('Обновления','Оновлення'), '/feed/search.php' => lang('Поиск','Пошук'));
echo '<div class="title">'.$title.'</div>'.tabs($tabs, '/feed/search.php');

$search = text_limit(check($_REQUEST['search'] ?? ''), 100);
echo '<div class="block2"><form class="search_form" action="'.URL.'/feed/search.php" method="get">
	<input class="input2" type="search" name="search" maxlength="100" value="'.$search.'" placeholder="'.lang('Искать в записях','Шукати в записах').'"/> <button class="button2" type="submit">'.icon('magnifying-glass').lang('Найти','Знайти').'</button></form></div>';
if ($search !== '' && mb_strlen(plain($search)) < 3) echo err(lang('Введите не менее трех символов.','Введіть щонайменше три символи.'));

// Записи з закритих сторінок у пошук не потрапляють
$where = "`wall` JOIN `users` ON `users`.`id` = `wall`.`wall_id` WHERE `users`.`access_page` = 0 AND `users`.`ban` = 0 AND `wall`.`type` = 'post'".(mb_strlen(plain($search)) > 2 ? " AND `wall`.`text` LIKE '%".like($search)."%'" : '');
$all = db_count($where);
if ($all == 0) echo empty_block(lang('По Вашему запросу ничего не найдено','За Вашим запитом нічого не знайдено'), 'magnifying-glass');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT `wall`.* FROM ".$where." ORDER BY `wall`.`time` DESC, `wall`.`id` DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc()) echo post_view('wall', $arr, 0, mb_strlen(plain($search)) > 2 ? $search : '');
navi($p, $cp, URL.'/feed/search.php?'.($search !== '' ? 'search='.urlencode(plain($search)).'&' : ''));

require_once '../incfiles/foot.php';
