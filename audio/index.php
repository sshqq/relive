<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');
$own = !empty($user_id) && $user_id == $id;

// Вибір треку для запису на стіні, у спільноті або на форумі
$target = '';
if (!empty($_GET['target']) && !empty($_GET['from'])) $target = 'target='.h($_GET['target']).'&from='.(int)$_GET['from'];

if ($own && isset($_FILES['file']))
{
	foreach (array_slice(upload_files('file'), 0, 20) as $file) if ($e = audio_upload($file)) $err = h(mb_scrub($file['name'])).': '.$e;
	if (!$err) go(URL.'/audio/?id='.$id);
}
if ($own && !empty($_GET['del'])) playlist_save($id, list_del(playlist_get($id)['tracks'], $_GET['del']));

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Аудиозаписи','Аудіозаписи');
require_once '../incfiles/head.php';
user_access_page($arr_user, 'media');

$q = id_list(playlist_get($id)['tracks']);
echo '<div class="title"><div class="right">'.count($q).'</div>
	<a href="'.URL.'/?id='.$id.'" onclick="Page.Go(this.href); return false">'.$arr_user['name'].' '.$arr_user['surname'].'</a> '.icon('caret-right').' '.lang('Аудиозаписи','Аудіозаписи').'</div>';

if ($own) echo err($err).'<div class="block2"><form class="js_form" data-go="'.URL.'/audio/?id='.$id.'" action="'.URL.'/audio/?id='.$id.'" method="post" enctype="multipart/form-data">
	<input class="input2" name="file[]" type="file" accept=".mp3,audio/mpeg" multiple required/>
	<input class="button2" type="submit" value="'.lang('Загрузить','Завантажити').'"/> <span class="time">MP3, '.lang('до','до').' '.upload_max_text().'</span></form></div>';

if (!$q) echo empty_block(lang('Аудиозаписей пока нет','Аудіозаписів поки немає'), 'music-notes');
else
{
	list($p, $cp, $start) = page_range(count($q), 20);
	foreach (array_slice($q, $start, 20) as $track)
	{
		echo '<div class="block">';
		if ($target) echo '<a class="right button3" href="'.URL.'/audio/select.php?fid='.$track.'&'.$target.'" title="'.lang('Прикрепить','Прикріпити').'" onclick="Page.Go(this.href); return false">'.icon('plus').'</a>';
		else if ($own) echo '<a class="right" href="'.URL.'/audio/?id='.$id.'&p='.$p.'&del='.$track.'" title="'.lang('Убрать из списка','Прибрати зі списку').'" onclick="Page.Go(this.href); return false">'.icon('x').'</a>';
		else if (!empty($user_id)) echo '<a class="right" href="'.URL.'/ajax/addtrack.php?id='.$track.'" title="'.lang('Добавить к себе','Додати до себе').'" onclick="Audio.AddTrack('.$track.'); return false">'.icon('plus').'</a>';
		echo track($track).'</div>';
	}
	navi($p, $cp, URL.'/audio/?id='.$id.'&'.($target ? $target.'&' : ''));
}

require_once '../incfiles/foot.php';
