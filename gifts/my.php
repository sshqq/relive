<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? $user_id);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');
$own = !empty($user_id) && $user_id == $id;

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Подарки','Подарунки');
require_once '../incfiles/head.php';
user_access_page($arr_user, 'groups');

$all = db_count("`gifts_users` WHERE `for_id` = '".$id."'");
echo '<div class="title"><div class="right">'.$all.'</div>'.user_link($arr_user).' '.icon('caret-right').' '.lang('Подарки','Подарунки').'</div>';
if (!empty($user_id) && !$own) echo '<div class="block">'.a('/gifts/?id='.$id, icon('gift').lang('Сделать подарок','Зробити подарунок'), 'class="button2"').'</div>';
if ($all == 0) echo empty_block(lang('Подарков пока нет','Подарунків поки немає'), 'gift');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT `gifts_users`.*, `gifts`.`cat`, `gifts`.`name` FROM `gifts_users` LEFT JOIN `gifts` ON `gifts`.`id` = `gifts_users`.`gift_id` WHERE `gifts_users`.`for_id` = '".$id."' ORDER BY `gifts_users`.`time` DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc())
{
	// type: 0 - публічний, 1 - ім'я і текст бачить лише отримувач, 2 - анонімний, текст бачить отримувач
	$who = $arr['type'] == 0 || ($arr['type'] == 1 && $own) ? user_name($arr['from_id']) : '<b>'.lang('Аноним','Анонім').'</b> ';
	echo '<div class="block">'.$who.'<br/>'.vtime($arr['time']).'<div class="clear"></div>'.($arr['type'] == 0 || $own ? '<div class="post_text">'.smiles($arr['text']).'</div>' : '').'
	<div class="post_photos">'.($arr['name'] ? '<img class="gift_big" loading="lazy" src="'.URL.'/files/gifts/'.$arr['cat'].'/'.$arr['name'].'" alt=""/>' : '<span class="no_image">'.icon('gift').'</span>').'</div></div>';
}
navi($p, $cp, URL.'/gifts/my.php?id='.$id.'&');

require_once '../incfiles/foot.php';
