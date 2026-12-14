<?php

/*
 * Оновлення відкритого діалогу без перезавантаження: нові повідомлення, позначки про прочитання, "пише...".
 * Параметри POST: act = poll | send | old | del.
 */

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id) || $ajax_query == false || ($_SERVER['REQUEST_METHOD'] ?? '') != 'POST') go(URL.'/');

header('Content-Type: application/json; charset=utf-8');
$id = (int)($_POST['id'] ?? 0);
$act = $_POST['act'] ?? 'poll';
$after = (int)($_POST['after'] ?? 0);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user || $id == $user_id) die('{}');
$out = array('error' => '', 'html' => '');

if ($act == 'old')
{
	// Попередні 20 повідомлень
	$before = (int)($_POST['before'] ?? 0);
	$rows = $mysqli->query("SELECT * FROM ".mail_where($id)." AND `id` < '".$before."' ORDER BY `id` DESC LIMIT 21")->fetch_all(MYSQLI_ASSOC);
	$out['more'] = count($rows) > 20;
	foreach (array_reverse(array_slice($rows, 0, 20)) as $arr) $out['html'] .= mail_row($arr);
	die(json_encode($out, JSON_UNESCAPED_UNICODE));
}

if ($act == 'send') $out['error'] = mail_send($arr_user, $_POST['text'] ?? '', upload_files('file')) ?: '';
else if ($act == 'del')
{
	$arr = db_row("SELECT * FROM ".mail_where($id)." AND `id` = '".(int)($_POST['msg'] ?? 0)."' LIMIT 1");
	if ($arr) mail_delete($arr, mail_dialog_get($id)['dir'] ?? '');
	die(json_encode($out));
}
// Рядок співрозмовника: він побачить, що ми набираємо текст
else if (!empty($_POST['typing'])) $mysqli->query("UPDATE `mail_dialog` SET `user_pen` = '".time()."' WHERE `for_id` = '".$id."' AND `from_id` = '".$user_id."' LIMIT 1");

if (($_POST['visible'] ?? '1') == '1') mail_read($id);

$res = $mysqli->query("SELECT * FROM ".mail_where($id)." AND `id` > '".$after."' ORDER BY `id` ASC LIMIT 50");
while ($arr = $res->fetch_assoc()) $out['html'] .= mail_row($arr);

$out['read'] = (int)(db_row("SELECT MAX(`id`) AS `id` FROM `mail_msg` WHERE `for_id` = '".$id."' AND `from_id` = '".$user_id."' AND `np` = 0")['id'] ?? 0);
$out['typing'] = (int)(mail_dialog_get($id)['user_pen'] ?? 0) > time() - 6;
$out['visit'] = mail_visit_text($arr_user);

echo json_encode($out, JSON_UNESCAPED_UNICODE);
