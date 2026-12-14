<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need();

$title = lang('Админ-панель','Адмін-панель');
require_once '../incfiles/head.php';

$reports = db_count("`reports` WHERE `status` = 0");
echo '<div class="title">'.$title.'</div><div class="panel">
	'.a('/adm/reports.php', '<b>'.$reports.'</b>'.lang('Новые жалобы','Нові скарги')).'
	'.a('/adm/users.php', '<b>'.db_count("`users`").'</b>'.lang('Пользователи','Користувачі')).'
	'.a('/adm/users.php?filter=online', '<b>'.db_count("`users` WHERE `online` = 1").'</b>Онлайн').'
	'.a('/adm/users.php?filter=new', '<b>'.db_count("`users` WHERE `regtime` > '".(time() - 86400 * 7)."'").'</b>'.lang('Новые за неделю','Нові за тиждень')).'
	</div>';
if (is_admin() && is_file(HOME.'/install/index.php') && !is_file(HOME.'/incfiles/config.php')) echo err(lang('Нет файла настроек.','Немає файла налаштувань.'));
foreach (adm_menu() as $name => $items)
{
	$html = '';
	foreach ($items as $url => $item) if ($item[2] == 2 || is_admin()) $html .= a($url, '<li>'.icon($item[0]).$item[1].($url == '/adm/reports.php' && $reports ? '<span class="count">'.$reports.'</span>' : '').'</li>');
	if ($html) echo '<div class="title">'.$name.'</div><div class="content_block">'.$html.'</div>';
}

require_once '../incfiles/foot.php';
