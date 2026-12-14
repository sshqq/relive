<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need(1);

$log_file = HOME.'/incfiles/logs/php-errors.log';
$ok = '';
if (($_POST['act'] ?? '') == 'backup')
{
	$name = system_backup($error);
	if ($name) {$ok = lang('Копия создана','Копію створено').': incfiles/backup/'.$name; admin_log('backup', $name);}
	else $err = lang('Копия не создана','Копію не створено').': '.h($error);
}
else if (($_POST['act'] ?? '') == 'log_clear') {@file_put_contents($log_file, ''); admin_log('log_clear'); $ok = lang('Журнал ошибок очищен','Журнал помилок очищено');}

$title = lang('Система','Система');
require_once '../incfiles/head.php';
echo adm_title($title).err($err).ok($ok).'<div class="title">'.lang('Версии','Версії').'</div><div class="block">'
	.info_row('ReLiveCMS', RELIVE_VERSION.' ('.lang('база','база').' '.(int)setting('db_version').')')
	.info_row('PHP', PHP_VERSION.' ('.PHP_SAPI.')')
	.info_row('MySQL / MariaDB', h($mysqli->server_info))
	.info_row(lang('Веб-сервер','Вебсервер'), h($_SERVER['SERVER_SOFTWARE'] ?? ''))
	.info_row('memory_limit', h(ini_get('memory_limit'))).info_row('upload_max_filesize', h(ini_get('upload_max_filesize'))).info_row('post_max_size', h(ini_get('post_max_size'))).info_row('max_execution_time', h(ini_get('max_execution_time'))).'</div>';

$checks = function ($list) { $html = ''; foreach ($list as $c) $html .= '<div class="'.($c[1] ? 'check_ok' : ($c[2] ? 'check_err' : 'check_warn')).'">'.icon($c[1] ? 'check-circle' : ($c[2] ? 'x-circle' : 'warning-circle')).' '.$c[0].' <span class="time">'.$c[3].'</span></div>'; return '<div class="block install_checks">'.$html.'</div>'; };
echo '<div class="title">'.lang('Расширения PHP','Розширення PHP').'</div>'.$checks(system_extensions()).'<div class="title">'.lang('Проверка конфигурации','Перевірка конфігурації').'</div>'.$checks(system_checks());

echo '<div class="title">'.lang('Хранилище','Сховище').'</div><div class="block">';
$total = 0;
foreach (system_storage() as $name => $size) {$total += $size; echo info_row($name, file_size_text($size));}
echo info_row(lang('Всего','Усього'), '<b>'.file_size_text($total).'</b>').'</div>';

echo '<div class="title">'.lang('Резервные копии базы','Резервні копії бази').'</div><div class="block">';
foreach (array_slice(array_reverse(glob(HOME.'/incfiles/backup/db_*') ?: array()), 0, 10) as $file) echo info_row(date('d.m.Y H:i', filemtime($file)), h(basename($file)).' ('.file_size_text(filesize($file)).')');
echo '<p class="time">'.lang('Файлы лежат в папке incfiles/backup и доступны только через FTP или файловый менеджер хостинга.','Файли лежать у папці incfiles/backup і доступні лише через FTP або файловий менеджер хостингу.').'</p>
	<form class="js_form" method="post" action="'.URL.'/adm/system.php"><input type="hidden" name="act" value="backup"/><input class="button2" type="submit" value="'.lang('Создать копию','Створити копію').'"/></form></div>';

echo '<div class="title">'.lang('Журнал ошибок','Журнал помилок').'</div><div class="block">';
$log = is_file($log_file) ? (string)file_get_contents($log_file, false, null, max(0, filesize($log_file) - 12000)) : '';
if (trim($log) === '') echo '<div class="check_ok">'.icon('check-circle').' '.lang('Ошибок не зафиксировано','Помилок не зафіксовано').'</div>';
else echo '<pre class="log">'.h(mb_scrub(trim($log), 'UTF-8')).'</pre><form class="js_form" method="post" action="'.URL.'/adm/system.php"><input type="hidden" name="act" value="log_clear"/><input class="button2" id="bg_gray" type="submit" value="'.lang('Очистить журнал','Очистити журнал').'"/></form>';
echo '</div>';

require_once '../incfiles/foot.php';
