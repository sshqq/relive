<?php

require_once 'incfiles/core.php';
require_once 'incfiles/func.php';
require_once 'incfiles/auth.php';
require_once 'incfiles/user.php';

if (!empty($user_id)) go(URL.'/');

$title = lang('Регистрация','Реєстрація');
$name = $surname = $mail = '';

if ($system['reg'] == 3)
{
	require_once 'incfiles/head.php';
	echo '<div class="title">'.$title.'</div>'.empty_block(lang('Регистрация временно закрыта.','Реєстрація тимчасово закрита.'), 'lock-simple');
	require_once 'incfiles/foot.php'; exit;
}

if (!empty($_POST['reg']))
{
	$name = check($_POST['name'] ?? '');
	$surname = check($_POST['surname'] ?? '');
	$mail = mb_strtolower(check($_POST['mail'] ?? ''));
	$pass = is_string($_POST['pass'] ?? '') ? ($_POST['pass'] ?? '') : '';

	if (!name_valid(plain($name)) || !name_valid(plain($surname))) $err = lang('Укажите имя и фамилию: от 2 до 30 букв.','Вкажіть ім\'я та прізвище: від 2 до 30 літер.');
	else if (!filter_var($mail, FILTER_VALIDATE_EMAIL) || strlen($mail) > 100) $err = lang('Укажите правильный E-mail.','Вкажіть правильний E-mail.');
	else if ($system['reg'] == 1 && password_problem($pass)) $err = password_problem($pass);
	else if (!captcha_valid()) $err = lang('Неверный код с картинки.','Невірний код із зображення.');
	else if (db_count("`users` WHERE `mail` = '".$mail."'") || db_count("`users_new` WHERE `mail` = '".$mail."'")) $err = lang('Этот E-mail уже зарегистрирован.','Цей E-mail вже зареєстрований.');

	if ($err == false)
	{
		if ($system['reg'] == 1)
		{
			$mysqli->query("INSERT INTO `users` SET `name` = '".$name."', `surname` = '".$surname."', `mail` = '".$mail."', `pass` = '".esc(password_make($pass))."', `sex` = 1, `regtime` = '".time()."', `ip` = '".$ip."', `ua` = '".$ua."', `device` = '".$device."'");
			$new_id = $mysqli->insert_id;
			send_mail($mail, 'Реєстрація', 'Вітаємо, '.$name.'!<br/>Ви успішно зареєструвалися на сайті <a href="'.URL.'">'.site_name().'</a>.<br/>E-mail для входу: '.$mail);
			auth_login($new_id);
			go(URL.'/user/settings.php');
		}

		// Реєстрація з підтвердженням: пароль приходить листом, його введення підтверджує адресу
		$pass = generate(10);
		$mysqli->query("INSERT INTO `users_new` SET `name` = '".$name."', `surname` = '".$surname."', `mail` = '".$mail."', `pass` = '".esc(password_make($pass))."', `sex` = 1, `regtime` = '".time()."', `ip` = '".$ip."', `ua` = '".$ua."'");
		if (send_mail($mail, 'Реєстрація', 'Вітаємо, '.$name.'!<br/>Щоб завершити реєстрацію на сайті <a href="'.URL.'">'.site_name().'</a>, увійдіть з цими даними:<br/>E-mail: '.$mail.'<br/>Тимчасовий пароль: '.$pass.'<br/>Після входу змініть пароль у налаштуваннях.'))
		{
			require_once 'incfiles/head.php';
			echo '<div class="title">'.lang('Добро пожаловать','Вітаємо').'!</div><div class="block">'.lang('Данные для входа отправлены на Ваш E-mail.','Дані для входу надіслані на Ваш E-mail.').'</div>';
			require_once 'incfiles/foot.php'; exit;
		}
		$mysqli->query("DELETE FROM `users_new` WHERE `mail` = '".$mail."'");
		$err = lang('Не удалось отправить письмо. Обратитесь к администратору.','Не вдалося надіслати лист. Зверніться до адміністратора.');
	}
}

require_once 'incfiles/head.php';

echo '<div class="title">'.$title.'</div>'.err($err).'
	<form class="block form_page" action="'.URL.'/reg.php" method="post">
	<label>'.lang('Имя','Ім\'я').'<input class="input" name="name" type="text" maxlength="30" value="'.$name.'" autocomplete="given-name" required/></label>
	<label>'.lang('Фамилия','Прізвище').'<input class="input" name="surname" type="text" maxlength="30" value="'.$surname.'" autocomplete="family-name" required/></label>
	<label>E-mail<input class="input" name="mail" type="email" maxlength="100" value="'.$mail.'" autocomplete="username" required/></label>';
	if ($system['reg'] == 1) echo '<label>'.lang('Пароль (не менее 8 символов)','Пароль (щонайменше 8 символів)').'<input class="input" name="pass" type="password" minlength="8" maxlength="72" autocomplete="new-password" required/></label>';
	echo captcha_field().'
	<p class="time">'.lang('Регистрируясь, Вы принимаете <a href="'.URL.'/about.php?act=rules">условия пользования сайтом</a>.','Реєструючись, Ви приймаєте <a href="'.URL.'/about.php?act=rules">умови користування сайтом</a>.').'</p>
	<input class="button" type="submit" name="reg" value="'.lang('Зарегистрироваться','Зареєструватися').'"/>
	</form>';

require_once 'incfiles/foot.php';
