<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$title = lang('Новости','Новини');
require_once '../incfiles/head.php';
$tabs = array('/feed/' => lang('Друзья','Друзі'), '/feed/groups.php' => lang('Сообщества','Спільноти'), '/feed/photos.php' => 'Фото', '/feed/update.php' => lang('Обновления','Оновлення'), '/feed/search.php' => lang('Поиск','Пошук'));
echo '<div class="title">'.$title.'</div>'.tabs($tabs, '/feed/groups.php');

$where = "`groups_wall` WHERE `wall_id` IN (".id_list_sql(my_groups($user_id)).")";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Здесь появятся записи Ваших сообществ','Тут з\'являться записи Ваших спільнот').'<br/><br/>'.a('/groups/all_groups.php', lang('Найти сообщества','Знайти спільноти'), 'class="button2"'), 'users-three');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc()) echo post_view('group_wall', $arr, 0, '', true);
navi($p, $cp, URL.'/feed/groups.php?');

require_once '../incfiles/foot.php';
