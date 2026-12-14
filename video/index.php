<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? $user_id);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');
$own = !empty($user_id) && $user_id == $id;
$target = $own ? attach_target() : '';

if ($own && isset($_POST['url']))
{
	$name = youtube_id($_POST['url']);
	$name_video = text_limit(check($_POST['title'] ?? ''), 200);
	$about = text_limit(check($_POST['about'] ?? ''), 10000);
	if ($name === '') $err = lang('Укажите ссылку на видео YouTube.','Вкажіть посилання на відео YouTube.');
	else if ($name_video === '') $err = lang('Укажите название.','Вкажіть назву.');
	else if (db_count("`video` WHERE `user_id` = '".$user_id."' AND BINARY `name` = '".$name."'")) $err = lang('Это видео уже добавлено.','Це відео вже додано.');
	else
	{
		if (make_dirs(HOME.'/files/video/'.$user_id)) youtube_thumb($name, HOME.'/files/video/'.$user_id.'/'.$name.'.jpg');
		$mysqli->query("INSERT INTO `video` SET `user_id` = '".$user_id."', `name` = '".$name."', `title` = '".$name_video."', `about` = '".$about."', `ulike` = '', `time` = '".time()."'");
		$new = (int)$mysqli->insert_id;
		$mysqli->query("UPDATE `users` SET `count_video` = '".db_count("`video` WHERE `user_id` = '".$user_id."'")."' WHERE `id` = '".$user_id."'");
		go(URL.'/video/preview.php?id='.$new);
	}
}

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Видеозаписи','Відеозаписи');
require_once '../incfiles/head.php';
user_access_page($arr_user, 'media');

echo '<div class="title">'.($own && !$target ? '<a class="right" href="#" onclick="Title.Open(); return false">'.icon('plus').lang('Добавить видео','Додати відео').'</a>' : '').user_link($arr_user).' '.icon('caret-right').' '.lang('Видеозаписи','Відеозаписи').'</div>'.err($err);
if ($own && !$target) echo '<div id="title_menu" class="block"><form class="js_form" action="'.URL.'/video/?id='.$id.'" method="post">
	<label>'.lang('Ссылка на видео YouTube','Посилання на відео YouTube').'<input class="input" type="text" name="url" placeholder="https://" required/></label>
	<label>'.lang('Название','Назва').'<input class="input" type="text" name="title" maxlength="200" required/></label>
	<label>'.lang('Описание','Опис').'<textarea class="input" name="about" rows="3" maxlength="10000"></textarea></label>
	<input class="button2" type="submit" value="'.lang('Добавить','Додати').'"/></form></div>';
if (!$target) echo tabs(array('/video/?id='.$id => $own ? lang('Мои','Мої') : lang('Все','Усі'), '/video/search.php' => lang('Новое на сайте','Нове на сайті')), '/video/?id='.$id);

$all = db_count("`video` WHERE `user_id` = '".$id."'");
if ($all == 0) echo empty_block(lang('Видеозаписей пока нет','Відеозаписів поки немає'), 'video');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT * FROM `video` WHERE `user_id` = '".$id."' ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc()) echo video_row($arr, $target ? '/video/select.php?id='.$arr['id'].$target : '');
navi($p, $cp, URL.'/video/?id='.$id.$target.'&');

require_once '../incfiles/foot.php';
