<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');

$title = $arr_group['name'].' :: '.lang('Администрация','Адміністрація');
require_once '../incfiles/head.php';
group_access($arr_group);

$tabs = array('/groups/users.php?id='.$id => lang('Участники','Учасники').' <b>'.$arr_group['count_users'].'</b>', '/groups/users_adm.php?id='.$id => lang('Администрация','Адміністрація'));
echo title_back('/groups/?id='.$id, $arr_group['name']).tabs($tabs, '/groups/users_adm.php?id='.$id);

$list = array_unique(array_merge(array($arr_group['user_id']), id_list($arr_group['admins']), id_list($arr_group['moders'])));
foreach ($list as $u) echo '<div class="block list_row">'.user_name($u).'<span class="label">'.group_role_name(group_role($arr_group, $u)).'</span></div>';

require_once '../incfiles/foot.php';
