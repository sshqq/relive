<?php

/*
 * Особисті повідомлення. У кожного співрозмовника свій рядок mail_dialog (for_id - власник рядка).
 * mail_msg: np = 1 - не прочитано, del - id того, хто видалив повідомлення у себе.
 */

function mail_dialog_get($id) {
	global $user_id;
	return db_row("SELECT * FROM `mail_dialog` WHERE `for_id` = '".(int)$user_id."' AND `from_id` = '".(int)$id."' LIMIT 1");
}

function mail_where($id) {
	global $user_id;
	$a = (int)$user_id; $b = (int)$id;
	return "`mail_msg` WHERE ((`for_id` = '".$a."' AND `from_id` = '".$b."') OR (`for_id` = '".$b."' AND `from_id` = '".$a."')) AND `del` != '".$a."'";
}

// Дозволені типи файлів: розширення => можливі MIME
function mail_file_types() {
	$zip = array('application/zip', 'application/octet-stream');
	$ole = array('application/msword', 'application/vnd.ms-excel', 'application/vnd.ms-powerpoint', 'application/CDFV2', 'application/x-ole-storage', 'application/vnd.ms-office', 'application/octet-stream');
	$office = 'application/vnd.openxmlformats-officedocument.';
	return array(
		'pdf' => array('application/pdf'), 'txt' => array('text/plain'), 'zip' => $zip,
		'doc' => $ole, 'xls' => $ole, 'ppt' => $ole,
		'docx' => array_merge($zip, array($office.'wordprocessingml.document')), 'xlsx' => array_merge($zip, array($office.'spreadsheetml.sheet')), 'pptx' => array_merge($zip, array($office.'presentationml.presentation')),
		'odt' => array_merge($zip, array('application/vnd.oasis.opendocument.text')), 'ods' => array_merge($zip, array('application/vnd.oasis.opendocument.spreadsheet')),
		'mp3' => array('audio/mpeg', 'application/octet-stream'),
	);
}

// Зберігає вкладення. Повертає array(фото, файли) або текст помилки
function mail_upload($files) {
	global $user_id;
	$photos = $docs = array();
	$dir = 'mail/u'.(int)$user_id;
	foreach ($files as $file)
	{
		if ($file['error'] == UPLOAD_ERR_NO_FILE) continue;
		if (count($photos) + count($docs) >= 10) break;
		$error = upload_error($file);
		$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
		if (!$error && in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp')))
		{
			$name = image_save($file, $dir.'/photos', $error);
			if ($name) {$photos[] = array('image', $name, $file); continue;}
		}
		else if (!$error)
		{
			$types = mail_file_types();
			if (!isset($types[$ext]) || !in_array(file_mime($file['tmp_name']), $types[$ext])) $error = lang('Этот тип файла нельзя отправить. Разрешены:','Цей тип файлу не можна надіслати. Дозволені:').' JPG, PNG, GIF, WebP, '.strtoupper(implode(', ', array_keys($types))).'.';
			else if (!make_dirs(HOME.'/files/'.$dir, array('files'))) $error = lang('Папка для загрузки недоступна для записи.','Папка для завантаження недоступна для запису.');
			else
			{
				// На диску файл не має справжнього розширення, назву зберігаємо лише у базі
				$name = new_file_name('bin');
				if (move_uploaded_file($file['tmp_name'], HOME.'/files/'.$dir.'/files/'.$name)) {$docs[] = array('file', $name, $file); continue;}
				$error = lang('Не удалось сохранить файл.','Не вдалося зберегти файл.');
			}
		}
		foreach ($photos as $p) image_delete($dir.'/photos', $p[1]);
		foreach ($docs as $d) @unlink(HOME.'/files/'.$dir.'/files/'.$d[1]);
		return $error;
	}
	return array($photos, $docs);
}

// Надсилає повідомлення. Повертає текст помилки або false
function mail_send($arr_for, $text, $files = array()) {
	global $mysqli, $user_id;
	if (!can_write_mail($arr_for)) return lang('Пользователь ограничил доступ к своей почте.','Користувач обмежив доступ до своєї пошти.');
	$text = text_limit(check($text), 10000);
	$files = array_filter($files, function ($f) { return $f['error'] != UPLOAD_ERR_NO_FILE; });
	if ($text === '' && !$files) return lang('Напишите сообщение.','Напишіть повідомлення.');
	if (is_flood('mail_msg', 1, 'from_id') || db_count("`mail_msg` WHERE `from_id` = '".$user_id."' AND `time` > '".(time() - 60)."'") >= 30) return lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.');

	$up = mail_upload($files);
	if (is_string($up)) return $up;

	$id = (int)$arr_for['id'];
	$mysqli->query("INSERT INTO `mail_msg` SET `for_id` = '".$id."', `from_id` = '".$user_id."', `text` = '".$text."', `photos` = '', `np` = 1, `del` = 0, `time` = '".time()."'");
	$msg_id = $mysqli->insert_id;
	foreach (array_merge($up[0], $up[1]) as $f) db_exec("INSERT INTO `mail_files` SET `msg_id` = ?, `from_id` = ?, `for_id` = ?, `name` = ?, `file` = ?, `size` = ?, `time` = ?",
		array($msg_id, $user_id, $id, mb_substr(h(mb_scrub(basename(str_replace('\\', '/', $f[2]['name'])), 'UTF-8')), 0, 250), ($f[0] == 'image' ? 'photos/' : 'files/').$f[1], $f[2]['size'], time()));

	$short = text_limit($text, 100);
	foreach (array(array($user_id, $id, 0), array($id, $user_id, 1)) as $row)
	{
		if (db_count("`mail_dialog` WHERE `for_id` = '".$row[0]."' AND `from_id` = '".$row[1]."'") == 0) $mysqli->query("INSERT INTO `mail_dialog` SET `for_id` = '".$row[0]."', `from_id` = '".$row[1]."', `text` = '', `from` = '".$user_id."', `cache_photos` = '', `dir` = 0, `time` = '".time()."'");
		$mysqli->query("UPDATE `mail_dialog` SET `text` = '".$short."', `from` = '".$user_id."', `np` = 1, `count` = `count` + ".$row[2].", `user_pen` = 0, `del` = 0, `time` = '".time()."' WHERE `for_id` = '".$row[0]."' AND `from_id` = '".$row[1]."' LIMIT 1");
	}
	$mysqli->query("UPDATE `users` SET `notifications` = 1, `notifications_mail` = `notifications_mail` + 1 WHERE `id` = '".$id."'");
	return false;
}

// Позначає вхідні повідомлення діалогу прочитаними
function mail_read($id) {
	global $mysqli, $user, $user_id;
	$id = (int)$id;
	$mysqli->query("UPDATE `mail_msg` SET `np` = 0 WHERE `for_id` = '".$user_id."' AND `from_id` = '".$id."' AND `np` = 1");
	if ($mysqli->affected_rows < 1) return;
	$mysqli->query("UPDATE `mail_dialog` SET `count` = 0 WHERE `for_id` = '".$user_id."' AND `from_id` = '".$id."'");
	// Останнє повідомлення від співрозмовника прочитане - знімаємо позначку в обох
	$mysqli->query("UPDATE `mail_dialog` SET `np` = 0 WHERE `from` = '".$id."' AND ((`for_id` = '".$id."' AND `from_id` = '".$user_id."') OR (`for_id` = '".$user_id."' AND `from_id` = '".$id."'))");
	$user['notifications_mail'] = db_count("`mail_msg` WHERE `for_id` = '".$user_id."' AND `np` = 1 AND `del` != '".$user_id."'");
	$mysqli->query("UPDATE `users` SET `notifications_mail` = '".$user['notifications_mail']."' WHERE `id` = '".$user_id."' LIMIT 1");
}

// Видаляє повідомлення у поточного користувача; якщо співрозмовник теж видалив - остаточно, з файлами
function mail_delete($arr, $dir) {
	global $mysqli, $user_id;
	if (empty($arr['del'])) {$mysqli->query("UPDATE `mail_msg` SET `del` = '".$user_id."', `np` = IF(`for_id` = '".$user_id."', 0, `np`) WHERE `id` = '".(int)$arr['id']."' LIMIT 1"); return;}
	$mysqli->query("DELETE FROM `mail_msg` WHERE `id` = '".(int)$arr['id']."' LIMIT 1");
	if ($dir) foreach (id_list($arr['photos']) as $name) image_delete('mail/'.$dir.'/photos', $name);
	$res = $mysqli->query("SELECT * FROM `mail_files` WHERE `msg_id` = '".(int)$arr['id']."'");
	while ($f = $res->fetch_assoc())
	{
		$path = 'mail/u'.$f['from_id'];
		if (strpos($f['file'], 'photos/') === 0) image_delete($path.'/photos', basename($f['file']));
		else @unlink(HOME.'/files/'.$path.'/files/'.basename($f['file']));
	}
	$mysqli->query("DELETE FROM `mail_files` WHERE `msg_id` = '".(int)$arr['id']."'");
}

function file_size_text($size) {
	return $size >= 1048576 ? round($size / 1048576, 1).' МБ' : max(1, round($size / 1024)).' КБ';
}

// Одне повідомлення діалогу
function mail_row($arr) {
	global $mysqli, $user_id;
	$my = $arr['from_id'] == $user_id;
	$id = (int)$arr['id'];
	$html = '<div class="msg'.($my ? ' msg_my' : '').'" id="msg_'.$id.'" data-id="'.$id.'">';
	if (!$my) {$from = user_get($arr['from_id']); $html .= '<img class="msg_ava" src="'.user_ava_src($from).'" alt=""/>';}
	$html .= '<div class="msg_body">';
	if ($arr['text'] !== '') $html .= '<div class="msg_text">'.links(smiles($arr['text'])).'</div>';

	// Фото старих повідомлень LiveBook
	foreach (id_list($arr['photos']) as $name) $html .= '<a href="'.URL.'/mail/file.php?msg='.$id.'&name='.h($name).'" onclick="Photo.Open(this.href); return false"><img class="msg_photo" loading="lazy" src="'.URL.'/mail/file.php?msg='.$id.'&name='.h($name).'&size=mini" alt=""/></a>';
	$res = $mysqli->query("SELECT * FROM `mail_files` WHERE `msg_id` = '".$id."' ORDER BY `id`");
	while ($f = $res->fetch_assoc())
	{
		$link = URL.'/mail/file.php?id='.$f['id'];
		if (strpos($f['file'], 'photos/') === 0) $html .= '<a href="'.$link.'" onclick="Photo.Open(this.href); return false"><img class="msg_photo" loading="lazy" src="'.$link.'&size=mini" alt=""/></a>';
		else $html .= '<a class="msg_file" href="'.$link.'" download>'.icon('file').'<span>'.$f['name'].'<br/><small>'.file_size_text($f['size']).'</small></span></a>';
	}

	$html .= '<div class="msg_info"><span title="'.date('d.m.Y H:i:s', $arr['time']).'">'.(date('d.m.Y', $arr['time']) == date('d.m.Y') ? '' : date('d.m.Y', $arr['time']).' ').date('H:i', $arr['time']).'</span>';
	if ($my) $html .= '<span class="msg_read" title="'.($arr['np'] ? lang('Доставлено','Доставлено') : lang('Прочитано','Прочитано')).'">'.icon($arr['np'] ? 'check' : 'checks').'</span>';
	else $html .= '<a href="'.URL.'/report.php?mod=mail&id='.$id.'" title="'.lang('Пожаловаться','Поскаржитися').'" onclick="Page.Go(this.href); return false">'.icon('flag').'</a>';
	return $html.'<a href="'.URL.'/mail/?id='.($my ? $arr['for_id'] : $arr['from_id']).'&del='.$id.'" title="'.lang('Удалить у себя','Видалити у себе').'" onclick="Mail.Del('.$id.', this.href); return false">'.icon('trash').'</a></div></div></div>';
}

function mail_visit_text($arr) {
	if (!user_can_view($arr, 'online')) return '';
	return $arr['online'] == 1 ? '<span class="mail_online">'.lang('в сети','у мережі').'</span>' : user_visit($arr['sex'], $arr['visit']);
}
