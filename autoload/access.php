<?php

/*
 * Права доступу до сторінок, розділів і матеріалів. Усі перевірки виконуються на сервері.
 */

function is_friend($a, $b) {
	static $cache = array();
	$a = (int)$a; $b = (int)$b;
	if (!$a || !$b) return false;
	return $cache[$a.'_'.$b] ??= db_count("`friends` WHERE `user_id` = '".$a."' AND `friend_id` = '".$b."'") > 0;
}

// Розділи сторінки, для яких користувач сам обирає видимість
function privacy_sections() {
	return array(
		'online'   => lang('Когда я был в сети','Коли я був у мережі'),
		'info'     => lang('Личные данные','Особисті дані'),
		'contacts' => lang('Контактная информация','Контактна інформація'),
		'friends'  => lang('Список друзей','Список друзів'),
		'photos'   => lang('Фотографии и аватарки','Фотографії та аватарки'),
		'media'    => lang('Видео и аудиозаписи','Відео та аудіозаписи'),
		'groups'   => lang('Сообщества и подарки','Спільноти та подарунки'),
	);
}

// Рівень доступу: 0 - усі, 1 - друзі, 2 - лише власник
function access_allowed($level, $owner_id) {
	global $user_id;
	if (!empty($user_id) && $user_id == $owner_id) return true;
	if (is_moder()) return true;
	if ((int)$level == 0) return true;
	return (int)$level == 1 && is_friend($owner_id, $user_id);
}

// Чи може поточний відвідувач бачити сторінку або її розділ
function user_can_view($arr_user, $section = 'page') {
	if (empty($arr_user['id'])) return false;
	if (!access_allowed($arr_user['access_page'] ?? 0, $arr_user['id'])) return false;
	return $section == 'page' || access_allowed($arr_user['access_'.$section] ?? 0, $arr_user['id']);
}

function user_access_page($array, $section = 'page') {
	global $mysqli, $user, $user_id, $system, $site_version, $device, $ajax_query, $location, $id, $title;

	if (user_can_view($array, $section)) return;

	if (user_can_view($array)) echo err(lang('Пользователь ограничил доступ к этому разделу.','Користувач обмежив доступ до цього розділу.'));
	else echo err($array['name'].' '.($array['sex'] == 2 ? lang('ограничила','обмежила') : lang('ограничил','обмежив')).' доступ '.lang('к своей странице.','до своєї сторінки.').'<br/>'.lang('Страница доступна только для','Сторінка доступна тільки для').' '.(!empty($user_id) ? '<a href="'.URL.'/friends/new.php?new='.$array['id'].'" onclick="Page.Go(this.href); return false">'.lang('друзей','друзів').'</a>' : lang('друзей','друзів')).'.');
	require_once HOME.'/incfiles/foot.php'; exit;
}

// Хто може писати на стіну: 0 - усі, 1 - друзі, 2 - лише власник
function can_write_wall($arr_user) {
	global $user_id;
	if (empty($user_id) || !user_can_view($arr_user)) return false;
	if ($user_id == $arr_user['id']) return true;
	return $arr_user['access_wall'] == 0 || ($arr_user['access_wall'] == 1 && is_friend($arr_user['id'], $user_id));
}

function can_write_mail($arr_user) {
	global $user_id;
	if (empty($user_id) || $user_id == $arr_user['id'] || $arr_user['ban'] == 1) return false;
	return $arr_user['access_mail'] == 0 || is_friend($arr_user['id'], $user_id) || is_moder();
}


// --- Спільноти ---

// 3 - власник, 2 - адміністратор, 1 - модератор, 0 - учасник або гість
function group_role($arr_group, $id = null) {
	global $user_id;
	$id = $id ?? $user_id;
	if (empty($id)) return 0;
	if ($id == $arr_group['user_id']) return 3;
	if (in_array($id, id_list($arr_group['admins']))) return 2;
	if (in_array($id, id_list($arr_group['moders']))) return 1;
	return 0;
}

function group_role_name($role, $member = true) {
	if ($role == 3) return lang('Владелец','Власник');
	if ($role == 2) return lang('Администратор','Адміністратор');
	if ($role == 1) return lang('Модератор','Модератор');
	return $member ? lang('Участник','Учасник') : '';
}

function group_member($arr_group, $id = null) {
	global $user_id;
	$id = $id ?? $user_id;
	return !empty($id) && ($id == $arr_group['user_id'] || in_array($id, id_list($arr_group['users'])));
}

function group_can_view($arr_group) {
	global $user_id;
	if (empty($arr_group['id'])) return false;
	if (is_moder()) return true;
	if (!empty($user_id) && in_array($user_id, id_list($arr_group['blacklist']))) return false;
	return $arr_group['type'] != 1 || group_member($arr_group);
}

// Заблокований у групі може читати, але не може писати
function group_banned($arr_group) {
	global $user_id;
	return !empty($user_id) && (in_array($user_id, id_list($arr_group['banlist'])) || in_array($user_id, id_list($arr_group['blacklist'])));
}

function group_can_comment($arr_group) {
	global $user_id;
	if (empty($user_id) || !group_can_view($arr_group) || group_banned($arr_group)) return false;
	if (group_role($arr_group) > 0) return true;
	return $arr_group['access_comm'] == 0 || ($arr_group['access_comm'] == 1 && group_member($arr_group));
}

function group_access($arr_group) {
	global $mysqli, $user, $user_id, $system, $site_version, $device, $ajax_query, $location, $id, $title;

	if (!empty($user_id) && group_can_view($arr_group) && in_array($user_id, id_list($arr_group['banlist'])))
	{
		$arr_ban = db_row("SELECT * FROM `groups_ban` WHERE `group_id` = '".$arr_group['id']."' AND `ban_id` = '".$user_id."' LIMIT 1");
		if ($arr_ban) echo err(lang('Вы заблокированы администрацией сообщества до','Ви заблоковані адміністрацією спільноти до').' <b>'.date('d.m.Y H:i', $arr_ban['do']).'</b>'.(!empty($arr_ban['text']) ? '<br/>Причина: <b>'.$arr_ban['text'].'</b>' : ''));
	}
	if (group_can_view($arr_group)) return;

	if (!empty($user_id) && in_array($user_id, id_list($arr_group['blacklist']))) echo err(lang('Вы занесены в черный список сообщества','Ви занесені у чорний список спільноти'));
	else echo err(lang('Сообщество доступно только для участников','Спільнота доступна тільки для учасників').' <a href="'.URL.'/groups/?id='.$arr_group['id'].'" onclick="Page.Go(this.href); return false">'.$arr_group['name'].'</a>');
	require_once HOME.'/incfiles/foot.php'; exit;
}


// --- Матеріали: записи, фото, аватарки, відео ---

function item_mods() {
	return array(
		'wall'         => array('table' => 'wall',           'comm' => 'wall_comm',        'key' => 'pid', 'path' => 'wall',           'view' => 'wall/post.php?id='),
		'group_wall'   => array('table' => 'groups_wall',    'comm' => 'groups_wall_comm', 'key' => 'pid', 'path' => 'groups/wall',    'view' => 'groups/wall/post.php?id='),
		'photo'        => array('table' => 'photos_file',    'comm' => 'photos_comm',      'key' => 'fid', 'path' => 'photos',         'view' => 'photos/preview.php?fid='),
		'avatar'       => array('table' => 'avatars',        'comm' => 'avatars_comm',     'key' => 'fid', 'path' => 'avatars',        'view' => 'avatars/preview.php?fid='),
		'video'        => array('table' => 'video',          'comm' => 'video_comm',       'key' => 'vid', 'path' => 'video',          'view' => 'video/preview.php?id='),
		'group_avatar' => array('table' => 'groups_avatars', 'comm' => '',                 'key' => '',    'path' => 'groups/avatars', 'view' => 'groups/avatars/preview.php?fid='),
	);
}

function item_get($mod, $id) {
	$mods = item_mods();
	if (!isset($mods[$mod])) return null;
	return db_row("SELECT * FROM `".$mods[$mod]['table']."` WHERE `id` = '".(int)$id."' LIMIT 1");
}

function item_group($mod, $arr) {
	return db_row("SELECT * FROM `groups` WHERE `id` = '".(int)($mod == 'group_wall' ? $arr['wall_id'] : $arr['group_id'])."' LIMIT 1");
}

function album_can_view($arr_album) {
	$arr_user = user_get($arr_album['user_id']);
	return user_can_view($arr_user, 'photos') && access_allowed($arr_album['access'] ?? 0, $arr_album['user_id']);
}

function item_can_view($mod, $arr) {
	if (!$arr) return false;
	if ($mod == 'group_wall' || $mod == 'group_avatar') {$arr_group = item_group($mod, $arr); return $arr_group && group_can_view($arr_group);}
	if ($mod == 'wall') return user_can_view(user_get($arr['wall_id']));
	if ($mod == 'avatar') return user_can_view(user_get($arr['user_id']), 'photos');
	if ($mod == 'video') return user_can_view(user_get($arr['user_id']), 'media');
	if ($mod == 'photo')
	{
		$arr_album = db_row("SELECT * FROM `photos_albums` WHERE `id` = '".(int)$arr['aid']."' LIMIT 1");
		return $arr_album && album_can_view($arr_album);
	}
	return false;
}

// Видалення матеріалу та керування його коментарями: власник, адміністрація групи, модератори сайту
function item_can_manage($mod, $arr) {
	global $user_id;
	if (empty($user_id) || !$arr) return false;
	if (is_moder()) return true;
	if ($mod == 'group_wall' || $mod == 'group_avatar')
	{
		$arr_group = item_group($mod, $arr);
		if (!$arr_group) return false;
		$role = group_role($arr_group);
		if ($role >= 2) return true;
		if ($mod == 'group_avatar') return false;
		return $arr['from_group'] == 0 && ($role == 1 || $user_id == $arr['user_id']);
	}
	return $user_id == $arr['user_id'] || ($mod == 'wall' && $user_id == $arr['wall_id']);
}

function item_can_comment($mod, $arr) {
	global $user_id;
	if (empty($user_id) || !item_can_view($mod, $arr)) return false;
	if ($mod == 'group_wall') return group_can_comment(item_group($mod, $arr));
	return true;
}

// Редагувати текст може лише автор; запис від імені групи - ще й адміністрація групи
function item_can_edit($mod, $arr) {
	global $user_id;
	if (empty($user_id) || !$arr) return false;
	if ($mod == 'group_wall' && $arr['from_group'] == 1) return group_role(item_group($mod, $arr)) >= 2;
	return $user_id == $arr['user_id'];
}
