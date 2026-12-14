<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? $user_id);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Друзья','Друзі');
require_once '../incfiles/head.php';
user_access_page($arr_user, 'friends');

$link = '/friends/?id='.$id;
echo friends_tabs($arr_user, $link);
$where = "`friends` WHERE `friends`.`user_id` = '".$id."'";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Друзей пока нет','Друзів поки немає'), 'users');
list($p, $cp, $start) = page_range($all, 20);
$res = $mysqli->query("SELECT `friends`.`friend_id` FROM ".$where." ORDER BY `friends`.`time` DESC LIMIT ".$start.", 20");
while ($arr = $res->fetch_assoc()) echo friend_row($arr['friend_id']);
navi($p, $cp, URL.$link.'&');

require_once '../incfiles/foot.php';
