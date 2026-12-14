<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
if (!empty($_GET['del_z'])) friend_request_del($user_id, (int)$_GET['del_z']);
$title = lang('Друзья','Друзі').' :: '.lang('Заявки','Заявки');
require_once '../incfiles/head.php';
echo friends_tabs(db_row("SELECT * FROM `users` WHERE `id` = '".$user_id."' LIMIT 1"), '/friends/z_out.php');

$where = "`notifications` WHERE `from_id` = '".$user_id."' AND `mod` = 'friends' AND `type` = 'new_friend'";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Исходящих заявок нет','Вихідних заявок немає'), 'user-plus');
list($p, $cp, $start) = page_range($all, 20);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC LIMIT ".$start.", 20");
while ($arr = $res->fetch_assoc()) echo '<div class="block list_row">'.user_name($arr['for_id'], 1, 2).a('/friends/z_out.php?del_z='.$arr['for_id'], icon('x').lang('Отменить','Скасувати'), 'class="button2" id="bg_gray"').'</div>';
navi($p, $cp, URL.'/friends/z_out.php?');

require_once '../incfiles/foot.php';
