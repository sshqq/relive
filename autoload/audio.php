<?php

function track($id) {
	global $track_num;
	$arr = db_row("SELECT * FROM `audio` WHERE `id` = '".(int)$id."' LIMIT 1");
	if (!$arr) return '<div class="track time">'.icon('music-notes').' '.lang('Аудиозапись удалена','Аудіозапис видалено').'</div>';
	$track_num++;
	return '<div class="track" data-id="'.$arr['id'].'" data-mp3="'.URL.'/files/audio/'.$arr['dir'].'/'.$arr['file'].'"><a class="track_play" href="'.URL.'/files/audio/'.$arr['dir'].'/'.$arr['file'].'" title="'.lang('Слушать','Слухати').'" onclick="Audio.Toggle(this); return false">'.icon('play').'</a><span class="track_name"><b class="author">'.$arr['artist'].'</b> - <span class="name">'.$arr['name'].'</span></span>'.(!empty($arr['duration']) ? '<span class="time">'.$arr['duration'].'</span>' : '').'</div>';
}

// Список відтворення користувача: array(tracks, count)
function playlist_get($id) {
	return db_row("SELECT * FROM `audioplaylist` WHERE `user_id` = '".(int)$id."' LIMIT 1") ?: array('id' => 0, 'user_id' => (int)$id, 'tracks' => '', 'count' => 0);
}

function playlist_save($id, $tracks) {
	$count = count(id_list($tracks));
	if (db_count("`audioplaylist` WHERE `user_id` = '".(int)$id."'")) db_exec("UPDATE `audioplaylist` SET `tracks` = ?, `count` = ? WHERE `user_id` = ?", array($tracks, $count, $id));
	else db_exec("INSERT INTO `audioplaylist` SET `user_id` = ?, `tracks` = ?, `count` = ?", array($id, $tracks, $count));
	db_exec("UPDATE `users` SET `count_audio` = ? WHERE `id` = ?", array($count, $id));
}

// Додає трек на початок списку; false, якщо він там уже є
function playlist_add($id, $track) {
	$list = playlist_get($id)['tracks'];
	if (in_array($track, id_list($list))) return false;
	playlist_save($id, '|'.(int)$track.'|'.$list);
	return true;
}

// Текст ID3-тега у UTF-8. Старі файли часто мають cp1251 під виглядом Latin-1
function id3_text($raw) {
	$enc = ord($raw[0] ?? "\0");
	$raw = substr($raw, 1);
	if ($enc == 1) $text = mb_convert_encoding($raw, 'UTF-8', 'UTF-16');
	else if ($enc == 2) $text = mb_convert_encoding($raw, 'UTF-8', 'UTF-16BE');
	else if ($enc == 3 || mb_check_encoding($raw, 'UTF-8')) $text = $raw;
	else $text = mb_convert_encoding($raw, 'UTF-8', 'Windows-1251');
	return trim(str_replace(array("\0", "\u{FEFF}"), '', mb_scrub($text, 'UTF-8')));
}

// Назва, виконавець і тривалість MP3; false, якщо це не MP3
function mp3_info($path) {
	$size = filesize($path);
	$f = fopen($path, 'rb');
	$info = array('title' => '', 'artist' => '', 'duration' => '');
	$head = (string)fread($f, 10);
	$start = 0;
	if (substr($head, 0, 3) == 'ID3' && strlen($head) == 10)
	{
		$synch = function ($s) { return (ord($s[0]) & 127) << 21 | (ord($s[1]) & 127) << 14 | (ord($s[2]) & 127) << 7 | (ord($s[3]) & 127); };
		$ver = ord($head[3]);
		$len = $synch(substr($head, 6, 4));
		$start = $len + 10;
		$tag = $len > 0 ? (string)fread($f, min($len, 262144)) : '';
		$names = $ver == 2 ? array('TT2' => 'title', 'TP1' => 'artist') : array('TIT2' => 'title', 'TPE1' => 'artist');
		$n = $ver == 2 ? 3 : 4;
		$h = $ver == 2 ? 6 : 10;
		for ($i = 0; $i + $h < strlen($tag) && preg_match('/^[A-Z0-9]{'.$n.'}$/', substr($tag, $i, $n));)
		{
			$id = substr($tag, $i, $n);
			if ($ver == 2) $l = ord($tag[$i + 3]) << 16 | ord($tag[$i + 4]) << 8 | ord($tag[$i + 5]);
			else $l = $ver == 4 ? $synch(substr($tag, $i + 4, 4)) : unpack('N', substr($tag, $i + 4, 4))[1];
			if ($l < 1) break;
			if (isset($names[$id])) $info[$names[$id]] = id3_text(substr($tag, $i + $h, $l));
			$i += $h + $l;
		}
	}
	// Перший звуковий кадр
	fseek($f, $start);
	$data = (string)fread($f, 65536);
	fclose($f);
	$rates = array(3 => array(44100, 48000, 32000), 2 => array(22050, 24000, 16000), 0 => array(11025, 12000, 8000));
	$bits1 = array(0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320);
	$bits2 = array(0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160);
	for ($i = 0; $i + 4 < strlen($data); $i++)
	{
		if ($data[$i] != "\xFF" || (ord($data[$i + 1]) & 0xE6) != 0xE2) continue;
		$ver = (ord($data[$i + 1]) >> 3) & 3; $b = ord($data[$i + 2]) >> 4; $r = (ord($data[$i + 2]) >> 2) & 3;
		if ($ver == 1 || $b == 0 || $b == 15 || $r == 3) continue;
		$rate = $rates[$ver][$r];
		$kbit = ($ver == 3 ? $bits1 : $bits2)[$b];
		$samples = $ver == 3 ? 1152 : 576;
		$frame = (int)($samples / 8 * $kbit * 1000 / $rate) + ((ord($data[$i + 2]) >> 1) & 1);
		// Другий кадр поспіль підтверджує, що це справді MP3
		if (isset($data[$i + $frame + 1]) && ($data[$i + $frame] != "\xFF" || (ord($data[$i + $frame + 1]) & 0xE6) != 0xE2)) continue;
		$sec = ($size - $start - $i) * 8 / ($kbit * 1000);
		$mono = (ord($data[$i + 3]) >> 6) == 3;
		$x = $i + 4 + ($ver == 3 ? ($mono ? 17 : 32) : ($mono ? 9 : 17));
		if (in_array(substr($data, $x, 4), array('Xing', 'Info')) && (ord($data[$x + 7]) & 1)) $sec = unpack('N', substr($data, $x + 8, 4))[1] * $samples / $rate;
		$info['duration'] = floor($sec / 60).':'.sprintf('%02d', round($sec) % 60);
		return $info;
	}
	return false;
}

// Зберігає MP3 користувача. Повертає текст помилки або false
function audio_upload($file) {
	global $user_id;
	$error = upload_error($file);
	if ($error) return $error;
	$info = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) == 'mp3' && in_array(file_mime($file['tmp_name']), array('audio/mpeg', 'application/octet-stream')) ? mp3_info($file['tmp_name']) : false;
	if (!$info) return lang('Можно загружать только файлы MP3.','Можна завантажувати лише файли MP3.');

	// Без тегів беремо назву файла виду "Виконавець - Назва"
	$name = pathinfo(mb_scrub($file['name'], 'UTF-8'), PATHINFO_FILENAME);
	if ($info['title'] === '') {$parts = explode(' - ', str_replace('_', ' ', $name), 2); if (count($parts) == 2 && $info['artist'] === '') $info['artist'] = $parts[0]; $info['title'] = end($parts);}
	if ($info['artist'] === '') $info['artist'] = lang('Неизвестный','Невідомий');

	$dir = HOME.'/files/audio/'.(int)$user_id;
	$new = new_file_name('mp3');
	if (!make_dirs($dir) || !move_uploaded_file($file['tmp_name'], $dir.'/'.$new)) return lang('Не удалось сохранить файл.','Не вдалося зберегти файл.');
	db_exec("INSERT INTO `audio` SET `artist` = ?, `name` = ?, `file` = ?, `duration` = ?, `dir` = ?, `time` = ?", array(mb_substr(h($info['artist']), 0, 100), mb_substr(h($info['title']), 0, 100), $new, $info['duration'], $user_id, time()));
	playlist_add($user_id, $GLOBALS['mysqli']->insert_id);
	return false;
}
