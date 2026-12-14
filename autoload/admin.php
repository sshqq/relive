<?php

/*
 * Адмін-панель: доступ, меню, скарги.
 * Рівні: 1 - адміністратор (усе), 2 - модератор (скарги, записи, коментарі, групи, блокування користувачів).
 */

function adm_need($level = 2) {
	if ($level == 1 ? !is_admin() : !is_moder()) go(URL.'/');
}

// Розділи: адреса => array(іконка, назва, потрібний рівень)
function adm_menu() {
	return array(
		lang('Модерация','Модерація') => array(
			'/adm/reports.php'  => array('flag', lang('Жалобы','Скарги'), 2),
			'/adm/posts.php'    => array('newspaper', lang('Записи','Записи'), 2),
			'/adm/comments.php' => array('chat-circle-dots', lang('Комментарии','Коментарі'), 2),
			'/adm/groups.php'   => array('users-three', lang('Сообщества','Спільноти'), 2),
		),
		lang('Пользователи','Користувачі') => array(
			'/adm/users.php'             => array('users', lang('Все пользователи','Усі користувачі'), 2),
			'/adm/users.php?filter=ban'  => array('prohibit', lang('Заблокированные','Заблоковані'), 2),
			'/adm/users.php?filter=team' => array('shield-star', lang('Администрация','Адміністрація'), 2),
			'/adm/users_reg.php'         => array('user-plus', lang('Проходят регистрацию','Проходять реєстрацію'), 1),
		),
		lang('Сайт','Сайт') => array(
			'/adm/settings.php' => array('gear', lang('Настройки','Налаштування'), 1),
			'/adm/gifts.php'    => array('gift', lang('Подарки','Подарунки'), 1),
			'/adm/stat.php'     => array('chart-bar', lang('Статистика','Статистика'), 2),
			'/adm/system.php'   => array('cpu', lang('Система','Система'), 1),
			'/adm/log.php'      => array('clipboard-text', lang('Журнал действий','Журнал дій'), 1),
		),
	);
}

function adm_title($title, $back = '/adm/') {
	return title_back($back, $title);
}

// --- Скарги ---

function report_reasons() {
	return array(
		1 => lang('Спам','Спам'),
		2 => lang('Оскорбления или угрозы','Образи або погрози'),
		3 => lang('Материал 18+','Матеріал 18+'),
		4 => lang('Насилие или призывы к нему','Насильство або заклики до нього'),
		5 => lang('Мошенничество','Шахрайство'),
		6 => lang('Нарушение авторских прав','Порушення авторських прав'),
		7 => lang('Другое','Інше'),
	);
}

function report_statuses() {
	return array(0 => lang('Новые','Нові'), 1 => lang('Приняты меры','Вжито заходів'), 2 => lang('Отклонены','Відхилені'));
}

/*
 * Об'єкт скарги: array(автор, назва типу, посилання, текст) або null, якщо його вже немає.
 * $check - чи має право переглядати об'єкт той, хто скаржиться
 */
function report_target($mod, $id, $check = true) {
	global $user_id;
	$id = (int)$id;
	$names = array('wall' => lang('Запись на стене','Запис на стіні'), 'group_wall' => lang('Запись сообщества','Запис спільноти'), 'photo' => lang('Фотография','Фотографія'), 'avatar' => lang('Аватарка','Аватарка'), 'video' => lang('Видео','Відео'), 'group_avatar' => lang('Аватарка сообщества','Аватарка спільноти'));

	if ($mod == 'users')
	{
		$arr = user_get($id);
		return $arr['id'] ? array($id, lang('Страница пользователя','Сторінка користувача'), '/?id='.$id, $arr['name'].' '.$arr['surname']) : null;
	}
	if ($mod == 'groups')
	{
		$arr = db_row("SELECT * FROM `groups` WHERE `id` = '".$id."' LIMIT 1");
		return $arr ? array(0, lang('Сообщество','Спільнота'), '/groups/?id='.$id, $arr['name']) : null;
	}
	if ($mod == 'mail')
	{
		$arr = db_row("SELECT * FROM `mail_msg` WHERE `id` = '".$id."' LIMIT 1");
		// Скаржитися на повідомлення може лише той, хто його отримав
		if (!$arr || ($check && $arr['for_id'] != $user_id)) return null;
		return array($arr['from_id'], lang('Личное сообщение','Особисте повідомлення'), '/adm/mail.php?id='.$id, $arr['text']);
	}
	if (substr($mod, -5) == '_comm')
	{
		$mod = substr($mod, 0, -5);
		$info = item_mods()[$mod] ?? null;
		if (!$info || $info['comm'] == '') return null;
		$arr = db_row("SELECT * FROM `".$info['comm']."` WHERE `id` = '".$id."' LIMIT 1");
		$item = $arr ? item_get($mod, $arr[$info['key']]) : null;
		if (!$item || ($check && !item_can_view($mod, $item))) return null;
		return array($arr['user_id'], lang('Комментарий','Коментар').': '.mb_strtolower($names[$mod]), '/'.$info['view'].$item['id'].'#comm_'.$id, $arr['text']);
	}
	$arr = item_get($mod, $id);
	if (!$arr || ($check && !item_can_view($mod, $arr))) return null;
	return array($mod == 'group_avatar' ? 0 : $arr['user_id'], $names[$mod], '/'.item_mods()[$mod]['view'].$id, $arr['title'] ?? ($arr['text'] ?? ''));
}

// Видаляє матеріал, на який поскаржилися. Сторінки користувачів і групи так не видаляються
function report_target_delete($mod, $id) {
	if (in_array($mod, array('users', 'groups', 'mail'))) return false;
	if (substr($mod, -5) == '_comm')
	{
		$base = substr($mod, 0, -5);
		$arr = isset(item_mods()[$base]) ? db_row("SELECT * FROM `".item_mods()[$base]['comm']."` WHERE `id` = '".(int)$id."' LIMIT 1") : null;
		if ($arr) comment_delete($base, $arr);
		return (bool)$arr;
	}
	$arr = item_get($mod, $id);
	if ($arr) item_delete($mod, $arr);
	return (bool)$arr;
}

// Одна скарга або кілька на той самий об'єкт закриваються разом
function report_close($mod, $id, $status) {
	global $user_id;
	db_exec("UPDATE `reports` SET `status` = ?, `admin_id` = ?, `uptime` = ? WHERE `mod` = ? AND `item_id` = ? AND `status` = 0", array($status, $user_id, time(), $mod, $id));
}

// Короткий текст без HTML для списків
function adm_text($text, $max = 300) {
	$text = plain(strip_tags(str_replace('<br />', ' ', (string)$text)));
	return $text === '' ? '<span class="time">'.lang('без текста','без тексту').'</span>' : h(text_limit($text, $max)).(mb_strlen($text) > $max ? '...' : '');
}

function group_delete($arr_group) {
	global $mysqli;
	$id = (int)$arr_group['id'];
	foreach ($mysqli->query("SELECT * FROM `groups_wall` WHERE `wall_id` = '".$id."'")->fetch_all(MYSQLI_ASSOC) as $arr) item_delete('group_wall', $arr);
	foreach ($mysqli->query("SELECT * FROM `groups_avatars` WHERE `group_id` = '".$id."'")->fetch_all(MYSQLI_ASSOC) as $arr) item_delete('group_avatar', $arr);
	foreach (id_list($arr_group['users']) as $u) {group_user_del(group_get($id, true), $u);}
	$mysqli->query("DELETE FROM `groups_forum_post` WHERE `tid` IN (SELECT `id` FROM `groups_forum` WHERE `group_id` = '".$id."')");
	foreach (array('groups_forum', 'groups_ban', 'groups_invites') as $table) $mysqli->query("DELETE FROM `".$table."` WHERE `group_id` = '".$id."'");
	$mysqli->query("DELETE FROM `groups_wall_moder` WHERE `group_id` = '".$id."'");
	foreach (array('groups_wall_photos', 'groups_wall_video') as $table) $mysqli->query("DELETE FROM `".$table."` WHERE `wall_id` = '".$id."'");
	$mysqli->query("DELETE FROM `groups` WHERE `id` = '".$id."' LIMIT 1");
	foreach (array('files/groups/wall/'.$id, 'files/groups/avatars/'.$id) as $dir) if (is_dir(HOME.'/'.$dir)) delete_dir(HOME.'/'.$dir);
}
