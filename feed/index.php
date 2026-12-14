<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
// Старі посилання на записи спільнот
if (($_GET['act'] ?? '') == 'groups') go(URL.'/feed/groups.php');
if ($user['notifications_feed'] > 0) {$mysqli->query("UPDATE `users` SET `notifications_feed` = 0 WHERE `id` = '".$user_id."' LIMIT 1"); $user['notifications_feed'] = 0;}

$title = lang('Новости','Новини');
require_once '../incfiles/head.php';
$tabs = array('/feed/' => lang('Друзья','Друзі'), '/feed/groups.php' => lang('Сообщества','Спільноти'), '/feed/photos.php' => 'Фото', '/feed/update.php' => lang('Обновления','Оновлення'), '/feed/search.php' => lang('Поиск','Пошук'));
echo '<div class="title">'.$title.'</div>'.tabs($tabs, '/feed/');

// Записи друзів на власних стінах, найсвіжіші зверху
$where = "`friends` JOIN `wall` ON `wall`.`user_id` = `friends`.`friend_id` AND `wall`.`wall_id` = `wall`.`user_id` WHERE `friends`.`user_id` = '".$user_id."'";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Здесь появятся записи Ваших друзей','Тут з\'являться записи Ваших друзів').'<br/><br/>'.a('/people/', lang('Найти друзей','Знайти друзів'), 'class="button2"'), 'newspaper');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT `wall`.* FROM ".$where." ORDER BY `wall`.`time` DESC, `wall`.`id` DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc()) echo post_view('wall', $arr);
navi($p, $cp, URL.'/feed/?');

require_once '../incfiles/foot.php';
