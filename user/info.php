<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? $user_id);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Информация','Інформація');
require_once '../incfiles/head.php';
user_access_page($arr_user);

echo title_back('/?id='.$id, $arr_user['name'].' '.$arr_user['surname']).user_info_full($arr_user).'<div class="block"><span class="time">'.lang('На сайте с','На сайті з').' '.date('d.m.Y', $arr_user['regtime']).'</span></div>';

require_once '../incfiles/foot.php';
