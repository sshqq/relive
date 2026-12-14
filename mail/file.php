<?php

// Вкладення повідомлень віддаються лише учасникам листування. Напряму папка files/mail закрита

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$path = false;
$name = 'photo.jpg';
$size = ($_GET['size'] ?? '') == 'mini' ? 'preview/' : '';

if (!empty($_GET['id']))
{
	$f = db_row("SELECT * FROM `mail_files` WHERE `id` = '".(int)$_GET['id']."' LIMIT 1");
	$msg_id = $f['msg_id'] ?? 0;
}
else $msg_id = (int)($_GET['msg'] ?? 0);

$arr = db_row("SELECT * FROM `mail_msg` WHERE `id` = '".(int)$msg_id."' AND (`for_id` = '".$user_id."' OR `from_id` = '".$user_id."') AND `del` != '".$user_id."' LIMIT 1");
// Адміністрація бачить вкладення, лише якщо на це повідомлення поскаржилися
if (!$arr && is_moder() && db_count("`reports` WHERE `mod` = 'mail' AND `item_id` = '".(int)$msg_id."'")) $arr = db_row("SELECT * FROM `mail_msg` WHERE `id` = '".(int)$msg_id."' LIMIT 1");

if ($arr && !empty($f))
{
	$dir = HOME.'/files/mail/u'.$f['from_id'].'/';
	if (strpos($f['file'], 'photos/') === 0) $path = $dir.'photos/'.$size.basename($f['file']);
	else {$path = $dir.'files/'.basename($f['file']); $name = plain($f['name']);}
}
else if ($arr && in_array($_GET['name'] ?? '', id_list($arr['photos']), true))
{
	$dialog = db_row("SELECT `dir` FROM `mail_dialog` WHERE `for_id` = '".(int)$arr['for_id']."' AND `from_id` = '".(int)$arr['from_id']."' LIMIT 1");
	$path = HOME.'/files/mail/'.basename((string)($dialog['dir'] ?? '0')).'/photos/'.$size.basename($_GET['name']);
}

if (!$path || !is_file($path)) simple_page(lang('Файл не найден','Файл не знайдено'), lang('Файл удален или недоступен.','Файл видалено або він недоступний.'), 404);

session_write_close();
while (ob_get_level()) ob_end_clean();
$image = strpos($path, '/photos/') !== false;
header('Content-Type: '.($image ? 'image/jpeg' : 'application/octet-stream'));
header('Content-Length: '.filesize($path));
header('Content-Disposition: '.($image ? 'inline' : 'attachment').'; filename="'.($image ? 'photo.jpg' : 'file').'"; filename*=UTF-8\'\''.rawurlencode($name));
header('Cache-Control: private, max-age=86400');
header("Content-Security-Policy: default-src 'none'; sandbox");
readfile($path);
