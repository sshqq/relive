<?php

/*
 * Вивід записів стіни користувача (mod = wall) та спільноти (mod = group_wall).
 */

function post_photos_dir($mod, $arr) {
	return $mod == 'group_wall' && $arr['from_group'] > 0 ? 'groups/wall/'.$arr['wall_id'] : 'wall/'.$arr['user_id'];
}

function post_link($mod, $arr) {
	return URL.'/'.item_mods()[$mod]['view'].$arr['id'];
}

// Фото, відео та аудіо запису
function post_attach($mod, $arr, $n = 0) {
	$html = '';
	$link = post_link($mod, $arr);
	if (!empty($arr['photos']))
	{
		$dir = post_photos_dir($mod, $arr);
		$q = id_list($arr['photos']);
		$count = count($q);
		$html .= '<div class="post_photos'.($count > 1 && !$n ? ' post_photos_many' : '').'">';
		foreach ($q as $i => $name)
		{
			if ($n && $n != $i + 1) continue;
			$big = $count == 1 || $n;
			$name = basename($name);
			if (!is_file(HOME.'/files/'.$dir.'/photos/'.$name)) {$html .= '<span class="preview_mini no_image">'.icon('image-broken').'</span>'; continue;}
			$next = $big || !empty($arr['no_page']) ? URL.'/files/'.$dir.'/photos/'.$name : $link.'&n='.($i + 1);
			$html .= '<a href="'.$next.'" '.($big || !empty($arr['no_page']) ? 'onclick="Photo.Open(this.href); return false"' : 'onclick="Page.Go(this.href); return false"').'><img class="'.($big ? 'preview' : 'preview_mini').'" loading="lazy" src="'.URL.'/files/'.$dir.'/photos/'.($big ? 'preview' : 'mini').'/'.$name.'" alt=""/></a>';
		}
		$html .= '</div>';
	}
	if (!empty($arr['video']))
	{
		$html .= '<div class="post_photos">';
		foreach (id_list($arr['video']) as $name)
		{
			$name = basename($name);
			$img = $mod == 'group_wall' && $arr['from_group'] > 0 && is_file(HOME.'/files/groups/wall/'.$arr['wall_id'].'/video/'.$name.'.jpg') ? 'groups/wall/'.$arr['wall_id'].'/video/'.$name : 'video/'.$arr['user_id'].'/'.$name;
			if (is_file(HOME.'/files/'.$img.'.jpg')) $html .= '<a class="video_link" href="'.URL.'/video/preview.php?name='.$name.'&id_user='.$arr['user_id'].'" onclick="Page.Go(this.href); return false"><img class="preview" loading="lazy" src="'.URL.'/files/'.$img.'.jpg" alt=""/>'.icon('play-circle').'</a>';
			else $html .= '<span class="preview_mini no_image">'.icon('video').'</span>';
		}
		$html .= '</div>';
	}
	if (!empty($arr['audio'])) foreach (id_list($arr['audio']) as $track) $html .= track($track);
	return $html;
}

// Пункти меню "три крапки"
function post_menu($mod, $arr) {
	global $user_id;
	if (empty($user_id)) return '';
	$link = post_link($mod, $arr);
	$manage = item_can_manage($mod, $arr);
	$menu = '';
	if ($arr['type'] != 'update_avatar' && item_can_edit($mod, $arr)) $menu .= '<a href="'.URL.'/'.item_mods()[$mod]['path'].'/edit_post.php?id='.$arr['id'].'" onclick="Page.Go(this.href); return false">'.icon('pencil-simple').lang('Редактировать','Редагувати').'</a>';
	if (post_can_pin($mod, $arr)) $menu .= '<a href="'.$link.'&pin_post=1" onclick="Page.Go(this.href); return false">'.icon($arr['pinned'] ? 'push-pin-slash' : 'push-pin').($arr['pinned'] ? lang('Открепить','Відкріпити') : lang('Закрепить','Закріпити')).'</a>';
	if ($manage) $menu .= '<a href="'.$link.'&del_post=1" onclick="Post.Del(this); return false">'.icon('trash').lang('Удалить','Видалити').'</a>';
	if ($user_id != $arr['user_id']) $menu .= report_link($mod, $arr['id']);
	return $menu;
}

// Закріплює господар стіни, а у спільноті - власник, адміністратори та модератори
function post_can_pin($mod, $arr) {
	global $user_id;
	if (empty($user_id)) return false;
	if ($mod == 'wall') return $user_id == $arr['wall_id'];
	return group_role(item_group($mod, $arr)) > 0;
}

// Закріплення і видалення за посиланнями pin_post / del_post зі сторінки запису
function post_handle($mod, $arr) {
	global $mysqli, $ajax;
	$table = item_mods()[$mod]['table'];
	$wall = $mod == 'wall' ? URL.'/?id='.$arr['wall_id'] : URL.'/groups/?id='.$arr['wall_id'];
	if (!empty($_GET['pin_post']) && post_can_pin($mod, $arr))
	{
		$mysqli->query("UPDATE `".$table."` SET `pinned` = 0 WHERE `wall_id` = '".(int)$arr['wall_id']."' AND `id` != '".(int)$arr['id']."'");
		$mysqli->query("UPDATE `".$table."` SET `pinned` = 1 - `pinned` WHERE `id` = '".(int)$arr['id']."' LIMIT 1");
		go($wall);
	}
	if (!empty($_GET['del_post']) && item_can_manage($mod, $arr))
	{
		item_delete($mod, $arr);
		if (($_POST['ajax'] ?? '') == 'del') exit;
		go($wall);
	}
}

// Видалення запису, фото, аватарки або відео з файлами, коментарями та реакціями
function item_delete($mod, $arr) {
	global $mysqli;
	$info = item_mods()[$mod];
	$id = (int)$arr['id'];
	$mysqli->query("DELETE FROM `".$info['table']."` WHERE `id` = '".$id."' LIMIT 1");
	if ($info['comm']) $mysqli->query("DELETE FROM `".$info['comm']."` WHERE `".$info['key']."` = '".$id."'");
	$mysqli->query("DELETE FROM `reactions` WHERE `mod` = '".$mod."' AND `item_id` = '".$id."'");
	$mysqli->query("DELETE FROM `notifications` WHERE `mod` = '".$mod."' AND `refid` = '".$id."' AND `type` != 'post'");

	if ($mod == 'wall') $mysqli->query("UPDATE `users` SET `count_wall` = '".db_count("`wall` WHERE `wall_id` = '".(int)$arr['wall_id']."'")."' WHERE `id` = '".(int)$arr['wall_id']."' LIMIT 1");
	else if ($mod == 'group_wall') $mysqli->query("UPDATE `groups` SET `count_wall` = '".db_count("`groups_wall` WHERE `wall_id` = '".(int)$arr['wall_id']."'")."' WHERE `id` = '".(int)$arr['wall_id']."' LIMIT 1");
	else if ($mod == 'photo')
	{
		image_delete('photos/'.$arr['user_id'], $arr['name']);
		$last = db_row("SELECT `name` FROM `photos_file` WHERE `aid` = '".(int)$arr['aid']."' ORDER BY `time` DESC, `id` DESC LIMIT 1");
		db_exec("UPDATE `photos_albums` SET `count_photos` = ?, `cover` = IF(`cover` = ?, ?, `cover`) WHERE `id` = ?", array(db_count("`photos_file` WHERE `aid` = '".(int)$arr['aid']."'"), $arr['name'], $last['name'] ?? '', $arr['aid']));
		$mysqli->query("UPDATE `users` SET `count_photos` = '".db_count("`photos_file` WHERE `user_id` = '".(int)$arr['user_id']."'")."' WHERE `id` = '".(int)$arr['user_id']."' LIMIT 1");
	}
	else if ($mod == 'avatar')
	{
		image_delete('avatars/'.$arr['user_id'], $arr['name']);
		$last = db_row("SELECT `name` FROM `avatars` WHERE `user_id` = '".(int)$arr['user_id']."' ORDER BY `time` DESC, `id` DESC LIMIT 1");
		db_exec("UPDATE `users` SET `count_avatars` = ?, `avatar` = IF(`avatar` = ?, ?, `avatar`) WHERE `id` = ?", array(db_count("`avatars` WHERE `user_id` = '".(int)$arr['user_id']."'"), $arr['name'], $last['name'] ?? '', $arr['user_id']));
		$post = db_row("SELECT * FROM `wall` WHERE `user_id` = '".(int)$arr['user_id']."' AND `type` = 'update_avatar' AND `photos` = '".esc($arr['name'])."' LIMIT 1");
		if ($post) item_delete('wall', $post);
	}
	else if ($mod == 'group_avatar')
	{
		image_delete('groups/avatars/'.$arr['group_id'], $arr['name']);
		$last = db_row("SELECT `name` FROM `groups_avatars` WHERE `group_id` = '".(int)$arr['group_id']."' ORDER BY `time` DESC, `id` DESC LIMIT 1");
		db_exec("UPDATE `groups` SET `avatar` = IF(`avatar` = ?, ?, `avatar`) WHERE `id` = ?", array($arr['name'], $last['name'] ?? '', $arr['group_id']));
		$post = db_row("SELECT * FROM `groups_wall` WHERE `wall_id` = '".(int)$arr['group_id']."' AND `type` = 'update_avatar' AND `photos` = '".esc($arr['name'])."' LIMIT 1");
		if ($post) item_delete('group_wall', $post);
	}
	else if ($mod == 'video') $mysqli->query("UPDATE `users` SET `count_video` = '".db_count("`video` WHERE `user_id` = '".(int)$arr['user_id']."'")."' WHERE `id` = '".(int)$arr['user_id']."' LIMIT 1");
}

function repost_button($mod, $arr) {
	global $user_id;
	$path = URL.'/'.item_mods()[$mod]['path'];
	$own = empty($user_id) || $user_id == $arr['user_id'];
	$on = !$own && in_array($user_id, id_list($arr['urepost']));
	return '<a class="crl'.($on ? ' reaction_on' : '').'" title="'.lang('Поделиться','Поділитися').'" href="'.$path.($own ? '/show_repost.php?id=' : '/repost.php?id=').$arr['id'].'" onclick="Page.Go(this.href); return false">'.icon('share-fat').($arr['crepost'] > 0 ? '<b>'.$arr['crepost'].'</b>' : '').'</a>';
}

// Панель під записом: коментарі, репост, реакції. Для нової аватарки - реакції самої аватарки
function post_panel($mod, $arr, $show_comm = true) {
	$link = post_link($mod, $arr);
	$like = reaction_button($mod, $arr);
	$comm = $arr['comm'];
	if ($arr['type'] == 'update_avatar')
	{
		$ava_mod = $mod == 'wall' ? 'avatar' : 'group_avatar';
		$ava = db_row("SELECT * FROM `".($mod == 'wall' ? 'avatars' : 'groups_avatars')."` WHERE `name` = '".esc($arr['photos'])."' AND `".($mod == 'wall' ? 'user_id' : 'group_id')."` = '".(int)$arr['wall_id']."' LIMIT 1");
		if ($ava) {$link = URL.'/'.item_mods()[$ava_mod]['view'].$ava['id']; $like = reaction_button($ava_mod, $ava); $comm = $ava['comm'];}
		if ($mod == 'group_wall') $show_comm = false;
	}
	return '<div class="post_panel">'.($show_comm ? '<a class="crl" title="'.lang('Комментарии','Коментарі').'" href="'.$link.'" onclick="Page.Go(this.href); return false">'.icon('chat-circle').($comm > 0 ? '<b>'.$comm.'</b>' : '').'</a>' : '').repost_button($mod, $arr).$like.'</div>';
}

/*
 * $mode: 0 - запис у стрічці, 1 - вкладений у репост, 2 - на власній сторінці (повний текст, без кнопки коментарів).
 * $search - підсвітити знайдений текст, $from_group - показати назву спільноти.
 */
function post_view($mod, $arr, $mode = 0, $search = '', $from_group = false, $n = 0) {
	if (!$arr) return '<div class="quote">'.lang('Запись не найдена','Запис не знайдений').'</div>';
	if ($mode == 1 && !item_can_view($mod, $arr)) return '<div class="quote">'.icon('lock-simple').' '.lang('Запись недоступна','Запис недоступний').'</div>';

	$link = post_link($mod, $arr);
	$as_group = $mod == 'group_wall' && $arr['from_group'] > 0;
	$repost = $arr['type'] == 'repost' || $arr['type'] == 'group_repost';

	$html = $mode == 1 ? '<div class="repost">' : '<div class="block post" id="post_'.$mod.'_'.$arr['id'].'">'.drop_menu(post_menu($mod, $arr));
	$html .= ($as_group ? group_name($arr['wall_id'], 1) : user_name($arr['user_id'])).'<br/><a class="post_time" href="'.$link.'" onclick="Page.Go(this.href); return false">'.($repost ? icon('share-fat').' ' : '').vtime($arr['time']).'</a>';
	if ($arr['edited']) $html .= ' <span class="time">('.lang('изменено','змінено').')</span>';
	if ($arr['pinned'] && $mode == 0) $html .= ' <span class="label">'.icon('push-pin').' '.lang('Закреплено','Закріплено').'</span>';
	if ($mod == 'wall' && $arr['wall_id'] != $arr['user_id']) $html .= ' <span class="time">'.icon('caret-right').' <a href="'.URL.'/?id='.$arr['wall_id'].'" onclick="Page.Go(this.href); return false">'.user_name3($arr['wall_id']).'</a></span>';
	if ($mod == 'group_wall' && $from_group && !$as_group) $html .= ' <span class="time">'.icon('users-three').' '.group_name2($arr['wall_id']).'</span>';
	$html .= '<div class="clear"></div>';

	if (!empty($arr['text']))
	{
		$text = links(smiles($mode == 2 || ($_GET['text'] ?? '') == 'full' ? $arr['text'] : cut($arr['text'], $link)));
		// Підсвічуємо лише текст між тегами, щоб не зіпсувати посилання
		if ($search !== '') $text = preg_replace_callback('/(^|>)([^<]+)/u', function ($m) use ($search) { return $m[1].preg_replace('/'.preg_quote($search, '/').'/iu', '<mark>$0</mark>', $m[2]); }, $text);
		$html .= '<div class="post_text">'.$text.'</div>';
	}

	if ($arr['type'] == 'repost') $html .= post_view($mod, item_get($mod, $arr['repost_id']), 1);
	else if ($arr['type'] == 'group_repost') $html .= post_view('group_wall', item_get('group_wall', $arr['repost_id']), 1, '', true);
	else if ($arr['type'] == 'update_avatar')
	{
		$dir = $mod == 'wall' ? 'avatars/'.$arr['user_id'] : 'groups/avatars/'.$arr['wall_id'];
		$html .= '<div class="time">'.($mod == 'group_wall' ? lang('сообщество обновило','спільнота оновила') : (user_get($arr['user_id'])['sex'] == 2 ? lang('обновила','оновила') : lang('обновил','оновив'))).' аватарку</div>';
		if (is_file(HOME.'/files/'.$dir.'/preview/'.basename($arr['photos']))) $html .= '<div class="post_photos"><a href="'.URL.'/'.($mod == 'wall' ? '' : 'groups/').'avatars/preview.php?fname='.$arr['photos'].'" onclick="Page.Go(this.href); return false"><img class="preview" loading="lazy" src="'.URL.'/files/'.$dir.'/preview/'.$arr['photos'].'" alt=""/></a></div>';
		else $html .= '<span class="preview_mini no_image">'.icon('image-broken').'</span>';
	}
	else $html .= post_attach($mod, $arr, $n);

	if ($as_group && !empty($arr['from_user']) && $arr['from_anonim'] == 0) $html .= '<div class="time">'.icon('user').' <a href="'.URL.'/?id='.$arr['from_user'].'" onclick="Page.Go(this.href); return false">'.user_name3($arr['from_user']).'</a></div>';

	if ($mode != 1) $html .= post_panel($mod, $arr, $mode == 0);
	return $html.'</div>';
}

// --- Форма запису. Вкладення чекають у wall_cache, доки запис не надіслано ---

function wall_cache_get() {
	global $mysqli, $user_id;
	$sql = "SELECT * FROM `wall_cache` WHERE `user_id` = '".(int)$user_id."' LIMIT 1";
	$arr = db_row($sql);
	if (!$arr) {$mysqli->query("INSERT INTO `wall_cache` SET `user_id` = '".(int)$user_id."', `photos` = '', `video` = '', `audio` = ''"); $arr = db_row($sql);}
	return $arr;
}

// Попередній перегляд вкладень із кнопкою видалення
function attach_preview($photos, $photos_dir, $video, $video_dir, $audio, $del_link) {
	$html = '<div id="cache_photos">';
	foreach (id_list($photos) as $name) $html .= attach_photo($name, $photos_dir, $del_link);
	$html .= '</div><div id="cache_video">';
	foreach (id_list($video) as $name) $html .= '<a class="del_cache" href="'.$del_link.'del_video='.$name.'" onclick="FormContent.DelCache(this); return false"><img class="preview_icons" src="'.URL.'/files/'.$video_dir.'/'.$name.'.jpg" alt=""/>'.icon('x-circle').'</a>';
	$html .= '</div><div id="cache_audio">';
	foreach (id_list($audio) as $track) $html .= '<div class="del_cache_track"><a class="right" href="'.$del_link.'del_audio='.$track.'" title="'.lang('Убрать','Прибрати').'" onclick="FormContent.DelCache(this, \'.del_cache_track\'); return false">'.icon('x').'</a>'.track($track).'</div>';
	return $html.'</div>';
}

function attach_photo($name, $dir, $del_link) {
	return '<a class="del_cache" href="'.$del_link.'del_photo='.$name.'" title="'.lang('Убрать','Прибрати').'" onclick="FormContent.DelCache(this); return false"><img class="preview_icons" src="'.URL.'/files/'.$dir.'/icons/'.$name.'" alt=""/>'.icon('x-circle').'</a>';
}

function wall_form($action, $upload, $extra = '') {
	global $user_id;
	$c = wall_cache_get();
	return '<div class="form block2">
	<form class="js_form" data-load="#content_wall" data-clear="#cache_photos,#cache_video,#cache_audio" action="'.$action.'" method="post">
	<textarea id="textarea" class="input" name="wall_post" rows="3" maxlength="10000" placeholder="'.lang('Что у Вас нового?','Що у Вас нового?').'"></textarea>
	'.attach_preview($c['photos'], 'wall/'.$user_id.'/photos', $c['video'], 'video/'.$user_id, $c['audio'], URL.'/wall/upload.php?').'
	<input type="hidden" name="form_wall" value="1"/>'.$extra.'
	<div class="form_panel"><input class="button2" type="submit" value="'.lang('Опубликовать','Опублікувати').'"/>
	<label class="button3 js_upload" title="'.lang('Фото','Фото').'" data-action="'.$upload.'" data-append="#cache_photos">'.icon('image').'<input type="file" accept="image/*" multiple hidden/></label>
	<a class="button3" href="'.URL.'/ajax/smiles.php" title="'.lang('Смайлы','Смайли').'" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a>
	<a class="button3" href="'.$upload.'" title="'.lang('Прикрепить','Прикріпити').'" onclick="Page.Go(this.href); return false">'.icon('paperclip').'</a></div>
	</form>
	</div><div id="form_content"></div>';
}


// Додає вкладення до майбутнього запису. $type: photos, video, audio
function wall_cache_add($type, $value) {
	global $user_id;
	$c = wall_cache_get();
	$list = id_list($c[$type]);
	if (count($list) >= ($type == 'video' ? 6 : 10) || in_array($value, $list)) return false;
	$list[] = $value;
	db_exec("UPDATE `wall_cache` SET `".$type."` = ?, `count_".$type."` = ? WHERE `user_id` = ?", array('|'.implode('||', $list).'|', count($list), $user_id));
	return true;
}

function wall_cache_del($type, $value) {
	global $user_id;
	$c = wall_cache_get();
	if (!in_array($value, id_list($c[$type]))) return;
	$list = str_replace('|'.$value.'|', '', $c[$type]);
	db_exec("UPDATE `wall_cache` SET `".$type."` = ?, `count_".$type."` = ? WHERE `user_id` = ?", array($list, count(id_list($list)), $user_id));
	// Фото з альбому вкладень використовується й в інших записах
	if ($type == 'photos' && !db_count("`wall_photos` WHERE `user_id` = '".(int)$user_id."' AND `name` = '".esc($value)."'")) image_delete('wall/'.(int)$user_id.'/photos', $value);
}

// Куди повернутися після вибору вкладення
function attach_return($target, $from) {
	$from = (int)$from;
	if ($target == 'wall') return URL.'/?id='.$from;
	if ($target == 'group_forum') return URL.'/groups/forum/new.php?id='.$from;
	$arr_group = group_get($from);
	return URL.($arr_group['id'] && !group_can_write($arr_group) ? '/groups/wall/add.php?id=' : '/groups/?id=').$from;
}

// Завантаження фото до запису та видалення вкладень (wall/upload.php і groups/*/upload.php)
function wall_upload_handle($target, $from) {
	global $ajax, $user_id, $err;
	foreach (array('photo' => 'photos', 'video' => 'video', 'audio' => 'audio') as $get => $type)
	{
		if (empty($_GET['del_'.$get])) continue;
		wall_cache_del($type, $_GET['del_'.$get]);
		if ($ajax == 'del') exit;
	}
	if (!isset($_FILES['file'])) return;
	foreach (array_slice(upload_files('file'), 0, 10) as $file)
	{
		if (count(id_list(wall_cache_get()['photos'])) >= 10) {$err = lang('К записи можно прикрепить не более 10 фотографий.','До запису можна прикріпити не більше 10 фотографій.'); break;}
		$name = image_save($file, 'wall/'.(int)$user_id.'/photos', $err);
		if (!$name) break;
		wall_cache_add('photos', $name);
		if ($ajax == 'yes') echo attach_photo($name, 'wall/'.$user_id.'/photos', URL.'/wall/upload.php?');
	}
	if ($ajax == 'yes') {if ($err) {http_response_code(422); echo '<div class="simple_box"><div class="block">'.$err.'</div></div>';} exit;}
	if (!$err) go(attach_return($target, $from));
}

function wall_upload_page($target, $from, $action) {
	global $user_id, $err;
	$c = wall_cache_get();
	$link = '&target='.$target.'&from='.(int)$from;
	echo '<div class="title"><a class="title_a_img" href="'.attach_return($target, $from).'" title="Назад" onclick="Page.Go(this.href); return false">'.icon('arrow-left').'</a>'.lang('Вложения','Вкладення').'</div>'.err($err);
	if ($c['photos'] || $c['video'] || $c['audio']) echo '<div class="block">'.attach_preview($c['photos'], 'wall/'.$user_id.'/photos', $c['video'], 'video/'.$user_id, $c['audio'], URL.'/wall/upload.php?').'</div>';
	echo '<div class="block"><form class="js_form" data-go="'.attach_return($target, $from).'" action="'.$action.'" method="post" enctype="multipart/form-data">
	<input class="input2" name="file[]" type="file" accept="image/*" multiple required/>
	<input class="button2" type="submit" value="'.lang('Загрузить фото','Завантажити фото').'"/> <span class="time">'.lang('до','до').' '.upload_max_text().'</span>
	</form></div>
	<div class="title">'.lang('Прикрепить из своих материалов','Прикріпити зі своїх матеріалів').'</div>
	<div class="content_block">
	<a href="'.URL.'/photos/?id='.$user_id.$link.'" onclick="Page.Go(this.href); return false"><li>'.icon('image').lang('Фотографию','Фотографію').'</li></a>
	'.($target != 'group_forum' ? '<a href="'.URL.'/video/?id='.$user_id.$link.'" onclick="Page.Go(this.href); return false"><li>'.icon('video').lang('Видеозапись','Відеозапис').'</li></a>' : '').'
	<a href="'.URL.'/audio/?id='.$user_id.$link.'" onclick="Page.Go(this.href); return false"><li>'.icon('music-notes').lang('Аудиозапись','Аудіозапис').'</li></a>
	</div>';
}

// Фото запису від імені спільноти зберігаються у папці спільноти
function attach_to_group($photos, $video, $owner_id, $group_id) {
	global $user_id;
	$to = HOME.'/files/groups/wall/'.(int)$group_id;
	make_dirs($to, array('photos', 'photos/icons', 'photos/mini', 'photos/preview', 'video'));
	foreach (id_list($photos) as $name)
	{
		foreach (array('', 'icons/', 'mini/', 'preview/') as $sub) if (is_file(HOME.'/files/wall/'.(int)$owner_id.'/photos/'.$sub.basename($name))) @copy(HOME.'/files/wall/'.(int)$owner_id.'/photos/'.$sub.basename($name), $to.'/photos/'.$sub.basename($name));
		if (!db_count("`groups_wall_photos` WHERE `wall_id` = '".(int)$group_id."' AND `name` = '".esc($name)."'")) db_exec("INSERT INTO `groups_wall_photos` SET `user_id` = ?, `wall_id` = ?, `name` = ?, `time` = ?", array($user_id, $group_id, $name, time()));
	}
	foreach (id_list($video) as $name)
	{
		if (is_file(HOME.'/files/video/'.(int)$owner_id.'/'.basename($name).'.jpg')) @copy(HOME.'/files/video/'.(int)$owner_id.'/'.basename($name).'.jpg', $to.'/video/'.basename($name).'.jpg');
		if (!db_count("`groups_wall_video` WHERE `wall_id` = '".(int)$group_id."' AND `name` = '".esc($name)."'")) db_exec("INSERT INTO `groups_wall_video` SET `user_id` = ?, `wall_id` = ?, `name` = ?, `time` = ?", array($user_id, $group_id, $name, time()));
	}
	db_exec("UPDATE `groups` SET `count_wall_photos` = ?, `count_wall_video` = ? WHERE `id` = ?", array(db_count("`groups_wall_photos` WHERE `wall_id` = '".(int)$group_id."'"), db_count("`groups_wall_video` WHERE `wall_id` = '".(int)$group_id."'"), $group_id));
}

// Забирає вкладення форми: очищає wall_cache і записує фото в альбом вкладень автора
function wall_cache_take($wall_id) {
	global $user_id;
	$c = wall_cache_get();
	foreach (id_list($c['photos']) as $name) if (!db_count("`wall_photos` WHERE `user_id` = '".(int)$user_id."' AND `name` = '".esc($name)."'")) db_exec("INSERT INTO `wall_photos` SET `user_id` = ?, `wall_id` = ?, `name` = ?, `time` = ?", array($user_id, $wall_id, $name, time()));
	db_exec("UPDATE `users` SET `count_wall_photos` = ? WHERE `id` = ?", array(db_count("`wall_photos` WHERE `user_id` = '".(int)$user_id."'"), $user_id));
	db_exec("UPDATE `wall_cache` SET `photos` = '', `count_photos` = 0, `video` = '', `count_video` = 0, `audio` = '', `count_audio` = 0 WHERE `user_id` = ?", array($user_id));
	return $c;
}

/*
 * Публікує запис з форми wall_form. $mod: wall, group_wall або moder (пропозиція до спільноти).
 * Повертає текст помилки або false. Права перевіряє сторінка, яка викликає функцію.
 */
function wall_publish($mod, $wall_id, $from_group = 0) {
	global $mysqli, $user_id;
	$table = array('wall' => 'wall', 'group_wall' => 'groups_wall', 'moder' => 'groups_wall_moder')[$mod];
	$text = text_limit(check($_POST['wall_post'] ?? ''), 10000);
	$c = wall_cache_get();
	if ($text === '' && !$c['photos'] && !$c['video'] && !$c['audio']) return lang('Напишите текст или прикрепите файл.','Напишіть текст або прикріпіть файл.');
	if (is_flood($table)) return lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.');
	$c = wall_cache_take($mod == 'wall' ? $wall_id : 0);

	$attach = "`text` = '".$text."', `photos` = '".esc($c['photos'])."', `video` = '".esc($c['video'])."', `audio` = '".esc($c['audio'])."', `time` = '".time()."'";
	if ($mod == 'moder')
	{
		$mysqli->query("INSERT INTO `groups_wall_moder` SET `user_id` = '".$user_id."', `group_id` = '".(int)$wall_id."', ".$attach);
		$mysqli->query("UPDATE `groups` SET `count_moder_wall` = '".db_count("`groups_wall_moder` WHERE `group_id` = '".(int)$wall_id."'")."' WHERE `id` = '".(int)$wall_id."'");
		return false;
	}
	$mysqli->query("INSERT INTO `".$table."` SET `user_id` = '".$user_id."', `wall_id` = '".(int)$wall_id."', `type` = 'post', `repost_id` = 0, `ulike` = '', `urepost` = '', ".($mod == 'group_wall' ? "`from_group` = '".(int)$from_group."', " : '').$attach);
	if ($mod == 'wall')
	{
		$mysqli->query("UPDATE `users` SET `count_wall` = `count_wall` + 1 WHERE `id` = '".(int)$wall_id."'");
		notify($wall_id, 'wall', 'post', $wall_id);
	}
	else
	{
		$mysqli->query("UPDATE `groups` SET `count_wall` = `count_wall` + 1 WHERE `id` = '".(int)$wall_id."'");
		if ($from_group) attach_to_group($c['photos'], $c['video'], $user_id, $wall_id);
	}
	return false;
}

// Записи стіни з поділом на сторінки. Закріплений - першим
function wall_list($mod, $id) {
	global $mysqli, $err;
	$table = item_mods()[$mod]['table'];
	$where = "`".$table."` WHERE `wall_id` = '".(int)$id."'";
	$all = db_count($where);
	echo '<div id="content_wall">'.err($err);
	if ($all == 0) echo empty_block(lang('Записей пока нет','Записів поки немає'), 'newspaper');
	list($p, $cp, $start) = page_range($all, 10);
	$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `pinned` DESC, `time` DESC, `id` DESC LIMIT ".$start.", 10");
	while ($arr = $res->fetch_assoc()) echo post_view($mod, $arr);
	navi($p, $cp, URL.'/'.($mod == 'wall' ? 'wall/' : 'groups/wall/').'?id='.(int)$id.'&');
	echo '</div>';
}

// Редагування: видалення вкладень і збереження тексту
function post_edit_handle($mod, $arr) {
	global $ajax, $err;
	$table = item_mods()[$mod]['table'];
	foreach (array('photo' => 'photos', 'video' => 'video', 'audio' => 'audio') as $get => $type)
	{
		if (empty($_GET['del_'.$get]) || !in_array($_GET['del_'.$get], id_list($arr[$type]))) continue;
		db_exec("UPDATE `".$table."` SET `".$type."` = ?, `edited` = ? WHERE `id` = ?", array(str_replace('|'.$_GET['del_'.$get].'|', '', $arr[$type]), time(), $arr['id']));
		if ($ajax == 'del') exit;
		go(URL.'/'.item_mods()[$mod]['path'].'/edit_post.php?id='.$arr['id']);
	}
	if (!isset($_POST['text'])) return;
	$text = text_limit(check($_POST['text']), 10000);
	if ($text === '' && !$arr['photos'] && !$arr['video'] && !$arr['audio'] && !$arr['repost_id']) {$err = lang('Запись не может быть пустой.','Запис не може бути порожнім.'); return;}
	$GLOBALS['mysqli']->query("UPDATE `".$table."` SET `text` = '".$text."', `edited` = '".time()."' WHERE `id` = '".(int)$arr['id']."' LIMIT 1");
	go(post_link($mod, $arr));
}

function post_edit_page($mod, $arr) {
	global $err;
	$link = URL.'/'.item_mods()[$mod]['path'].'/edit_post.php?id='.$arr['id'];
	$group = $mod == 'group_wall' && $arr['from_group'] > 0;
	echo err($err).'<div class="block2"><form class="js_form" data-go="'.post_link($mod, $arr).'" method="post" action="'.$link.'">
	<textarea id="textarea" class="input" name="text" rows="6" maxlength="10000">'.no_tags($arr['text']).'</textarea>
	'.attach_preview($arr['photos'], post_photos_dir($mod, $arr).'/photos', $arr['video'], $group ? 'groups/wall/'.$arr['wall_id'].'/video' : 'video/'.$arr['user_id'], $arr['audio'], $link.'&').'
	<div class="form_panel"><input class="button2" type="submit" value="'.lang('Сохранить','Зберегти').'"/>
	<a class="button2" id="bg_gray" href="'.post_link($mod, $arr).'" onclick="Page.Go(this.href); return false">'.lang('Отменить','Скасувати').'</a>
	<a class="button3" href="'.URL.'/ajax/smiles.php" title="'.lang('Смайлы','Смайли').'" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a></div>
	</form></div><div id="form_content"></div>';
}

/*
 * Репост на власну стіну. $arr - першоджерело, $arr_repost - запис, через який поділилися (або null).
 */
function repost_make($mod, $arr, $arr_repost) {
	global $mysqli, $user_id;
	if (is_flood('wall')) return lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.');
	$text = text_limit(check($_POST['text'] ?? ''), 10000);
	$mysqli->query("INSERT INTO `wall` SET `user_id` = '".$user_id."', `wall_id` = '".$user_id."', `repost_id` = '".(int)$arr['id']."', `text` = '".$text."', `type` = '".($mod == 'wall' ? 'repost' : 'group_repost')."', `photos` = '', `video` = '', `audio` = '', `ulike` = '', `urepost` = '', `time` = '".time()."'");
	$mysqli->query("UPDATE `users` SET `count_wall` = `count_wall` + 1 WHERE `id` = '".$user_id."'");

	$list = array(array($mod, $arr));
	if ($arr_repost) $list[] = array('wall', $arr_repost);
	foreach ($list as $item)
	{
		list($m, $a) = $item;
		$own = $a['user_id'] == $user_id && ($m == 'wall' || $a['from_group'] == 0);
		if (in_array($user_id, id_list($a['urepost'])) || $own) continue;
		db_exec("UPDATE `".item_mods()[$m]['table']."` SET `urepost` = CONCAT(?, IFNULL(`urepost`, '')), `crepost` = `crepost` + 1 WHERE `id` = ?", array('|'.$user_id.'|', $a['id']));
		reaction_set($m, $a, 'like', true);
		// Сповіщення отримує той, у кого побачили запис
		if ($m == 'wall' && $arr_repost && $a['id'] != $arr_repost['id']) continue;
		if ($m == 'wall' || $a['from_group'] == 0) notify($a['user_id'], $m, 'repost', $a['id']);
	}
	return false;
}

function repost_form($mod, $arr, $link) {
	global $user_id, $err;
	echo err($err).'<form class="js_form" data-go="'.URL.'/?id='.$user_id.'" method="post" action="'.$link.'">
	<div class="block2"><textarea id="textarea" class="input" name="text" rows="3" maxlength="10000" placeholder="'.lang('Ваш комментарий','Ваш коментар').'"></textarea>
	<input type="hidden" name="form_repost" value="1"/>'.post_view($mod, $arr, 1, '', $mod == 'group_wall').'
	<div class="form_panel"><input class="button2" type="submit" value="'.lang('Поделиться','Поділитися').'"/>
	<a class="button3" href="'.URL.'/ajax/smiles.php" title="'.lang('Смайлы','Смайли').'" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a></div></div>
	</form><div id="form_content"></div>';
}
