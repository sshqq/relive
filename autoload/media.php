<?php

/*
 * Аватарки, обкладинки, фотоальбоми та відео.
 */

// Нова аватарка з файла, який уже лежить у files/avatars/{id}: альбом, профіль, запис на стіні
function avatar_set($name) {
	global $user_id;
	db_exec("INSERT INTO `avatars` SET `name` = ?, `user_id` = ?, `ulike` = '', `time` = ?", array($name, $user_id, time()));
	db_exec("INSERT INTO `wall` SET `photos` = ?, `user_id` = ?, `wall_id` = ?, `repost_id` = 0, `type` = 'update_avatar', `ulike` = '', `urepost` = '', `time` = ?", array($name, $user_id, $user_id, time()));
	db_exec("UPDATE `users` SET `avatar` = ?, `count_avatars` = ?, `count_wall` = `count_wall` + 1 WHERE `id` = ?", array($name, db_count("`avatars` WHERE `user_id` = '".(int)$user_id."'"), $user_id));
}

function avatar_save($file) {
	global $user_id, $err;
	$name = image_save($file, 'avatars/'.(int)$user_id, $err);
	if (!$name) return false;
	avatar_set($name);
	return true;
}

// Фото з альбому стає аватаркою: файли копіюються, щоб не залежати від альбому
function avatar_from_photo($arr_photo) {
	global $user_id;
	$from = HOME.'/files/photos/'.(int)$arr_photo['user_id'].'/';
	$to = HOME.'/files/avatars/'.(int)$user_id.'/';
	if (!is_file($from.$arr_photo['name']) || !make_dirs(rtrim($to, '/'), array('icons', 'mini', 'preview'))) return;
	$name = new_file_name();
	foreach (array('', 'icons/', 'mini/', 'preview/') as $sub) @copy($from.$sub.$arr_photo['name'], $to.$sub.$name);
	avatar_set($name);
}

// Обкладинка сторінки: одна на користувача, попередня видаляється
function cover_save($file) {
	global $user_id, $user, $err;
	$err = image_error($file);
	if ($err) return false;
	$img = image_open($file['tmp_name']);
	$name = new_file_name();
	if (!$img || !make_dirs(HOME.'/files/covers') || !image_copy($img, 1280, 400, true, HOME.'/files/covers/'.$name)) {$err = lang('Не удалось сохранить файл.','Не вдалося зберегти файл.'); return false;}
	cover_del();
	db_exec("UPDATE `users` SET `cover` = ? WHERE `id` = ?", array($name, $user_id));
	$user['cover'] = $name;
	return true;
}

function cover_del() {
	global $user_id, $user;
	if (!empty($user['cover'])) @unlink(HOME.'/files/covers/'.basename($user['cover']));
	db_exec("UPDATE `users` SET `cover` = '' WHERE `id` = ?", array($user_id));
	$user['cover'] = '';
}

// Додає фото до альбому; повертає назву або false
function photo_add($file, $arr_album) {
	global $user_id, $err;
	$name = image_save($file, 'photos/'.(int)$user_id, $err);
	if (!$name) return false;
	$id = (int)$arr_album['id'];
	db_exec("INSERT INTO `photos_file` SET `name` = ?, `user_id` = ?, `aid` = ?, `ulike` = '', `uptime` = ?, `time` = ?", array($name, $user_id, $id, time(), time()));
	db_exec("UPDATE `photos_albums` SET `count_photos` = ?, `cover` = ?, `uptime` = ? WHERE `id` = ?", array(db_count("`photos_file` WHERE `aid` = '".$id."'"), $name, time(), $id));
	db_exec("UPDATE `users` SET `count_photos` = ? WHERE `id` = ?", array(db_count("`photos_file` WHERE `user_id` = '".(int)$user_id."'"), $user_id));
	return $name;
}

function album_del($arr_album) {
	global $mysqli;
	$res = $mysqli->query("SELECT * FROM `photos_file` WHERE `aid` = '".(int)$arr_album['id']."'");
	foreach ($res->fetch_all(MYSQLI_ASSOC) as $arr) item_delete('photo', $arr);
	db_exec("DELETE FROM `photos_albums` WHERE `id` = ?", array($arr_album['id']));
}

function album_access() {
	return array(0 => lang('Видят все','Бачать усі'), 1 => lang('Только друзья','Тільки друзі'), 2 => lang('Только я','Тільки я'));
}

// Форма альбому: назва, опис, доступ
function album_post() {
	$name = text_limit(check($_POST['name'] ?? ''), 100);
	$about = text_limit(check($_POST['about'] ?? ''), 500);
	$access = (int)($_POST['access'] ?? 0);
	return array($name, $about, isset(album_access()[$access]) ? $access : 0);
}

function album_form($action, $arr, $button) {
	return '<form class="js_form" action="'.$action.'" method="post">
	<label>'.lang('Название','Назва').'<input class="input" type="text" name="name" maxlength="100" value="'.($arr['name'] ?? '').'" required/></label>
	<label>'.lang('Описание','Опис').'<textarea class="input" name="about" rows="2" maxlength="500">'.no_tags($arr['about'] ?? '').'</textarea></label>
	<label>'.lang('Доступ','Доступ').'<select class="input" name="access">'.options(album_access(), $arr['access'] ?? 0).'</select></label>
	<input class="button2" type="submit" value="'.$button.'"/></form>';
}

// Сторінка перегляду одного зображення (фото або аватарка)
function image_view($dir, $name, $n, $all, $nav, $menu, $panel, $info) {
	$src = URL.'/files/'.$dir.'/';
	echo '<div class="block">'.drop_menu($menu).$info.'<div class="clear"></div><div class="post_photos"><a href="'.$src.$name.'" onclick="Photo.Open(this.href); return false"><img class="preview" src="'.$src.'preview/'.$name.'" alt=""/></a></div>';
	photo_nav($n, $all, $nav);
	echo ($panel ? '<div class="post_panel">'.$panel.'</div>' : '').'</div>';
}

// Порядковий номер елемента в альбомі (нові спочатку)
function image_number($table, $where, $arr) {
	return db_count("`".$table."` WHERE ".$where." AND (`time` > '".(int)$arr['time']."' OR (`time` = '".(int)$arr['time']."' AND `id` > '".(int)$arr['id']."'))") + 1;
}

// --- Відео YouTube ---

function youtube_id($url) {
	$url = trim((string)$url);
	if (preg_match('/^[A-Za-z0-9_-]{11}$/', $url)) return $url;
	return preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~i', $url, $m) ? $m[1] : '';
}

// Завантажує заставку відео. Адреса складається лише з перевіреного id, тож запит іде тільки до YouTube
function youtube_thumb($name, $path) {
	$url = 'https://img.youtube.com/vi/'.$name.'/hqdefault.jpg';
	$data = false;
	if (function_exists('curl_init'))
	{
		$ch = curl_init($url);
		curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false));
		$data = curl_exec($ch);
		if (curl_getinfo($ch, CURLINFO_HTTP_CODE) != 200) $data = false;
		curl_close($ch);
	}
	else if (ini_get('allow_url_fopen')) $data = @file_get_contents($url, false, stream_context_create(array('http' => array('timeout' => 8))), 0, 2097152);
	$img = $data ? @imagecreatefromstring($data) : false;
	return $img ? image_copy($img, 480, 360, false, $path) : false;
}

function video_thumb($arr) {
	$file = 'files/video/'.$arr['user_id'].'/'.$arr['name'].'.jpg';
	return is_file(HOME.'/'.$file) ? '<img loading="lazy" src="'.URL.'/'.$file.'" alt=""/>' : '<span class="no_image"></span>';
}

function video_row($arr, $link = '', $author = false) {
	return '<div class="block video_row">'.a($link ?: '/video/preview.php?id='.$arr['id'], video_thumb($arr).icon('play-circle'), 'class="video_link"').'<div>'
		.a($link ?: '/video/preview.php?id='.$arr['id'], '<b>'.$arr['title'].'</b>').'<br/>'.($author ? a('/?id='.$arr['user_id'], user_name3($arr['user_id'])).', ' : '').vtime($arr['time'])
		.($arr['clike'] > 0 ? ' <span class="time">'.icon('heart').' '.$arr['clike'].'</span>' : '').(!empty($arr['about']) ? '<div class="post_text">'.h(text_limit(plain($arr["about"]), 160)).'</div>' : '').'</div></div>';
}
