<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? $user_id);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');
$own = !empty($user_id) && $user_id == $id;

if ($own && isset($_FILES['file']) && avatar_save(upload_files('file')[0])) go(URL.'/?id='.$id);

$title = $arr_user['name'].' '.$arr_user['surname'].' :: Аватарки';
require_once '../incfiles/head.php';
user_access_page($arr_user, 'photos');

$all = db_count("`avatars` WHERE `user_id` = '".$id."'");
echo title_back('/photos/?id='.$id, 'Аватарки', (string)$all).err($err);
if ($own) echo '<div class="block2"><form class="js_form" data-go="'.URL.'/?id='.$id.'" action="'.URL.'/avatars/?id='.$id.'" method="post" enctype="multipart/form-data">
	<input class="input2" name="file" type="file" accept="image/*" required/> <input class="button2" type="submit" value="'.lang('Загрузить','Завантажити').'"/> <span class="time">'.lang('до','до').' '.upload_max_text().'</span></form></div>';
if ($all == 0) echo empty_block(lang('Аватарок пока нет','Аватарок поки немає'), 'user-circle');
list($p, $cp, $start) = page_range($all, 30);
echo '<div class="photo_grid">';
$res = $mysqli->query("SELECT * FROM `avatars` WHERE `user_id` = '".$id."' ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 30");
while ($arr = $res->fetch_assoc()) echo a('/avatars/preview.php?fid='.$arr['id'], '<img loading="lazy" src="'.URL.'/files/avatars/'.$id.'/mini/'.$arr['name'].'" alt=""/>');
echo '</div>';
navi($p, $cp, URL.'/avatars/?id='.$id.'&');

require_once '../incfiles/foot.php';
