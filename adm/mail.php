<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

/*
 * Листування відкривається лише адміністратору і лише там, де один з учасників поскаржився.
 * Показується повідомлення зі скарги та кілька сусідніх; кожен перегляд потрапляє до журналу дій.
 */
adm_need(1);
$id = (int)($_GET['id'] ?? 0);
$arr_msg = db_row("SELECT * FROM `mail_msg` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_msg || !db_count("`reports` WHERE `mod` = 'mail' AND `item_id` = '".$id."'")) go(URL.'/adm/reports.php');
$a = (int)$arr_msg['from_id']; $b = (int)$arr_msg['for_id'];
admin_log('mail_view', '#'.$id.': '.user_name3($a).' - '.user_name3($b));

$title = lang('Сообщение из жалобы','Повідомлення зі скарги');
require_once '../incfiles/head.php';
echo adm_title($title, '/adm/reports.php').'<div class="note">'.lang('Просмотр записан в журнал действий.','Перегляд записано до журналу дій.').'</div>';
$pair = "((`from_id` = '".$a."' AND `for_id` = '".$b."') OR (`from_id` = '".$b."' AND `for_id` = '".$a."'))";
$res = $mysqli->query("(SELECT * FROM `mail_msg` WHERE ".$pair." AND `id` <= '".$id."' ORDER BY `id` DESC LIMIT 6) UNION (SELECT * FROM `mail_msg` WHERE ".$pair." AND `id` > '".$id."' ORDER BY `id` ASC LIMIT 5) ORDER BY `id`");
while ($arr = $res->fetch_assoc()) echo '<div class="'.($arr['id'] == $id ? 'block1' : 'block').'">'.user_name($arr['from_id']).' '.vtime($arr['time']).'<div class="clear"></div><div class="post_text">'.links(smiles($arr['text'])).'</div></div>';

require_once '../incfiles/foot.php';
