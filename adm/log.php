<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need(1);
$names = array(
	'ban' => lang('Блокировка','Блокування'), 'unban' => lang('Разблокировка','Розблокування'), 'level' => lang('Изменение прав','Зміна прав'), 'user_edit' => lang('Изменение данных','Зміна даних'), 'logout' => lang('Завершение сеансов','Завершення сеансів'),
	'report_ok' => lang('Жалоба: меры приняты','Скарга: заходів вжито'), 'report_no' => lang('Жалоба отклонена','Скаргу відхилено'), 'report_del' => lang('Жалоба: материал удален','Скарга: матеріал видалено'),
	'post_del' => lang('Удаление записи','Видалення запису'), 'comm_del' => lang('Удаление комментария','Видалення коментаря'), 'group_del' => lang('Удаление сообщества','Видалення спільноти'), 'mail_view' => lang('Просмотр переписки из жалобы','Перегляд листування зі скарги'),
	'settings' => lang('Настройки сайта','Налаштування сайту'), 'backup' => lang('Резервная копия','Резервна копія'), 'gifts' => lang('Подарки','Подарунки'), 'reg_del' => lang('Удаление регистрации','Видалення реєстрації'), 'log_clear' => lang('Очистка журнала ошибок','Очищення журналу помилок'),
);
$title = lang('Журнал действий администрации','Журнал дій адміністрації');
require_once '../incfiles/head.php';
echo adm_title($title);
$all = db_count("`admin_log`");
if ($all == 0) echo empty_block(lang('Журнал пуст','Журнал порожній'), 'clipboard-text');
list($p, $cp, $start) = page_range($all, 30);
$res = $mysqli->query("SELECT * FROM `admin_log` ORDER BY `id` DESC LIMIT ".$start.", 30");
while ($arr = $res->fetch_assoc()) echo '<div class="block"><div class="right">'.vtime($arr['time']).'</div><b>'.($names[$arr['action']] ?? h($arr['action'])).'</b> '.h($arr['item']).'<br/><span class="time">'.($arr['user_id'] ? user_name3($arr['user_id']) : '-').', IP '.h($arr['ip']).'</span></div>';
navi($p, $cp, URL.'/adm/log.php?');

require_once '../incfiles/foot.php';
