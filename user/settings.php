<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$sections = array(
	'info'     => array('user', lang('Личные данные','Особисті дані')),
	'contacts' => array('address-book', lang('Контактная информация','Контактна інформація')),
	'cover'    => array('image', lang('Оформление страницы','Оформлення сторінки')),
	'access'   => array('lock-simple', lang('Приватность','Приватність')),
	'security' => array('shield-check', lang('Безопасность','Безпека')),
);
$act = isset($sections[$_GET['act'] ?? '']) ? $_GET['act'] : '';
$ok = '';
require_once 'handler/settings.php';

$title = $act ? $sections[$act][1] : lang('Настройки','Налаштування');
require_once '../incfiles/head.php';

$link = URL.'/user/settings.php?act='.$act;
$save = '<input class="button2" type="submit" value="'.lang('Сохранить','Зберегти').'"/>';
$input = function ($name, $label, $max, $attr = '') use ($user) { return '<label>'.$label.'<input class="input" name="'.$name.'" maxlength="'.$max.'" value="'.$user[$name].'" '.($attr ?: 'type="text"').'/></label>'; };

if ($act) echo title_back('/user/settings.php', $title).err($err).ok($ok);
if ($act == '')
{
	echo '<div class="title">'.$title.'</div><div class="content_block">'.a('/avatars/?id='.$user_id, '<li>'.icon('camera').lang('Аватарка','Аватарка').'</li>');
	foreach ($sections as $key => $s) echo a('/user/settings.php?act='.$key, '<li>'.icon($s[0]).$s[1].'</li>');
	echo '</div>';
}
else if ($act == 'info')
{
	$months = array(lang('Месяц','Місяць'));
	for ($i = 1; $i <= 12; $i++) $months[$i] = hb($i);
	echo '<form class="js_form block form_page" action="'.$link.'" method="post">'
		.$input('name', lang('Имя','Ім\'я'), 30).$input('surname', lang('Фамилия','Прізвище'), 30).'
	<label>'.lang('Пол','Стать').'<select class="input" name="sex">'.options(array(1 => lang('Мужской','Чоловіча'), 2 => lang('Женский','Жіноча')), $user['sex']).'</select></label>
	<label>'.lang('Дата рождения','Дата народження').'</label><div class="input_row">
	<select class="input" name="day" aria-label="'.lang('День','День').'">'.options(array(lang('День','День')) + array_combine(range(1, 31), range(1, 31)), (int)$user['day']).'</select>
	<select class="input" name="month" aria-label="'.lang('Месяц','Місяць').'">'.options($months, (int)$user['month']).'</select>
	<input class="input" type="number" name="year" min="1900" max="'.date('Y').'" value="'.($user['year'] ?: '').'" placeholder="'.lang('Год','Рік').'"/></div>
	<label>'.lang('Показывать на странице','Показувати на сторінці').'<select class="input" name="hide_year">'.options(array(lang('Дату рождения полностью','Дату народження повністю'), lang('Только день и месяц','Тільки день і місяць')), (int)$user['hide_year']).'</select></label>
	<label>'.lang('Область','Область').'<select class="input" name="region">'.options(regions(), (int)$user['region']).'</select></label>'
		.$input('city', lang('Город','Місто'), 100).'
	<label>'.lang('Семейное положение','Сімейний стан').'<select class="input" name="family">'.options(array(lang('Не указано','Не вказано')) + array_combine(range(1, 7), array_map(function ($i) use ($user) { return sp($i, $user['sex']); }, range(1, 7))), (int)$user['family']).'</select></label>'
		.$input('work', lang('Работа','Робота'), 150).$input('study', lang('Учеба','Навчання'), 150).$input('hobi', lang('Увлечения','Захоплення'), 500).'
	<label>'.lang('О себе','Про себе').'<textarea class="input" name="about" rows="4" maxlength="1000">'.no_tags($user['about']).'</textarea></label>
	<input name="save_info" type="hidden" value="1"/>'.$save.'</form>';
}
else if ($act == 'contacts') echo '<form class="js_form block form_page" action="'.$link.'" method="post">'
	.$input('site', lang('Сайт','Сайт'), 150, 'type="url" placeholder="https://"').$input('tel', lang('Телефон','Телефон'), 20, 'type="tel"').$input('email', 'E-mail '.lang('для связи','для зв\'язку'), 50, 'type="email"').$input('skype', 'Skype', 50).$input('icq', 'ICQ', 20).'
	<p class="time">'.lang('Кто видит эти данные, можно выбрать в разделе','Хто бачить ці дані, можна вибрати у розділі').' '.a('/user/settings.php?act=access', lang('Приватность','Приватність')).'.</p>
	<input name="save_contacts" type="hidden" value="1"/>'.$save.'</form>';
else if ($act == 'cover')
{
	if ($user['cover']) echo '<div class="profil" style="background-image: url('.URL.'/files/covers/'.$user['cover'].')"></div>';
	echo '<form class="js_form block form_page" action="'.$link.'" method="post" enctype="multipart/form-data">
	<label>'.lang('Обложка страницы','Обкладинка сторінки').'<input class="input" name="file" type="file" accept="image/*" required/></label>
	<p class="time">'.lang('Лучше всего подойдет широкое изображение от 1280x400. Максимум','Найкраще підійде широке зображення від 1280x400. Максимум').' '.upload_max_text().'.</p>
	<input class="button2" type="submit" value="'.lang('Загрузить','Завантажити').'"/> '.($user['cover'] ? a('/user/settings.php?act=cover&del=1', lang('Убрать обложку','Прибрати обкладинку'), 'class="button2" id="bg_gray"') : '').'</form>';
}
else if ($act == 'access')
{
	$levels = array(lang('Все пользователи','Усі користувачі'), lang('Только друзья','Тільки друзі'), lang('Только я','Тільки я'));
	$select = function ($name, $label, $values, $value) { return '<label>'.$label.'<select class="input" name="'.$name.'">'.options($values, (int)$value).'</select></label>'; };
	$ask = db_row("SELECT * FROM `ask` WHERE `user_id` = '".$user_id."' LIMIT 1");
	echo '<form class="js_form form_page" action="'.$link.'" method="post"><div class="title">'.lang('Моя страница','Моя сторінка').'</div><div class="block">'
		.$select('access_page', lang('Видят мою страницу','Бачать мою сторінку'), array_slice($levels, 0, 2), $user['access_page'])
		.$select('access_wall', lang('Пишут на стене','Пишуть на стіні'), $levels, $user['access_wall'])
		.$select('access_mail', lang('Отправляют мне сообщения','Надсилають мені повідомлення'), array_slice($levels, 0, 2), $user['access_mail'])
		.$select('access_ask', lang('Задают мне вопросы','Ставлять мені запитання'), array($levels[0], $levels[1], lang('Все, но не анонимно','Усі, але не анонімно'), lang('Никто','Ніхто')), $ask['access'] ?? 0).'</div>
	<div class="title">'.lang('Кто видит разделы','Хто бачить розділи').'</div><div class="block">';
	foreach (privacy_sections() as $key => $name) echo $select('access_'.$key, $name, $levels, $user['access_'.$key]);
	echo '<input name="save_access" type="hidden" value="1"/>'.$save.'</div></form>';
}
else if ($act == 'security')
{
	echo '<div class="title">'.lang('Смена пароля','Зміна пароля').'</div><form class="js_form block form_page" action="'.$link.'" method="post">
	'.(empty($user['pass']) ? '' : '<label>'.lang('Текущий пароль','Поточний пароль').'<input class="input" name="mypass" type="password" autocomplete="current-password" required/></label>').'
	<label>'.lang('Новый пароль, не менее 8 символов','Новий пароль, щонайменше 8 символів').'<input class="input" name="newpass" type="password" minlength="8" maxlength="72" autocomplete="new-password" required/></label>
	<label>'.lang('Повторите новый пароль','Повторіть новий пароль').'<input class="input" name="newpass2" type="password" minlength="8" maxlength="72" autocomplete="new-password" required/></label>
	<input name="save_security" type="hidden" value="1"/>'.$save.'</form>
	<div class="title">'.lang('Где выполнен вход','Де виконано вхід').'</div>';
	$current = auth_current();
	$res = $mysqli->query("SELECT * FROM `auth_tokens` WHERE `user_id` = '".$user_id."' ORDER BY `uptime` DESC LIMIT 30");
	while ($arr = $res->fetch_assoc())
	{
		$name = preg_match('/(Edg|OPR|Firefox|Chrome|Safari)/', $arr['ua'], $m) ? array('Edg' => 'Edge', 'OPR' => 'Opera')[$m[1]] ?? $m[1] : lang('Браузер','Браузер');
		$on = $current && $arr['id'] == $current['id'];
		echo '<div class="block list_row"><div>'.icon(stripos($arr['ua'], 'mobile') === false ? 'desktop' : 'device-mobile').' <b>'.$name.'</b>'.($on ? ' <span class="label">'.lang('этот вход','цей вхід').'</span>' : '').'<br/><span class="time">'.$arr['ip'].', '.vtime($arr['uptime']).'</span></div>'.($on ? '' : a('/user/settings.php?act=security&del='.$arr['id'], lang('Завершить','Завершити'), 'class="button2" id="bg_gray"')).'</div>';
	}
}

require_once '../incfiles/foot.php';
