<?php

// $fresh - прочитати ще раз після змін
function group_get($id, $fresh = false) {
	static $cache = array();
	$id = (int)$id;
	if ($fresh) unset($cache[$id]);
	return $cache[$id] ??= db_row("SELECT * FROM `groups` WHERE `id` = '".$id."' LIMIT 1") ?: array('id' => 0, 'avatar' => '', 'name' => lang('Сообщество удалено','Спільноту видалено'), 'count_users' => 0, 'user_id' => 0, 'type' => 1, 'admins' => '', 'moders' => '', 'users' => '', 'blacklist' => '', 'banlist' => '');
}

function group_ava_src($arr) {
	return URL.(!empty($arr['avatar']) ? '/files/groups/avatars/'.$arr['id'].'/icons/'.$arr['avatar'] : '/design/img/noavatar.png');
}

function group_name($id, $users_hide = 0) {
	$arr = group_get($id);
	return '<a class="user_link" href="'.URL.'/groups/?id='.$arr['id'].'" onclick="Page.Go(this.href); return false"><img class="avatar_icons" src="'.group_ava_src($arr).'" alt=""/><b>'.$arr['name'].'</b></a>'.($users_hide == 0 ? '<br/><span class="time">'.($arr['type'] == 1 ? icon('lock-simple').' ' : '').lang('Участники','Учасники').': '.$arr['count_users'].'</span>' : '');
}

function group_name2($id) {
	$arr = group_get($id);
	return '<a href="'.URL.'/groups/?id='.$arr['id'].'" onclick="Page.Go(this.href); return false">'.$arr['name'].'</a>';
}

// Списки учасників зберігаються у вигляді |5||7|
function list_add($list, $id) {
	return in_array($id, id_list($list)) ? (string)$list : (string)$list.'|'.(int)$id.'|';
}

function list_del($list, $id) {
	return str_replace('|'.(int)$id.'|', '', (string)$list);
}

// Список спільнот користувача у my_groups
function my_groups($id) {
	$row = db_row("SELECT `groups` FROM `my_groups` WHERE `user_id` = '".(int)$id."' LIMIT 1");
	return $row ? (string)$row['groups'] : '';
}

// Додати або прибрати учасника: змінює список групи, список користувача та лічильники
function group_user_add($arr_group, $id) {
	$id = (int)$id; $gid = (int)$arr_group['id'];
	if (group_member($arr_group, $id) && in_array($id, id_list($arr_group['users']))) return;
	$users = list_add($arr_group['users'], $id);
	$new = list_del($arr_group['new_users'], $id);
	db_exec("UPDATE `groups` SET `users` = ?, `count_users` = ?, `new_users` = ?, `count_new_users` = ? WHERE `id` = ?", array($users, count(id_list($users)), $new, count(id_list($new)), $gid));
	user_groups_save($id, list_add(my_groups($id), $gid));
	db_exec("DELETE FROM `groups_invites` WHERE `group_id` = ? AND `for_id` = ?", array($gid, $id));
}

function group_user_del($arr_group, $id) {
	$id = (int)$id; $gid = (int)$arr_group['id'];
	$users = list_del($arr_group['users'], $id);
	$new = list_del($arr_group['new_users'], $id);
	db_exec("UPDATE `groups` SET `users` = ?, `count_users` = ?, `admins` = ?, `moders` = ?, `new_users` = ?, `count_new_users` = ? WHERE `id` = ?",
		array($users, count(id_list($users)), list_del($arr_group['admins'], $id), list_del($arr_group['moders'], $id), $new, count(id_list($new)), $gid));
	user_groups_save($id, list_del(my_groups($id), $gid));
}

function user_groups_save($id, $list) {
	if (db_count("`my_groups` WHERE `user_id` = '".(int)$id."'")) db_exec("UPDATE `my_groups` SET `groups` = ? WHERE `user_id` = ?", array($list, $id));
	else db_exec("INSERT INTO `my_groups` SET `user_id` = ?, `groups` = ?, `time` = ?", array($id, $list, time()));
	db_exec("UPDATE `users` SET `count_groups` = ? WHERE `id` = ?", array(count(id_list($list)), $id));
}

// Хто публікує записи одразу: 0 - усі, 1 - учасники, 2 - адміністрація, 3 - решта лише пропонує
function group_can_write($arr_group) {
	global $user_id;
	if (empty($user_id) || !group_can_view($arr_group) || group_banned($arr_group)) return false;
	if (group_role($arr_group) > 0) return true;
	return $arr_group['access_wall'] == 0 || ($arr_group['access_wall'] == 1 && group_member($arr_group));
}

// Спільнота з перевіркою ролі: 1 - модератор, 2 - адміністратор, 3 - власник
function group_need($role) {
	$id = (int)($_GET['id'] ?? 0);
	$arr_group = group_get($id);
	if (!$arr_group['id']) go(URL.'/groups/all_groups.php');
	if (group_role($arr_group) < $role && !is_admin()) go(URL.'/groups/?id='.$id);
	return $arr_group;
}

function group_adm_head($arr_group, $title) {
	echo '<div class="title"><a class="title_a_img" href="'.URL.'/groups/adm/?id='.$arr_group['id'].'" title="'.lang('Управление сообществом','Керування спільнотою').'" onclick="Page.Go(this.href); return false">'.icon('arrow-left').'</a><a href="'.URL.'/groups/?id='.$arr_group['id'].'" onclick="Page.Go(this.href); return false">'.$arr_group['name'].'</a> '.icon('caret-right').' '.$title.'</div>';
}

// Запропонований запис
function group_moder_post($arr, $buttons) {
	$post = $arr + array('wall_id' => $arr['group_id'], 'from_group' => 0);
	$post['id'] = 0;
	$post['no_page'] = 1;
	return '<div class="block">'.user_name($arr['user_id']).'<br/>'.vtime($arr['time']).'<div class="clear"></div>
	'.(!empty($arr['text']) ? '<div class="post_text">'.links(smiles($arr['text'])).'</div>' : '').post_attach('group_wall', $post).'<div class="form_panel">'.$buttons.'</div></div>';
}

function group_moder_del($group_id, $arr) {
	if (!$arr) return;
	db_exec("DELETE FROM `groups_wall_moder` WHERE `id` = ?", array($arr['id']));
	db_exec("UPDATE `groups` SET `count_moder_wall` = ? WHERE `id` = ?", array(db_count("`groups_wall_moder` WHERE `group_id` = '".(int)$group_id."'"), $group_id));
}

function group_types() {
	return array(0 => lang('Открытое: материалы видят все','Відкрита: матеріали бачать усі'), 1 => lang('Закрытое: материалы видят участники','Закрита: матеріали бачать учасники'));
}

// Вступ, вихід, заявка. Повертає текст для користувача
function group_join_handle(&$arr_group) {
	global $user_id;
	$id = (int)$arr_group['id'];
	$act = $_GET['group'] ?? '';
	if (empty($user_id) || $act === '' || in_array($user_id, id_list($arr_group['blacklist']))) return '';
	$text = '';
	if ($act == 'in' && !group_member($arr_group))
	{
		// Запрошення від адміністрації замінює розгляд заявки
		$invite = db_row("SELECT * FROM `groups_invites` WHERE `group_id` = '".$id."' AND `for_id` = '".$user_id."' LIMIT 1");
		if ($arr_group['access_new_users'] == 1 && !($invite && group_role($arr_group, $invite['from_id']) > 0))
		{
			if (in_array($user_id, id_list($arr_group['new_users']))) return '';
			$list = list_add($arr_group['new_users'], $user_id);
			db_exec("UPDATE `groups` SET `new_users` = ?, `count_new_users` = ? WHERE `id` = ?", array($list, count(id_list($list)), $id));
			$text = lang('Заявка отправлена. Ожидайте решения администрации.','Заявку надіслано. Очікуйте рішення адміністрації.');
		}
		else {group_user_add($arr_group, $user_id); $text = lang('Вы вступили в сообщество.','Ви вступили до спільноти.');}
	}
	else if ($act == 'out' && $user_id != $arr_group['user_id'])
	{
		$was = group_member($arr_group);
		group_user_del($arr_group, $user_id);
		$text = $was ? lang('Вы покинули сообщество.','Ви покинули спільноту.') : lang('Заявка отменена.','Заявку скасовано.');
	}
	else if ($act == 'no') db_exec("DELETE FROM `groups_invites` WHERE `group_id` = ? AND `for_id` = ?", array($id, $user_id));
	$arr_group = group_get($id, true);
	return $text;
}

// Кнопка вступу відповідно до стану користувача
function group_join_button($arr_group) {
	global $user_id;
	if (empty($user_id) || $user_id == $arr_group['user_id'] || in_array($user_id, id_list($arr_group['blacklist']))) return '';
	$url = '/groups/?id='.$arr_group['id'].'&group=';
	if (group_member($arr_group)) return a($url.'out', icon('sign-out').lang('Покинуть','Покинути'), 'class="button2" id="bg_gray"');
	if (in_array($user_id, id_list($arr_group['new_users']))) return a($url.'out', icon('clock').lang('Отменить заявку','Скасувати заявку'), 'class="button2" id="bg_gray"');
	return a($url.'in', icon('user-plus').($arr_group['access_new_users'] == 1 ? lang('Подать заявку','Подати заявку') : lang('Вступить','Вступити')), 'class="button2"');
}

// Обговорення: 0 - теми створюють учасники, 1 - адміністрація, 2 - вимкнено
function forum_can_create($arr_group) {
	global $user_id;
	if (empty($user_id) || $arr_group['access_forum'] == 2 || group_banned($arr_group)) return false;
	return $arr_group['access_forum'] == 1 ? group_role($arr_group) >= 2 : group_member($arr_group);
}

function forum_can_reply($arr_group, $arr_theme) {
	return group_member($arr_group) && !group_banned($arr_group) && $arr_group['access_forum'] != 2 && $arr_theme['type'] == 0;
}

// Тема разом зі спільнотою; недоступну не показує
function forum_theme($id) {
	$arr_theme = db_row("SELECT * FROM `groups_forum` WHERE `id` = '".(int)$id."' LIMIT 1");
	if (!$arr_theme) go(URL.'/');
	$arr_group = group_get($arr_theme['group_id']);
	if (!$arr_group['id'] || $arr_group['access_forum'] == 2 || !group_can_view($arr_group)) go(URL.'/groups/?id='.$arr_theme['group_id']);
	return array($arr_theme, $arr_group);
}

function forum_theme_can_edit($arr_theme, $arr_group) {
	global $user_id;
	if (empty($user_id) || group_banned($arr_group)) return false;
	$role = group_role($arr_group);
	return $role >= 2 || ($arr_theme['from_group'] == 0 && ($role == 1 || $user_id == $arr_theme['user_id']));
}

// Аватарка спільноти: файл, альбом, запис на стіні
function group_avatar_save($group_id, $file) {
	global $user_id, $err;
	$name = image_save($file, 'groups/avatars/'.(int)$group_id, $err);
	if (!$name) return false;
	db_exec("INSERT INTO `groups_avatars` SET `name` = ?, `group_id` = ?, `ulike` = '', `time` = ?", array($name, $group_id, time()));
	db_exec("INSERT INTO `groups_wall` SET `photos` = ?, `from_group` = 1, `user_id` = ?, `wall_id` = ?, `repost_id` = 0, `type` = 'update_avatar', `ulike` = '', `urepost` = '', `time` = ?", array($name, $user_id, $group_id, time()));
	db_exec("UPDATE `groups` SET `avatar` = ?, `count_wall` = `count_wall` + 1 WHERE `id` = ?", array($name, $group_id));
	return true;
}
