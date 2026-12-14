<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_post = item_get('group_wall', $id);
if (!$arr_post) go(URL.'/');
$arr_group = group_get($arr_post['wall_id']);
if (!$arr_group['id']) go(URL.'/');

post_handle('group_wall', $arr_post);
if ($arr_post['type'] == 'update_avatar') go(URL.'/groups/avatars/preview.php?fname='.$arr_post['photos']);
if (item_can_view('group_wall', $arr_post)) comments_handle('group_wall', $arr_post);
$arr_post = item_get('group_wall', $id);

$title = $arr_group['name'].' :: '.lang('Просмотр записи','Перегляд запису');
require_once '../../incfiles/head.php';
group_access($arr_group);

$count = count(id_list($arr_post['photos']));
$n = (int)($_GET['n'] ?? 0);
if ($n < 1 || $n > $count || $count < 2) $n = 0;

echo '<div class="title"><a class="title_a_img" href="'.URL.'/groups/?id='.$arr_group['id'].'" title="'.lang('К сообществу','До спільноти').'" onclick="Page.Go(this.href); return false">'.icon('arrow-left').'</a>'.$arr_group['name'].'</div>';
echo post_view('group_wall', $arr_post, 2, '', false, $n);
if ($n) photo_nav($n, $count, URL.'/groups/wall/post.php?id='.$id.'&');
if ($arr_group['access_comm'] != 2 || $arr_post['comm'] > 0 || group_role($arr_group) > 0) comments_show('group_wall', $arr_post, URL.'/groups/wall/post.php?id='.$id);

require_once '../../incfiles/foot.php';
