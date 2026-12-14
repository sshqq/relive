<?php

function lang($ru, $ua) {
	global $user, $user_id, $mysqli;
	if (!empty($user_id))
	{
		if ($user['lang'] == 'ru') return $ru;
		else return $ua;
	}
	else
	{
		if (($_COOKIE['lang'] ?? '') == 'ru') return $ru;
		else return $ua;
	}
}

// Дані користувача з кешем на час запиту
function user_get($id)
{
	static $cache = array();
	$id = (int)$id;
	if (!isset($cache[$id])) $cache[$id] = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1") ?: array('id' => 0, 'avatar' => '', 'name' => lang('Удаленный','Видалений'), 'surname' => lang('пользователь','користувач'), 'day' => 0, 'month' => 0, 'year' => 0, 'region' => 0, 'city' => '', 'hide_year' => 1, 'online' => 0, 'ban' => 0, 'device' => '', 'sex' => 1, 'level' => 0, 'access_page' => 0, 'access_online' => 0, 'access_info' => 0);
	return $cache[$id];
}

function user_ava_src($arr_user)
{
	return URL.(!empty($arr_user['avatar']) ? '/files/avatars/'.$arr_user['id'].'/icons/'.$arr_user['avatar'] : '/design/img/noavatar.png');
}

// Позначка "онлайн" з урахуванням налаштувань приватності
function user_online($arr_user)
{
	if ($arr_user['online'] != 1 || !user_can_view($arr_user, 'online')) return '';
	return '<i class="ph ph-'.($arr_user['device'] == 'Mobile' ? 'device-mobile' : 'desktop').' online_ico" title="Online"></i>';
}

function user_name($id, $surname = 1, $info = 0)
{
	global $mysqli;
	$arr_user = user_get($id);
	$name = '<img class="avatar_icons" src="'.user_ava_src($arr_user).'" alt=""/><b>'.$arr_user['name'].($surname == 1 ? ' '.$arr_user['surname'] : '').'</b> '.user_online($arr_user);
	$user_name = $arr_user['id'] ? '<a class="user_link" href="'.URL.'/?id='.$arr_user['id'].'" onclick="Page.Go(this.href); return false">'.$name.'</a> ' : $name;

	if ($info > 0)
	{
		$about = array();
		if (user_can_view($arr_user, 'info'))
		{
			if (!empty($arr_user['day']) && $arr_user['hide_year'] == 0) $about[] = age($arr_user['day'], $arr_user['month'], $arr_user['year']);
			if (!empty($arr_user['region']) && $array = db_row("SELECT * FROM `region` WHERE `id` = '".(int)$arr_user['region']."' LIMIT 1")) $about[] = $arr_user['city'].($info == 1 ? ' ('.lang($array['ru_name'], $array['ua_name']).' обл.)' : '');
		}
		$user_name = '<div class="user_row">'.$user_name.'<br/><span class="time">'.implode(', ', $about).'</span></div>';
	}
	return $user_name;
}

// Аватарка та ім'я без посилання
function user_name2($id)
{
	$arr_user = user_get($id);
	return '<img class="avatar_icons" src="'.user_ava_src($arr_user).'" alt=""/><b>'.$arr_user['name'].' '.$arr_user['surname'].'</b> '.user_online($arr_user);
}

function user_name3($id)
{
	$arr_user = user_get($id);
	return $arr_user['name'].' '.$arr_user['surname'];
}

function user_ava($id, $width = 32, $style = false)
{
	$arr_user = user_get($id);
	return '<img class="'.($style == false ? 'avatar_icons' : 'preview_icons').'" style="width:'.$width.'px; height:'.$width.'px;" src="'.user_ava_src($arr_user).'" alt=""/>';
}


function age($d,$m,$y) {
$age = date('Y') - $y;
if (date('m') < $m || (date('m') == $m && date('d') < $d)) $age--;
$age = (int)$age;

$q1 = abs($age) % 100;
$q2 = $age % 10;
if ($q1 > 10 && $q1 < 20)
{
	$result = lang('лет','років');
}
elseif ($q2 > 1 && $q2 < 5)
{
	$result = lang('года','роки');
}
elseif ($q2 == 1)
{
	$result = lang('год','рік');
}
else
{
	$result = lang('лет','років');
}

return $age.' '.$result;
}



function user_visit($sex, $var)
{
	if (empty($var)) return '';
	$ago = time() - (int)$var;
	if ($ago < 60) $full_time = lang('только что','щойно');
	else if ($ago < 3600) $full_time = floor($ago / 60).' '.lang('мин. назад','хв. тому');
	else if (date('d.m.Y', $var) == date('d.m.Y')) $full_time = lang('сегодня в','сьогодні о').' '.date('H:i', $var);
	else if (date('d.m.Y', $var) == date('d.m.Y', time() - 86400)) $full_time = lang('вчера в','вчора о').' '.date('H:i', $var);
	else $full_time = date('d.m.Y', $var);
	return '<span class="visit">'.($sex == 2 ? lang('была в сети','була у мережі') : lang('был в сети','був у мережі')).' '.$full_time.'</span>';
}



function hb($month) {
	if ($month == 1) return lang('Января','Січня');
	else if ($month == 2) return lang('Февраля','Лютого');
	else if ($month == 3) return lang('Марта','Березня');
	else if ($month == 4) return lang('Апреля','Квітня');
	else if ($month == 5) return lang('Мая','Травня');
	else if ($month == 6) return lang('Июня','Червня');
	else if ($month == 7) return lang('Июля','Липня');
	else if ($month == 8) return lang('Августа','Серпня');
	else if ($month == 9) return lang('Сентября','Вересня');
	else if ($month == 10) return lang('Октября','Жовтня');
	else if ($month == 11) return lang('Ноября','Листопада');
	else if ($month == 12) return lang('Декабря','Грудня');
}

function sp($sp,$sex) {
if ($sex == 1)
{
	if ($sp == 1) return lang('Неженат','Неодружений');
	else if ($sp == 2) return lang('Встречаюсь','Зустрічаюсь');
	else if ($sp == 3) return lang('Помолвлен','Заручений');
	else if ($sp == 4) return lang('Женат','Одружений');
	else if ($sp == 5) return lang('Все сложно','Все складно');
	else if ($sp == 6) return lang('В активном поиске','В активному пошуку');
	else if ($sp == 7) return lang('Влюблен','Закоханий');
}
else
{
	if ($sp == 1) return lang('Незамужем','Незаміжня');
	else if ($sp == 2) return lang('Встречаюсь','Зустрічаюсь');
	else if ($sp == 3) return lang('Помолвлена','Заручена');
	else if ($sp == 4) return lang('Замужем','Заміжня');
	else if ($sp == 5) return lang('Все сложно','Все складно');
	else if ($sp == 6) return lang('В активном поиске','В активному пошуку');
	else if ($sp == 7) return lang('Влюблена','Закохана');
}
}

function people($count) {
$count = (int)$count;

$q1 = abs($count) % 100;
$q2 = $count % 10;
if ($q1 > 10 && $q1 < 20)
{
	$result = 'людей';
}
elseif ($q2 > 1 && $q2 < 5)
{
	$result = lang('человека','людини');
}
elseif ($q2 == 1)
{
	$result = lang('человек','людина');
}
else
{
	$result = 'людей';
}

return '<b>'.$count.'</b> '.$result;
}

function money($count) {
$count = (int)$count;
$q1 = abs($count) % 100;
$q2 = $count % 10;
if ($q1 > 10 && $q1 < 20) $result = lang('монет','монет');
elseif ($q2 > 1 && $q2 < 5) $result = lang('монеты','монети');
elseif ($q2 == 1) $result = lang('монета','монета');
else $result = lang('монет','монет');
return '<b>'.$count.'</b> '.$result;
}

function comm($count) {
$count = (int)$count;

$q1 = abs($count) % 100;
$q2 = $count % 10;
if ($q1 > 10 && $q1 < 20)
{
	$result = lang('комментариев','коментарів');
}
elseif ($q2 > 1 && $q2 < 5)
{
	$result = lang('комментария','коментарі');
}
elseif ($q2 == 1)
{
	$result = lang('комментарий','коментар');
}
else
{
	$result = lang('комментариев','коментарів');
}

return $count.' '.$result;
}

?>