<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

// Прикріплює власне фото до запису
$fid = (int)($_GET['fid'] ?? 0);
$target = $_GET['target'] ?? '';
$from = (int)($_GET['from'] ?? 0);
if (!in_array($target, array('wall', 'group_wall', 'group_forum'))) go(URL.'/');

if (($_GET['album'] ?? '') == 'wall_photos')
{
	$arr = db_row("SELECT * FROM `wall_photos` WHERE `id` = '".$fid."' AND `user_id` = '".$user_id."' LIMIT 1");
	if ($arr) wall_cache_add('photos', $arr['name']);
}
else
{
	$arr = db_row("SELECT * FROM `photos_file` WHERE `id` = '".$fid."' AND `user_id` = '".$user_id."' LIMIT 1");
	if ($arr && make_dirs(HOME.'/files/wall/'.$user_id, array('photos', 'photos/icons', 'photos/mini', 'photos/preview')))
	{
		// Копія: видалення фото з альбому не зіпсує запис
		$name = new_file_name();
		if (wall_cache_add('photos', $name)) foreach (array('', 'icons/', 'mini/', 'preview/') as $sub) @copy(HOME.'/files/photos/'.$user_id.'/'.$sub.$arr['name'], HOME.'/files/wall/'.$user_id.'/photos/'.$sub.$name);
	}
}

go(attach_return($target, $from));
