<?php

// Список id або назв файлів, який у базі зберігається як |1||2||3|
function id_list($str) {
	$str = (string)$str;
	if ($str === '') return array();
	return explode('||', mb_substr($str, 1, -1));
}

// Той самий список, але лише з числами - безпечно підставляти у IN (...)
function id_list_sql($str) {
	$ids = array_filter(array_map('intval', id_list($str)));
	return $ids ? implode(',', $ids) : '0';
}

// Обрізати вже оброблений check() текст і не залишити в кінці половину HTML-сутності чи тега
function text_limit($str, $max) {
	$str = (string)$str;
	if (mb_strlen($str) <= $max) return $str;
	return preg_replace('/(&[#a-z0-9]{0,8}|<[^>]{0,6})$/i', '', mb_substr($str, 0, $max));
}

function db_count($from) {
	global $mysqli;
	$res = $mysqli->query("SELECT COUNT(*) FROM ".$from);
	return $res ? (int)$res->fetch_row()[0] : 0;
}

function db_row($sql) {
	global $mysqli;
	$res = $mysqli->query($sql);
	return $res ? ($res->fetch_assoc() ?: null) : null;
}

// Запит із параметрами: db_exec("... WHERE id = ?", array($id))
function db_exec($sql, $params = array()) {
	global $mysqli;
	return $mysqli->execute_query($sql, $params);
}

function esc($str) {
	global $mysqli;
	return $mysqli->real_escape_string((string)$str);
}

function h($str) {
	return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

// Звичайний текст із збереженого в базі (там він лежить уже з HTML-сутностями)
function plain($str) {
	return html_entity_decode(strip_tags(str_replace('<br />', ' ', (string)$str)), ENT_QUOTES, 'UTF-8');
}

// Рядок для вставки у JavaScript усередині HTML
function js($str) {
	return json_encode((string)$str, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function new_file_name($ext = 'jpg') {
	return time().'_'.bin2hex(random_bytes(8)).'.'.$ext;
}

// Іконка Phosphor (Regular)
function icon($name, $class = '') {
	return '<i class="ph ph-'.$name.($class ? ' '.$class : '').'" aria-hidden="true"></i>';
}

function setting($name, $default = '') {
	global $system;
	return (isset($system[$name]) && $system[$name] !== '') ? $system[$name] : $default;
}

function setting_save($name, $value) {
	global $system;
	db_exec("INSERT INTO `settings_extra` (`name`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)", array($name, (string)$value));
	$system[$name] = (string)$value;
}

function site_name() {
	return h(setting('site_name', 'ReLiveCMS'));
}

function site_title() {
	return site_name().' - '.h(setting('site_desc', lang('социальная сеть', 'соціальна мережа')));
}

// Ім'я або прізвище: літери, апостроф, дефіс
function name_valid($str) {
	return (bool)preg_match("/^[\p{L}][\p{L}'’ʼ-]{1,29}$/u", $str);
}

// Текст після check() для умови LIKE '%...%'
function like($checked) {
	return esc(addcslashes(stripslashes((string)$checked), '%_\\'));
}
