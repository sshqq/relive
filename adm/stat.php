<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need();
$title = lang('Статистика сообщества','Статистика спільноти');
require_once '../incfiles/head.php';

$day = mktime(0, 0, 0); $week = time() - 86400 * 7; $month = time() - 86400 * 30;
echo adm_title($title).'<div class="block table_box"><table class="table"><tr><th></th><th>'.lang('Сегодня','Сьогодні').'</th><th>7 '.lang('дней','днів').'</th><th>30 '.lang('дней','днів').'</th><th>'.lang('Всего','Усього').'</th></tr>';
foreach (array(
	lang('Активные пользователи','Активні користувачі') => array('users', 'visit'),
	lang('Регистрации','Реєстрації') => array('users', 'regtime'),
	lang('Записи на стенах','Записи на стінах') => array('wall', 'time'),
	lang('Записи в сообществах','Записи у спільнотах') => array('groups_wall', 'time'),
	lang('Комментарии','Коментарі') => array('wall_comm', 'time'),
	'Фото' => array('photos_file', 'time'),
	lang('Видео','Відео') => array('video', 'time'),
	lang('Сообщества','Спільноти') => array('groups', 'time'),
	lang('Жалобы','Скарги') => array('reports', 'time'),
) as $name => $t)
{
	echo '<tr><td>'.$name.'</td>';
	foreach (array($day, $week, $month) as $since) echo '<td>'.db_count("`".$t[0]."` WHERE `".$t[1]."` >= '".$since."'").'</td>';
	echo '<td><b>'.db_count("`".$t[0]."`").'</b></td></tr>';
}
echo '</table></div>';

require_once '../incfiles/foot.php';
