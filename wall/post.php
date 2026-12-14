<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_post = item_get('wall', $id);
if (!$arr_post) go(URL.'/');
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".(int)$arr_post['wall_id']."' LIMIT 1");
if (!$arr_user) go(URL.'/');

post_handle('wall', $arr_post);
if ($arr_post['type'] == 'update_avatar') go(URL.'/avatars/preview.php?fname='.$arr_post['photos']);
if (item_can_view('wall', $arr_post)) comments_handle('wall', $arr_post);
$arr_post = item_get('wall', $id);

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Просмотр записи','Перегляд запису');
require_once '../incfiles/head.php';
user_access_page($arr_user);

$count = count(id_list($arr_post['photos']));
$n = (int)($_GET['n'] ?? 0);
if ($n < 1 || $n > $count || $count < 2) $n = 0;

echo '<div class="title"><a class="title_a_img" href="'.URL.'/?id='.$arr_user['id'].'" title="'.lang('К странице','До сторінки').'" onclick="Page.Go(this.href); return false">'.icon('arrow-left').'</a>'.$arr_user['name'].' '.$arr_user['surname'].'</div>';
echo post_view('wall', $arr_post, 2, '', false, $n);
if ($n) photo_nav($n, $count, URL.'/wall/post.php?id='.$id.'&');
comments_show('wall', $arr_post, URL.'/wall/post.php?id='.$id);

require_once '../incfiles/foot.php';
