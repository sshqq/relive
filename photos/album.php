<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_album = db_row("SELECT * FROM `photos_albums` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_album) go(URL.'/');
$arr_user = user_get($arr_album['user_id']);
$own = !empty($user_id) && $user_id == $arr_user['id'];
$target = $own ? attach_target() : '';

$title = $arr_album['name'].' :: '.$arr_user['name'].' '.$arr_user['surname'];
require_once '../incfiles/head.php';
user_access_page($arr_user, 'photos');

$link = '/photos/album.php?id='.$id;
$menu = $own ? a('/photos/edit_album.php?id='.$id, icon('pencil-simple').lang('Редактировать альбом','Редагувати альбом')).a('/photos/del_album.php?id='.$id, icon('trash').lang('Удалить альбом','Видалити альбом')) : '';
echo title_back('/photos/?id='.$arr_user['id'].$target, $arr_album['name'], (string)$arr_album['count_photos']);
if (!album_can_view($arr_album)) {echo err(lang('Владелец ограничил доступ к этому альбому.','Власник обмежив доступ до цього альбому.')); require_once '../incfiles/foot.php'; exit;}

echo '<div class="block">'.drop_menu($menu).lang('Автор','Автор').': '.user_link($arr_user).'<br/><span class="time">'.lang('Обновлен','Оновлено').': '.vtime($arr_album['uptime']).($own ? ', '.mb_strtolower(album_access()[$arr_album['access']]) : '').'</span>'.($arr_album['about'] !== '' ? '<div class="post_text">'.links(smiles($arr_album['about'])).'</div>' : '').'</div>';
if ($own && !$target) echo '<div class="block">'.a('/photos/upload.php?id='.$id, icon('upload-simple').lang('Загрузить фото','Завантажити фото'), 'class="button2"').'</div>';

$all = db_count("`photos_file` WHERE `aid` = '".$id."'");
if ($all == 0) echo empty_block(lang('В альбоме пока нет фотографий','В альбомі поки немає фотографій'), 'images');
list($p, $cp, $start) = page_range($all, 30);
echo '<div class="photo_grid">';
$res = $mysqli->query("SELECT * FROM `photos_file` WHERE `aid` = '".$id."' ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 30");
while ($arr = $res->fetch_assoc()) echo a('/photos/'.($target ? 'select.php' : 'preview.php').'?fid='.$arr['id'].$target, '<img loading="lazy" src="'.URL.'/files/photos/'.$arr['user_id'].'/mini/'.$arr['name'].'" alt=""/>');
echo '</div>';
navi($p, $cp, URL.$link.$target.'&');

require_once '../incfiles/foot.php';
