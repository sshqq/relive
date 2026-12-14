<?php

/*
 * Друзі та заявки. Заявка - це сповіщення mod = friends, type = new_friend.
 */

// Чи надіслав $from заявку користувачу $for
function friend_request($from, $for) {
	return db_count("`notifications` WHERE `from_id` = '".(int)$from."' AND `for_id` = '".(int)$for."' AND `mod` = 'friends' AND `type` = 'new_friend'") > 0;
}

// Лічильники рахуються заново, тому не збиваються
function friends_recount($id) {
	$id = (int)$id;
	db_exec("UPDATE `users` SET `count_friends` = ?, `notifications_friends` = ? WHERE `id` = ?", array(db_count("`friends` WHERE `user_id` = '".$id."'"), db_count("`notifications` WHERE `for_id` = '".$id."' AND `mod` = 'friends' AND `type` = 'new_friend'"), $id));
}

function friend_request_del($from, $for) {
	db_exec("DELETE FROM `notifications` WHERE `from_id` = ? AND `for_id` = ? AND `mod` = 'friends' AND `type` = 'new_friend'", array($from, $for));
	friends_recount($for);
}

function friend_request_send($id) {
	global $user_id, $user;
	$id = (int)$id;
	if ($id == $user_id || is_friend($user_id, $id) || user_get($id)['id'] == 0 || user_get($id)['ban'] == 1) return;
	// Зустрічна заявка означає згоду
	if (friend_request($id, $user_id)) {friend_accept($id); return;}
	if (friend_request($user_id, $id)) return;
	db_exec("INSERT INTO `notifications` SET `for_id` = ?, `from_id` = ?, `sex` = ?, `mod` = 'friends', `type` = 'new_friend', `refid` = ?, `time` = ?, `new` = 1", array($id, $user_id, (int)$user['sex'], $user_id, time()));
	db_exec("UPDATE `users` SET `notifications` = 1 WHERE `id` = ?", array($id));
	friends_recount($id);
}

function friend_accept($id) {
	global $user_id;
	$id = (int)$id;
	if (!friend_request($id, $user_id) || user_get($id)['id'] == 0) return;
	foreach (array(array($user_id, $id), array($id, $user_id)) as $pair)
	{
		if (db_count("`friends` WHERE `user_id` = '".(int)$pair[0]."' AND `friend_id` = '".(int)$pair[1]."'")) continue;
		db_exec("INSERT INTO `friends` SET `user_id` = ?, `friend_id` = ?, `online` = ?, `time` = ?", array($pair[0], $pair[1], (int)(user_get($pair[1])['visit'] ?? 0), time()));
		friend_feed($pair[0], $pair[1]);
	}
	friend_request_del($id, $user_id);
	friends_recount($id);
	friends_recount($user_id);
	notify($id, 'friends', 'add_friend', $user_id);
}

function friend_del($id) {
	global $user_id;
	db_exec("DELETE FROM `friends` WHERE (`user_id` = ? AND `friend_id` = ?) OR (`user_id` = ? AND `friend_id` = ?)", array($user_id, $id, $id, $user_id));
	friends_recount($id);
	friends_recount($user_id);
}

// Запис "додав у друзі" для стрічки оновлень. За 6 годин нові друзі об'єднуються в один запис
function friend_feed($id, $friend) {
	$arr = db_row("SELECT * FROM `feed` WHERE `user_id` = '".(int)$id."' AND `type` = 'friends' AND `time` > '".(time() - 3600 * 6)."' LIMIT 1");
	if ($arr) db_exec("UPDATE `feed` SET `refid` = ?, `uptime` = ? WHERE `id` = ?", array(list_add($arr['refid'], $friend), time(), $arr['id']));
	else db_exec("INSERT INTO `feed` SET `user_id` = ?, `sex` = ?, `refid` = ?, `type` = 'friends', `uptime` = ?, `time` = ?", array($id, (int)user_get($id)['sex'] ?: 1, '|'.(int)$friend.'|', time(), time()));
}

// Кнопка на сторінці користувача
function friend_button($id) {
	global $user_id;
	if (empty($user_id) || $user_id == $id) return '';
	if (is_friend($user_id, $id)) return a('/friends/del.php?del='.$id, icon('user-minus').'<b>'.lang('Удалить из друзей','Видалити з друзів').'</b>', 'class="button2" id="bg_gray"');
	if (friend_request($id, $user_id)) return a('/friends/z_in.php?ok='.$id, icon('user-check').'<b>'.lang('Принять заявку','Прийняти заявку').'</b>', 'class="button2"');
	if (friend_request($user_id, $id)) return a('/friends/z_out.php?del_z='.$id, icon('clock').'<b>'.lang('Отменить заявку','Скасувати заявку').'</b>', 'class="button2" id="bg_gray"');
	return a('/friends/new.php?new='.$id, icon('user-plus').'<b>'.lang('Добавить в друзья','Додати в друзі').'</b>', 'class="button2"');
}

function friends_tabs($arr_user, $on) {
	global $user_id;
	$id = (int)$arr_user['id'];
	$tabs = array('/friends/?id='.$id => lang('Друзья','Друзі').' <b>'.$arr_user['count_friends'].'</b>', '/friends/online.php?id='.$id => 'Онлайн');
	if (!empty($user_id) && $user_id == $id)
	{
		$in = db_count("`notifications` WHERE `for_id` = '".$id."' AND `mod` = 'friends' AND `type` = 'new_friend'");
		$tabs += array('/friends/z_in.php' => lang('Входящие заявки','Вхідні заявки').($in ? ' <b>'.$in.'</b>' : ''), '/friends/z_out.php' => lang('Исходящие','Вихідні'), '/people/' => lang('Найти','Знайти'));
	}
	return '<div class="title">'.user_link($arr_user).' '.icon('caret-right').' '.lang('Друзья','Друзі').'</div>'.tabs($tabs, $on);
}

function friend_row($id) {
	global $user_id;
	$mail = !empty($user_id) && can_write_mail(user_get($id)) ? a('/mail/new.php?id='.(int)$id, icon('envelope-simple'), 'class="button3" title="'.lang('Написать','Написати').'"') : '';
	return '<div class="block list_row">'.user_name($id, 1, 2).$mail.'</div>';
}
