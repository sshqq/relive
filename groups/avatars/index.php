<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');

$admin = group_role($arr_group) >= 2;
if ($admin && isset($_FILES['file']) && group_avatar_save($id, upload_files('file')[0])) go(URL.'/groups/?id='.$id);

$title = $arr_group['name'].' :: Аватарки';
require_once '../../incfiles/head.php';
group_access($arr_group);

$all = db_count("`groups_avatars` WHERE `group_id` = '".$id."'");
echo title_back('/groups/?id='.$id, $arr_group['name'].' '.icon('caret-right').' Аватарки', $all).err($err);
if ($admin) echo '<div class="block2"><form class="js_form" data-go="'.URL.'/groups/?id='.$id.'" action="'.URL.'/groups/avatars/?id='.$id.'" method="post" enctype="multipart/form-data">
	<input class="input2" name="file" type="file" accept="image/*" required/> <input class="button2" type="submit" value="'.lang('Загрузить','Завантажити').'"/></form></div>';
if ($all == 0) echo empty_block(lang('Аватарок пока нет','Аватарок поки немає'), 'image');
list($p, $cp, $start) = page_range($all, 24);
echo '<div class="photo_grid">';
$res = $mysqli->query("SELECT * FROM `groups_avatars` WHERE `group_id` = '".$id."' ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 24");
while ($arr = $res->fetch_assoc()) echo a('/groups/avatars/preview.php?fid='.$arr['id'], '<img loading="lazy" src="'.URL.'/files/groups/avatars/'.$id.'/mini/'.$arr['name'].'" alt=""/>');
echo '</div>';
navi($p, $cp, URL.'/groups/avatars/?id='.$id.'&');

require_once '../../incfiles/foot.php';
