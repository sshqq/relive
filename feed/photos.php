<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$title = lang('Новости','Новини');
require_once '../incfiles/head.php';
$tabs = array('/feed/' => lang('Друзья','Друзі'), '/feed/groups.php' => lang('Сообщества','Спільноти'), '/feed/photos.php' => 'Фото', '/feed/update.php' => lang('Обновления','Оновлення'), '/feed/search.php' => lang('Поиск','Пошук'));
echo '<div class="title">'.$title.'</div>'.tabs($tabs, '/feed/photos.php');

$where = "`friends` JOIN `photos_albums` ON `photos_albums`.`user_id` = `friends`.`friend_id` JOIN `users` ON `users`.`id` = `friends`.`friend_id`
	WHERE `friends`.`user_id` = '".$user_id."' AND `photos_albums`.`count_photos` > 0 AND `photos_albums`.`access` < 2 AND `users`.`access_photos` < 2";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Новых фотографий нет','Нових фотографій немає'), 'images');
list($p, $cp, $start) = page_range($all, 8);
$res = $mysqli->query("SELECT `photos_albums`.* FROM ".$where." ORDER BY `photos_albums`.`uptime` DESC LIMIT ".$start.", 8");
while ($arr = $res->fetch_assoc())
{
	echo '<div class="block">'.user_name($arr['user_id']).'<br/>'.vtime($arr['uptime']).' '.a('/photos/album.php?id='.$arr['id'], '<b>'.$arr['name'].'</b>').' <span class="time">'.$arr['count_photos'].' фото</span><div class="photo_grid">';
	$photos = $mysqli->query("SELECT * FROM `photos_file` WHERE `aid` = '".$arr['id']."' ORDER BY `time` DESC, `id` DESC LIMIT 6");
	while ($f = $photos->fetch_assoc()) echo a('/photos/preview.php?fid='.$f['id'], '<img loading="lazy" src="'.URL.'/files/photos/'.$arr['user_id'].'/mini/'.$f['name'].'" alt=""/>');
	echo '</div></div>';
}
navi($p, $cp, URL.'/feed/photos.php?');

require_once '../incfiles/foot.php';
