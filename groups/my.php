<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? $user_id);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');
$own = !empty($user_id) && $user_id == $id;
$act = $own && ($_GET['act'] ?? '') == 'invites' ? 'invites' : '';

// Відхилення запрошення; прийняття - кнопкою вступу на сторінці спільноти
if ($act == 'invites' && !empty($_GET['no'])) db_exec("DELETE FROM `groups_invites` WHERE `id` = ? AND `for_id` = ?", array((int)$_GET['no'], $user_id));

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Сообщества','Спільноти');
require_once '../incfiles/head.php';
user_access_page($arr_user, 'groups');

echo '<div class="title">'.user_link($arr_user).' '.icon('caret-right').' '.lang('Сообщества','Спільноти').'</div>';
$main = '/groups/my.php?id='.$id;
$tabs = array($main => ($own ? lang('Мои','Мої') : lang('Все','Усі')).' <b>'.$arr_user['count_groups'].'</b>');
if ($own)
{
	$invites = db_count("`groups_invites` WHERE `for_id` = '".$user_id."'");
	$tabs += array('/groups/admin.php' => lang('Управление','Керування'), '/groups/my.php?act=invites' => lang('Приглашения','Запрошення').($invites ? ' <b>'.$invites.'</b>' : ''));
}
$tabs['/groups/all_groups.php'] = lang('Найти','Знайти');
echo tabs($tabs, $act ? '/groups/my.php?act=invites' : $main);

if ($act == 'invites')
{
	$res = $mysqli->query("SELECT * FROM `groups_invites` WHERE `for_id` = '".$user_id."' ORDER BY `time` DESC LIMIT 100");
	if ($res->num_rows == 0) echo empty_block(lang('Приглашений нет','Запрошень немає'), 'envelope-open');
	while ($arr = $res->fetch_assoc()) echo '<div class="block">'.group_name($arr['group_id']).'<div class="time">'.lang('Приглашает','Запрошує').': '.a('/?id='.$arr['from_id'], user_name3($arr['from_id'])).'</div>
	<div class="form_panel">'.a('/groups/?id='.$arr['group_id'].'&group=in', lang('Вступить','Вступити'), 'class="button2"').' '.a('/groups/my.php?act=invites&no='.$arr['id'], lang('Отклонить','Відхилити'), 'class="button2" id="bg_gray"').'</div></div>';
}
else
{
	$q = id_list(my_groups($id));
	if (!$q) echo empty_block(lang('Сообществ пока нет','Спільнот поки немає'), 'users-three');
	list($p, $cp, $start) = page_range(count($q), 15);
	foreach (array_slice($q, $start, 15) as $g) echo '<div class="block">'.group_name($g).'</div>';
	navi($p, $cp, URL.$main.'&');
}

require_once '../incfiles/foot.php';
