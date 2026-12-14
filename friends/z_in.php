<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
if (!empty($_GET['ok'])) friend_accept((int)$_GET['ok']);
if (!empty($_GET['no'])) friend_request_del((int)$_GET['no'], $user_id);
$title = lang('Друзья','Друзі').' :: '.lang('Заявки','Заявки');
require_once '../incfiles/head.php';
echo friends_tabs(db_row("SELECT * FROM `users` WHERE `id` = '".$user_id."' LIMIT 1"), '/friends/z_in.php');

$where = "`notifications` WHERE `for_id` = '".$user_id."' AND `mod` = 'friends' AND `type` = 'new_friend'";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Новых заявок нет','Нових заявок немає'), 'user-plus');
list($p, $cp, $start) = page_range($all, 20);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC LIMIT ".$start.", 20");
while ($arr = $res->fetch_assoc()) echo '<div class="block list_row">'.user_name($arr['from_id'], 1, 2).a('/friends/z_in.php?ok='.$arr['from_id'], icon('check').lang('Принять','Прийняти'), 'class="button2"').a('/friends/z_in.php?no='.$arr['from_id'], icon('x').lang('Отклонить','Відхилити'), 'class="button2" id="bg_gray"').'</div>';
navi($p, $cp, URL.'/friends/z_in.php?');

require_once '../incfiles/foot.php';
