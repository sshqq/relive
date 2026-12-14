<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$id = (int)($_GET['id'] ?? 0);
$arr_album = db_row("SELECT * FROM `photos_albums` WHERE `id` = '".$id."' AND `user_id` = '".$user_id."' LIMIT 1");
if (!$arr_album) go(URL.'/photos/?id='.$user_id);

if (isset($_FILES['file']))
{
	$html = '';
	foreach (array_slice(upload_files('file'), 0, 30) as $file)
	{
		$name = photo_add($file, $arr_album);
		if (!$name) break;
		$html .= '<img class="preview_icons" src="'.URL.'/files/photos/'.$user_id.'/icons/'.$name.'" alt=""/>';
	}
	// Завантаження по одному файлу з JavaScript
	if ($ajax == 'yes')
	{
		if ($err) {http_response_code(422); $html = '<div class="simple_box"><div class="block">'.$err.'</div></div>';}
		exit($html);
	}
	if (!$err) go(URL.'/photos/album.php?id='.$id);
}

$title = lang('Загрузить фото','Завантажити фото').' :: '.$arr_album['name'];
require_once '../incfiles/head.php';
echo title_back('/photos/album.php?id='.$id, $arr_album['name'].' '.icon('caret-right').' '.lang('Загрузить фото','Завантажити фото')).err($err).'<div class="block">';
if ($site_version == 'lite') echo '<form action="'.URL.'/photos/upload.php?id='.$id.'" method="post" enctype="multipart/form-data">
	<input class="input2" name="file[]" type="file" accept="image/*" multiple required/> <input class="button2" type="submit" value="'.lang('Загрузить','Завантажити').'"/></form>';
else echo '<label class="upload_box js_upload" data-action="'.URL.'/photos/upload.php?id='.$id.'" data-append="#uploaded">'.icon('upload-simple', 'icon_big').'<b>'.lang('Выберите фотографии','Виберіть фотографії').'</b><input type="file" accept="image/*" multiple hidden/></label>
	<div id="uploaded"></div>';
echo '<p class="time">JPG, PNG, GIF, WebP, '.lang('до','до').' '.upload_max_text().'</p>'.a('/photos/album.php?id='.$id, lang('Готово','Готово'), 'class="button2"').'</div>';

require_once '../incfiles/foot.php';
