<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Стена','Стіна');
require_once '../incfiles/head.php';
user_access_page($arr_user);

echo '<div class="title"><div class="right">'.$arr_user['count_wall'].'</div><a href="'.URL.'/?id='.$id.'" onclick="Page.Go(this.href); return false">'.$arr_user['name'].' '.$arr_user['surname'].'</a> '.icon('caret-right').' '.lang('Стена','Стіна').'</div>';
wall_list('wall', $id);

require_once '../incfiles/foot.php';
