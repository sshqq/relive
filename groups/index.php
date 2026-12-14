<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');

$ok = group_join_handle($arr_group);

if (group_can_write($arr_group) && !empty($_POST['form_wall']))
{
	$err = wall_publish('group_wall', $id, !empty($_POST['from_group']) && group_role($arr_group) >= 2 ? 1 : 0);
	$arr_group = group_get($id, true);
}

$title = $arr_group['name'];
require_once '../incfiles/head.php';

$role = group_role($arr_group);
$black = !empty($user_id) && in_array($user_id, id_list($arr_group['blacklist']));
echo '<div class="group_head block"><a href="'.URL.($arr_group['avatar'] ? '/groups/avatars/preview.php?fname='.$arr_group['avatar'] : '/groups/avatars/?id='.$id).'" onclick="Page.Go(this.href); return false"><img class="group_avatar" src="'.URL.($arr_group['avatar'] ? '/files/groups/avatars/'.$id.'/mini/'.$arr_group['avatar'] : '/design/img/noavatar.png').'" alt=""/></a>
	<div class="group_info"><h2>'.$arr_group['name'].'</h2>
	<span class="time">'.icon($arr_group['type'] == 1 ? 'lock-simple' : 'globe').' '.($arr_group['type'] == 1 ? lang('Закрытое сообщество','Закрита спільнота') : lang('Открытое сообщество','Відкрита спільнота')).' &middot; '.people($arr_group['count_users']).'</span>
	'.($role ? ' <span class="label">'.group_role_name($role).'</span>' : '').'
	'.(!empty($arr_group['status']) ? '<div class="status">'.smiles($arr_group['status']).'</div>' : '').'
	<div class="profil_button">'.group_join_button($arr_group);
if (group_member($arr_group) && !group_banned($arr_group)) echo a('/groups/invite.php?id='.$id, icon('user-plus').lang('Пригласить','Запросити'), 'class="button2" id="bg_gray"');
if ($role > 0 || is_admin()) echo a('/groups/adm/?id='.$id, icon('gear').lang('Управление','Керування').($role >= 1 && $arr_group['count_new_users'] + $arr_group['count_moder_wall'] > 0 ? ' <b>'.($arr_group['count_new_users'] + $arr_group['count_moder_wall']).'</b>' : ''), 'class="button2" id="bg_gray"');
echo '</div></div>';
if (!empty($user_id) && !$role) echo drop_menu(report_link('groups', $id));
echo '</div>'.ok($ok);

if (group_can_view($arr_group))
{
	$info = info_row(lang('Город','Місто'), city_text($arr_group)).info_row(lang('Сайт','Сайт'), site_link($arr_group['url']));
	if (!empty($arr_group['about'])) $info .= '<div class="post_text">'.links(smiles(cut($arr_group['about'], URL.'/groups/info.php?id='.$id))).'</div>';
	if ($info) echo '<div class="block">'.$info.'</div>';
	echo '<div class="panel">'
		.($arr_group['access_forum'] != 2 ? a('/groups/forum/?id='.$id, '<b>'.$arr_group['count_forum'].'</b>'.lang('Обсуждения','Обговорення')) : '')
		.a('/groups/users.php?id='.$id, '<b>'.$arr_group['count_users'].'</b>'.lang('Участники','Учасники'))
		.a('/groups/users_adm.php?id='.$id, '<b>'.count(array_unique(array_merge(array($arr_group['user_id']), id_list($arr_group['admins']), id_list($arr_group['moders'])))).'</b>'.lang('Администрация','Адміністрація'))
		.a('/groups/info.php?id='.$id, '<b>'.icon('info').'</b>'.lang('Информация','Інформація')).'</div>';
}
group_access($arr_group);

if (group_can_write($arr_group))
{
	$extra = $role >= 2 ? '<label class="check_row"><input type="checkbox" name="from_group" value="1" checked/> '.lang('От имени сообщества','Від імені спільноти').'</label>' : '';
	echo wall_form(URL.'/groups/?id='.$id, URL.'/groups/wall/upload.php?from='.$id, $extra);
}
else if (group_member($arr_group) && !group_banned($arr_group) && $arr_group['access_wall'] == 3)
	echo '<div class="block">'.a('/groups/wall/add.php?id='.$id, icon('note-pencil').lang('Предложить запись','Запропонувати запис'), 'class="button2"').'</div>';

echo '<div class="title"><div class="right">'.$arr_group['count_wall'].'</div>'.lang('Записи','Записи').'</div>';
wall_list('group_wall', $id);

require_once '../incfiles/foot.php';
