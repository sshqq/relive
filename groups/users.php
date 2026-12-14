<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');

$title = $arr_group['name'].' :: '.lang('Участники','Учасники');
require_once '../incfiles/head.php';
group_access($arr_group);

$tabs = array('/groups/users.php?id='.$id => lang('Участники','Учасники').' <b>'.$arr_group['count_users'].'</b>', '/groups/users_adm.php?id='.$id => lang('Администрация','Адміністрація'));
echo title_back('/groups/?id='.$id, $arr_group['name']).tabs($tabs, '/groups/users.php?id='.$id);

$q = array_reverse(id_list($arr_group['users']));
list($p, $cp, $start) = page_range(count($q), 20);
foreach (array_slice($q, $start, 20) as $u)
{
	$role = group_role($arr_group, $u);
	echo '<div class="block list_row">'.user_name($u).($role ? '<span class="label">'.group_role_name($role).'</span>' : '').'</div>';
}
navi($p, $cp, URL.'/groups/users.php?id='.$id.'&');

require_once '../incfiles/foot.php';
