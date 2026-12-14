<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');

$title = $arr_group['name'].' :: '.lang('Стена','Стіна');
require_once '../../incfiles/head.php';
group_access($arr_group);

echo '<div class="title"><div class="right">'.$arr_group['count_wall'].'</div><a href="'.URL.'/groups/?id='.$id.'" onclick="Page.Go(this.href); return false">'.$arr_group['name'].'</a> '.icon('caret-right').' '.lang('Стена','Стіна').'</div>';
wall_list('group_wall', $id);

require_once '../../incfiles/foot.php';
