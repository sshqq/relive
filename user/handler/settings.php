<?php

// Обробка форм налаштувань. Підключається лише з user/settings.php
if (empty($user_id)) exit;

if ($act == 'info' && !empty($_POST['save_info']))
{
	$name = plain(check($_POST['name'] ?? ''));
	$surname = plain(check($_POST['surname'] ?? ''));
	if (!name_valid($name) || !name_valid($surname)) $err = lang('Имя и фамилия могут содержать только буквы, дефис и апостроф (от 2 до 30 символов).','Ім\'я та прізвище можуть містити лише літери, дефіс і апостроф (від 2 до 30 символів).');
	else
	{
		$day = (int)($_POST['day'] ?? 0); $month = (int)($_POST['month'] ?? 0); $year = (int)($_POST['year'] ?? 0);
		if ($year < 1900 || $year > date('Y') || !checkdate($month, $day, $year)) $day = $month = $year = 0;
		$family = (int)($_POST['family'] ?? 0);
		list($region, $city) = region_post();
		$mysqli->query("UPDATE `users` SET
		`name` = '".check($name)."',
		`surname` = '".check($surname)."',
		`sex` = '".(($_POST['sex'] ?? 1) == 2 ? 2 : 1)."',
		`day` = '".$day."', `month` = '".$month."', `year` = '".$year."',
		`hide_year` = '".(empty($_POST['hide_year']) ? 0 : 1)."',
		`family` = '".($family >= 0 && $family <= 7 ? $family : 0)."',
		`region` = '".$region."', `city` = '".$city."',
		`work` = '".text_limit(check($_POST['work'] ?? ''), 150)."',
		`study` = '".text_limit(check($_POST['study'] ?? ''), 150)."',
		`hobi` = '".text_limit(check($_POST['hobi'] ?? ''), 500)."',
		`about` = '".text_limit(check($_POST['about'] ?? ''), 1000)."'
		WHERE `id` = '".$user_id."' LIMIT 1");
		$ok = lang('Изменения сохранены','Зміни збережено');
	}
}
else if ($act == 'contacts' && !empty($_POST['save_contacts']))
{
	$site = site_url(mb_substr((string)($_POST['site'] ?? ''), 0, 150));
	$email = trim((string)($_POST['email'] ?? ''));
	if (trim((string)($_POST['site'] ?? '')) !== '' && $site === '') $err = lang('Адрес сайта указан неправильно.','Адресу сайту вказано неправильно.');
	else if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = lang('E-mail указан неправильно.','E-mail вказано неправильно.');
	else
	{
		$mysqli->query("UPDATE `users` SET `site` = '".esc(h($site))."', `email` = '".text_limit(check($email), 50)."', `skype` = '".text_limit(check($_POST['skype'] ?? ''), 50)."', `icq` = '".text_limit(check($_POST['icq'] ?? ''), 20)."', `tel` = '".text_limit(check($_POST['tel'] ?? ''), 20)."' WHERE `id` = '".$user_id."' LIMIT 1");
		$ok = lang('Изменения сохранены','Зміни збережено');
	}
}
else if ($act == 'access' && !empty($_POST['save_access']))
{
	$max = array('access_page' => 1, 'access_wall' => 2, 'access_mail' => 1);
	foreach (privacy_sections() as $key => $name) $max['access_'.$key] = 2;
	foreach ($max as $key => $limit)
	{
		$value = (int)($_POST[$key] ?? 0);
		db_exec("UPDATE `users` SET `".$key."` = ? WHERE `id` = ?", array($value >= 0 && $value <= $limit ? $value : 0, $user_id));
	}
	$value = (int)($_POST['access_ask'] ?? 0);
	if (!db_count("`ask` WHERE `user_id` = '".$user_id."'")) db_exec("INSERT INTO `ask` SET `user_id` = ?, `time` = ?", array($user_id, time()));
	db_exec("UPDATE `ask` SET `access` = ? WHERE `user_id` = ?", array($value >= 0 && $value <= 3 ? $value : 0, $user_id));
	$ok = lang('Изменения сохранены','Зміни збережено');
}
else if ($act == 'security' && !empty($_POST['save_security']))
{
	$new = (string)($_POST['newpass'] ?? '');
	if (login_blocked($user['mail'])) $err = lang('Слишком много попыток. Попробуйте позже.','Забагато спроб. Спробуйте пізніше.');
	else if (!empty($user['pass']) && !password_check((string)($_POST['mypass'] ?? ''), $user['pass'])) {login_failed($user['mail']); $err = lang('Текущий пароль указан неправильно.','Поточний пароль вказано неправильно.');}
	else if ($problem = password_problem($new)) $err = $problem;
	else if ($new !== (string)($_POST['newpass2'] ?? '')) $err = lang('Пароли не совпадают.','Паролі не збігаються.');
	else
	{
		db_exec("UPDATE `users` SET `pass` = ?, `restore` = '' WHERE `id` = ?", array(password_make($new), $user_id));
		// Усі інші пристрої мають увійти з новим паролем
		$current = auth_current();
		db_exec("DELETE FROM `auth_tokens` WHERE `user_id` = ? AND `id` != ?", array($user_id, $current['id'] ?? 0));
		send_mail($user['mail'], lang('Изменение пароля','Зміна пароля'), lang('Пароль Вашей страницы на сайте','Пароль Вашої сторінки на сайті').' '.site_name().' '.lang('изменен. Если это сделали не Вы, восстановите доступ','змінено. Якщо це зробили не Ви, відновіть доступ').': <a href="'.URL.'/restore.php">'.URL.'/restore.php</a>');
		$ok = lang('Пароль изменен. На других устройствах нужно войти снова.','Пароль змінено. На інших пристроях потрібно увійти знову.');
	}
}
else if ($act == 'security' && !empty($_GET['del'])) db_exec("DELETE FROM `auth_tokens` WHERE `id` = ? AND `user_id` = ?", array((int)$_GET['del'], $user_id));
else if ($act == 'cover' && isset($_FILES['file'])) {if (cover_save(upload_files('file')[0])) $ok = lang('Обложка обновлена','Обкладинку оновлено');}
else if ($act == 'cover' && !empty($_GET['del'])) cover_del();

if ($ok) $user = db_row("SELECT * FROM `users` WHERE `id` = '".$user_id."' LIMIT 1");
