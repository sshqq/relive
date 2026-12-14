<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need(1);

$sections = array('main' => lang('Основные','Основні'), 'reg' => lang('Доступ и регистрация','Доступ і реєстрація'), 'view' => lang('Оформление','Оформлення'), 'upload' => lang('Загрузка файлов','Завантаження файлів'), 'mail' => lang('Почта','Пошта'));
$act = isset($sections[$_GET['act'] ?? '']) ? $_GET['act'] : 'main';
$ok = '';
$post = function ($name, $max = 200) { return mb_substr(trim(str_replace(array("\r", "\0"), '', is_string($_POST[$name] ?? null) ? $_POST[$name] : '')), 0, $max); };
$saved = isset($_POST['save']);

if ($saved && $act == 'main')
{
	if ($post('site_name') === '') $err = lang('Укажите название сети.','Вкажіть назву мережі.');
	else
	{
		setting_save('site_name', $post('site_name', 60));
		setting_save('site_desc', $post('site_desc', 200));
		setting_save('site_about', $post('site_about', 500));
	}
}
else if ($saved && $act == 'reg') db_exec("UPDATE `settings` SET `dostup` = ?, `reg` = ? WHERE `id` = 1", array(max(1, min(4, (int)$post('dostup'))), max(1, min(3, (int)$post('reg')))));
else if ($saved && $act == 'view')
{
	$blocks = array_values(array_filter(array('birthdays', 'friends', 'groups'), function ($b) { return in_array($b, (array)($_POST['blocks'] ?? array()), true); }));
	setting_save('info_blocks', $blocks ? implode(',', $blocks) : 'none');
	foreach (array('logo' => array(480, 96), 'favicon' => array(64, 64)) as $name => $size)
	{
		$file = upload_files($name)[0] ?? null;
		if (!empty($_POST[$name.'_reset'])) {db_exec("DELETE FROM `settings_extra` WHERE `name` = ?", array($name)); unset($system[$name]); continue;}
		if (!$file || $file['error'] == UPLOAD_ERR_NO_FILE) continue;
		if ($problem = image_error($file)) {$err = $problem; continue;}
		// Зображення перекодовується у PNG зі збереженням прозорості
		$img = image_open($file['tmp_name']);
		if ($img && make_dirs(HOME.'/files/site'))
		{
			$k = min(1, $size[0] / imagesx($img), $size[1] / imagesy($img));
			$w = max(1, (int)round(imagesx($img) * $k)); $h = max(1, (int)round(imagesy($img) * $k));
			$copy = imagecreatetruecolor($w, $h);
			imagealphablending($copy, false);
			imagesavealpha($copy, true);
			imagecopyresampled($copy, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));
			$path = 'files/site/'.$name.'_'.bin2hex(random_bytes(6)).'.png';
			if (imagepng($copy, HOME.'/'.$path))
			{
				$old = setting($name);
				if (strpos($old, '/files/site/') === 0) @unlink(HOME.'/files/site/'.basename($old));
				setting_save($name, '/'.$path);
				continue;
			}
		}
		$err = lang('Не удалось сохранить файл.','Не вдалося зберегти файл.');
	}
}
else if ($saved && $act == 'upload') setting_save('upload_max', max(1, min(100, (int)$post('upload_max'))));
else if ($saved && $act == 'mail')
{
	if (!filter_var($post('mail_from'), FILTER_VALIDATE_EMAIL)) $err = lang('Укажите правильный адрес отправителя.','Вкажіть правильну адресу відправника.');
	else
	{
		setting_save('mail_from', $post('mail_from', 100));
		setting_save('mail_type', $post('mail_type') == 'smtp' ? 'smtp' : 'mail');
		setting_save('smtp_host', preg_replace('/[^a-z0-9.\-]/i', '', $post('smtp_host', 150)));
		setting_save('smtp_port', max(1, min(65535, (int)$post('smtp_port'))));
		setting_save('smtp_secure', $post('smtp_secure') == 'none' ? 'none' : 'ssl');
		setting_save('smtp_user', $post('smtp_user', 150));
		// Порожнє поле лишає попередній пароль
		if (!empty($_POST['smtp_pass']) && is_string($_POST['smtp_pass'])) setting_save('smtp_pass', mb_substr($_POST['smtp_pass'], 0, 200));
		if (!empty($_POST['test'])) {if (!send_mail($user['mail'], lang('Проверка почты','Перевірка пошти'), lang('Письма с сайта отправляются.','Листи з сайту надсилаються.'))) $err = lang('Настройки сохранены, но письмо не отправлено. Подробности - в журнале ошибок.','Налаштування збережено, але лист не надіслано. Подробиці - у журналі помилок.');}
	}
}
else if (!empty($_GET['refresh_updates'])) {$mysqli->query("UPDATE `settings` SET `updates` = '".time()."' WHERE `id` = 1"); $ok = lang('Браузеры загрузят новые файлы','Браузери завантажать нові файли');}

if ($saved && !$err) {$ok = lang('Изменения сохранены','Зміни збережено'); admin_log('settings', $sections[$act]);}
if ($saved) $system = array_merge($system, db_row("SELECT * FROM `settings` WHERE `id` = 1 LIMIT 1"));

$title = lang('Настройки сайта','Налаштування сайту');
require_once '../incfiles/head.php';

$tabs = array();
foreach ($sections as $key => $name) $tabs['/adm/settings.php?act='.$key] = $name;
$input = function ($name, $label, $value, $attr = 'type="text"') { return '<label>'.$label.'<input class="input" name="'.$name.'" value="'.h($value).'" '.$attr.'/></label>'; };
echo adm_title($title).tabs($tabs, '/adm/settings.php?act='.$act).err($err).ok($ok).'<form class="js_form block form_page" method="post" action="'.URL.'/adm/settings.php?act='.$act.'" enctype="multipart/form-data"><input type="hidden" name="save" value="1"/>';
if ($act == 'main') echo $input('site_name', lang('Название сети','Назва мережі'), setting('site_name', 'ReLiveCMS'), 'type="text" maxlength="60" required')
	.$input('site_desc', lang('Короткое описание (подзаголовок и описание для поисковиков)','Короткий опис (підзаголовок і опис для пошукових систем)'), setting('site_desc'), 'type="text" maxlength="200"').'
	<label>'.lang('Приветствие на странице входа','Привітання на сторінці входу').'<textarea class="input" name="site_about" rows="4" maxlength="500">'.h(setting('site_about')).'</textarea></label>
	<p class="time">'.lang('Адрес сайта','Адреса сайту').': '.h($system['url']).'</p>';
if ($act == 'reg') echo '<label>'.lang('Сайт доступен','Сайт доступний').'<select class="input" name="dostup">'.options(array(1 => lang('Для всех','Для всіх'), 2 => lang('Только для зарегистрированных','Тільки для зареєстрованих'), 3 => lang('Только для администрации','Тільки для адміністрації'), 4 => lang('Только для администраторов','Тільки для адміністраторів')), (int)$system['dostup']).'</select></label>
	<label>'.lang('Регистрация','Реєстрація').'<select class="input" name="reg">'.options(array(1 => lang('Обычная','Звичайна'), 2 => lang('С подтверждением e-mail','З підтвердженням e-mail'), 3 => lang('Закрытая','Закрита')), (int)$system['reg']).'</select></label>';
if ($act == 'view')
{
	foreach (array('logo' => array(lang('Логотип','Логотип'), '/design/img/logo.svg', lang('на темно-зеленом фоне шапки, высота до 96 px','на темно-зеленому тлі шапки, висота до 96 px')), 'favicon' => array(lang('Значок сайта (favicon)','Значок сайту (favicon)'), '/design/img/favicon.ico', lang('квадратный, от 64x64','квадратний, від 64x64'))) as $name => $f) echo '<label>'.$f[0].' <span class="time">('.$f[2].')</span><input class="input" type="file" name="'.$name.'" accept="image/*"/></label>
	<div class="logo_preview"><img src="'.URL.h(setting($name, $f[1])).'" alt=""/>'.(setting($name) ? '<label class="check_row"><input type="checkbox" name="'.$name.'_reset" value="1"/> '.lang('вернуть стандартный','повернути стандартний').'</label>' : '').'</div>';
	echo '<label>'.lang('Информационные блоки','Інформаційні блоки').'</label>';
	$on = explode(',', setting('info_blocks', 'birthdays,friends,groups'));
	foreach (array('birthdays' => lang('Дни рождения друзей','Дні народження друзів'), 'friends' => lang('Друзья онлайн','Друзі онлайн'), 'groups' => lang('Сообщества','Спільноти')) as $key => $name) echo '<label class="check_row"><input type="checkbox" name="blocks[]" value="'.$key.'"'.(in_array($key, $on) ? ' checked' : '').'/> '.$name.'</label>';
}
if ($act == 'upload') echo $input('upload_max', lang('Максимальный размер файла, МБ','Максимальний розмір файла, МБ'), setting('upload_max', 10), 'type="number" min="1" max="100"').'
	<p class="time">'.lang('Лимит сервера','Ліміт сервера').': upload_max_filesize = '.h(ini_get('upload_max_filesize')).', post_max_size = '.h(ini_get('post_max_size')).'. '.lang('Больший файл сервер не примет независимо от этой настройки.','Більший файл сервер не прийме незалежно від цього налаштування.').'</p>';
if ($act == 'mail') echo $input('mail_from', lang('Адрес отправителя и поддержки','Адреса відправника та підтримки'), setting('mail_from'), 'type="email" required').'
	<label>'.lang('Способ отправки','Спосіб надсилання').'<select class="input" name="mail_type">'.options(array('mail' => lang('Функция mail() хостинга','Функція mail() хостингу'), 'smtp' => 'SMTP'), setting('mail_type', 'mail')).'</select></label>'
	.$input('smtp_host', 'SMTP '.lang('сервер','сервер'), setting('smtp_host')).$input('smtp_port', 'SMTP порт', setting('smtp_port', 465), 'type="number" min="1" max="65535"').'
	<label>'.lang('Защита','Захист').'<select class="input" name="smtp_secure">'.options(array('ssl' => 'SSL/TLS', 'none' => lang('Без шифрования','Без шифрування')), setting('smtp_secure', 'ssl')).'</select></label>'
	.$input('smtp_user', 'SMTP '.lang('логин','логін'), setting('smtp_user'), 'type="text" autocomplete="off"').$input('smtp_pass', 'SMTP пароль'.(setting('smtp_pass') ? ' ('.lang('сохранен, заполните только для замены','збережено, заповніть лише для заміни').')' : ''), '', 'type="password" autocomplete="new-password"').'
	<label class="check_row"><input type="checkbox" name="test" value="1"/> '.lang('Отправить проверочное письмо мне','Надіслати перевірочний лист мені').'</label>';
echo '<input class="button2" type="submit" value="'.lang('Сохранить','Зберегти').'"/> '.($act == 'view' ? a('/adm/settings.php?act=view&refresh_updates=1', lang('Обновить кэш браузеров','Оновити кеш браузерів'), 'class="button2" id="bg_gray"') : '').'</form>';

require_once '../incfiles/foot.php';
