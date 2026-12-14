<?php

// Порожній список
function empty_block($text, $ico = 'tray') {
	return '<div class="empty">'.icon($ico, 'icon_empty').'<br/>'.$text.'</div>';
}

// Меню дій "три крапки". Без JavaScript пункти видно одразу
function drop_menu($links) {
	if ($links === '') return '';
	return '<div class="drop"><a class="drop_open" href="#" title="'.lang('Действия','Дії').'" onclick="Drop.Open(this); return false">'.icon('dots-three').'</a><div class="drop_menu">'.$links.'</div></div>';
}

function report_link($mod, $id) {
	return '<a href="'.URL.'/report.php?mod='.$mod.'&id='.(int)$id.'" onclick="Page.Go(this.href); return false">'.icon('flag').lang('Пожаловаться','Поскаржитися').'</a>';
}

// Сторінка списку: array(номер, усього сторінок, зміщення для LIMIT)
function page_range($all, $on_page = 10) {
	$cp = max(1, (int)ceil($all / $on_page));
	$p = (int)($_GET['p'] ?? 1);
	if ($p < 1 || $p > $cp) $p = 1;
	return array($p, $cp, ($p - 1) * $on_page);
}

// Випадаючий список: option($values, $selected)
function options($values, $selected) {
	$html = '';
	foreach ($values as $value => $name) $html .= '<option value="'.$value.'"'.((string)$value === (string)$selected ? ' selected="selected"' : '').'>'.$name.'</option>';
	return $html;
}

// Пункти головного меню: адреса, іконка, назва, лічильник
function main_menu() {
	global $user, $user_id;
	$menu = array(
		array('/feed/', 'newspaper', lang('Новости','Новини'), 'feed'),
		array('/friends/?id='.$user_id, 'users', lang('Друзья','Друзі'), 'friends'),
		array('/user/journal.php', 'bell', lang('Уведомления','Сповіщення'), 'journal'),
		array('/mail/', 'envelope-simple', lang('Сообщения','Повідомлення'), 'mail'),
		array('/photos/?id='.$user_id, 'images', lang('Фотоальбомы','Фотоальбоми'), ''),
		array('/video/?id='.$user_id, 'video', lang('Видеозаписи','Відеозаписи'), ''),
		array('/audio/?id='.$user_id, 'music-notes', lang('Аудиозаписи','Аудіозаписи'), ''),
		array('/groups/my.php?id='.$user_id, 'users-three', lang('Сообщества','Спільноти'), ''),
		array('/user/settings.php', 'gear', lang('Настройки','Налаштування'), ''),
	);
	if (is_moder()) $menu[] = array('/adm/', 'shield-check', lang('Админ-панель','Адмін-панель'), '');
	$html = '<a class="menu_user" href="'.URL.'/?id='.$user_id.'" onclick="Page.Go(this.href); return false"><li><img src="'.user_ava_src($user).'" alt=""/><b>'.$user['name'].' '.$user['surname'].'</b></li></a>';
	foreach ($menu as $m) $html .= '<a href="'.URL.$m[0].'" onclick="Page.Go(this.href); return false"><li>'.icon($m[1]).$m[2].($m[3] ? '<span class="count_'.$m[3].'">'.count_label($m[3]).'</span>' : '').'</li></a>';
	// Вихід змінює стан, тому це форма з токеном, а не просте посилання
	return $html.'<form class="menu_exit" action="'.URL.'/exit.php" method="post"><button type="submit">'.icon('sign-out').lang('Выход','Вихід').'</button></form>';
}

function count_label($name) {
	global $user;
	$n = (int)($user['notifications_'.$name] ?? 0);
	return $n > 0 ? '<b>'.($n > 99 ? '99+' : $n).'</b>' : '';
}

// Внутрішнє посилання, яке відкривається без перезавантаження. $attr - додаткові атрибути
function a($url, $html, $attr = '') {
	return '<a href="'.URL.$url.'" '.$attr.' onclick="Page.Go(this.href); return false">'.$html.'</a>';
}

// Вкладки: адреса => назва. $on - адреса відкритої вкладки
function tabs($items, $on) {
	$html = '<div class="tabs">';
	foreach ($items as $url => $name) $html .= a($url, $name, $url === $on ? 'class="tab_on"' : '');
	return $html.'</div>';
}

// Заголовок сторінки зі стрілкою назад
function title_back($url, $html, $right = '') {
	return '<div class="title">'.($right !== '' ? '<div class="right">'.$right.'</div>' : '').a($url, icon('arrow-left'), 'class="title_a_img" title="Назад"').$html.'</div>';
}

function user_link($arr_user) {
	return a('/?id='.$arr_user['id'], $arr_user['name'].' '.$arr_user['surname']);
}

// Рядок "Назва: значення"
function info_row($name, $value) {
	return $value === '' || $value === null ? '' : '<div class="info_row"><span class="time">'.$name.':</span> '.$value.'</div>';
}

// Посилання на сайт користувача. Порожній рядок, якщо це не http(s)-адреса
function site_url($url) {
	$url = trim((string)$url);
	if ($url === '' || $url === 'http://' || $url === 'https://') return '';
	if (!preg_match('~^https?://~i', $url)) $url = 'http://'.$url;
	return filter_var($url, FILTER_VALIDATE_URL) && !preg_match('/["\'<>\s]/', $url) ? $url : '';
}

function site_link($url) {
	return empty($url) || !preg_match('~^https?://~i', $url) ? '' : '<a href="'.$url.'" target="_blank" rel="noopener nofollow">'.preg_replace('~^https?://|/$~i', '', $url).'</a>';
}

// Області для випадаючого списку
function regions() {
	global $mysqli;
	$list = array(0 => lang('Область','Область'));
	$res = $mysqli->query("SELECT * FROM `region` ORDER BY `id`");
	while ($arr = $res->fetch_assoc()) $list[$arr['id']] = lang($arr['ru_name'], $arr['ua_name']).' обл.';
	return $list;
}

function city_text($arr) {
	if (empty($arr['city'])) return '';
	$list = regions();
	return $arr['city'].(!empty($arr['region']) && isset($list[$arr['region']]) ? ' ('.$list[$arr['region']].')' : '');
}

// Область і місто з форми: місто без області не зберігається
function region_post() {
	$region = (int)($_POST['region'] ?? 0);
	$city = text_limit(check($_POST['city'] ?? ''), 100);
	if ($region < 1 || $city === '' || !db_count("`region` WHERE `id` = '".$region."'")) return array(0, '');
	return array($region, $city);
}

// Вкладення вибирають зі своїх альбомів: target=wall|group_wall|group_forum&from=ID
function attach_target() {
	$target = $_GET['target'] ?? '';
	if (!in_array($target, array('wall', 'group_wall', 'group_forum')) || empty($_GET['from'])) return '';
	return '&target='.$target.'&from='.(int)$_GET['from'];
}
