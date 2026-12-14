<?php

require_once 'incfiles/core.php';
require_once 'incfiles/func.php';
require_once 'incfiles/auth.php';
require_once 'incfiles/user.php';

if (!empty($user_id)) go(URL.'/');

$title = lang('Восстановление доступа к странице','Відновлення доступу до сторінки');
$key = is_string($_REQUEST['key'] ?? '') ? ($_REQUEST['key'] ?? '') : '';

if ($key !== '')
{
	// У базі лежить "термін:хеш", тому з копії бази посилання не відтворити
	$arr = preg_match('/^[a-f0-9]{64}$/', $key) ? db_row("SELECT * FROM `users` WHERE `restore` LIKE '%:".hash('sha256', $key)."' LIMIT 1") : null;
	if ($arr && (int)$arr['restore'] < time()) $arr = null;

	if ($arr && isset($_POST['pass']) && is_string($_POST['pass']))
	{
		$err = password_problem($_POST['pass']);
		if (!$err && $_POST['pass'] !== ($_POST['pass2'] ?? '')) $err = lang('Пароли не совпадают.','Паролі не збігаються.');
		if (!$err)
		{
			db_exec("UPDATE `users` SET `restore` = '', `pass` = ? WHERE `id` = ?", array(password_make($_POST['pass']), $arr['id']));
			db_exec("DELETE FROM `auth_tokens` WHERE `user_id` = ?", array($arr['id']));
			send_mail($arr['mail'], 'Зміна паролю', 'Вітаємо, '.$arr['name'].'!<br/>Пароль до Вашої сторінки змінено.');
			auth_login($arr['id']);
			go(URL.'/feed/');
		}
	}

	require_once 'incfiles/head.php';
	echo '<div class="title">'.$title.'</div>';
	if (!$arr) echo err(lang('Ссылка недействительна или устарела.','Посилання недійсне або застаріло.').' <a href="'.URL.'/restore.php">'.lang('Запросить новую','Отримати нове').'</a>');
	else echo err($err).'<form class="block form_page" action="'.URL.'/restore.php" method="post">
	<input type="hidden" name="key" value="'.h($key).'"/>
	<label>'.lang('Новый пароль','Новий пароль').'<input class="input" name="pass" type="password" minlength="8" maxlength="72" autocomplete="new-password" required/></label>
	<label>'.lang('Повторите пароль','Повторіть пароль').'<input class="input" name="pass2" type="password" minlength="8" maxlength="72" autocomplete="new-password" required/></label>
	<input class="button" type="submit" value="'.lang('Сохранить','Зберегти').'"/>
	</form>';
	require_once 'incfiles/foot.php'; exit;
}

$sent = false;
if (!empty($_POST['mail']))
{
	$mail = check($_POST['mail']);
	if (login_blocked($mail)) $err = lang('Слишком много попыток. Попробуйте позже.','Забагато спроб. Спробуйте пізніше.');
	else if (!captcha_valid()) $err = lang('Неверный код с картинки.','Невірний код із зображення.');
	else
	{
		login_failed($mail);
		$arr = db_row("SELECT * FROM `users` WHERE `mail` = '".$mail."' LIMIT 1");
		if ($arr)
		{
			$key = bin2hex(random_bytes(32));
			db_exec("UPDATE `users` SET `restore` = ? WHERE `id` = ?", array((time() + 3600).':'.hash('sha256', $key), $arr['id']));
			send_mail($arr['mail'], 'Відновлення доступу', 'Вітаємо, '.$arr['name'].'!<br/>Щоб задати новий пароль, перейдіть за посиланням (діє одну годину):<br/><a href="'.URL.'/restore.php?key='.$key.'">'.URL.'/restore.php?key='.$key.'</a><br/>Якщо Ви цього не замовляли, просто ігноруйте лист.');
		}
		// Відповідь однакова, щоб не розкривати, чи є така адреса на сайті
		$sent = true;
	}
}

require_once 'incfiles/head.php';

echo '<div class="title">'.$title.'</div>'.err($err);
if ($sent) echo '<div class="block">'.lang('Если такой E-mail зарегистрирован, на него отправлено письмо с дальнейшими указаниями.','Якщо такий E-mail зареєстрований, на нього надіслано листа з подальшими вказівками.').'</div>';
else echo '<form class="block form_page" action="'.URL.'/restore.php" method="post">
	<label>'.lang('E-mail, который Вы использовали для входа на сайт','E-mail, який Ви використовували для входу на сайт').'<input class="input" name="mail" type="email" maxlength="100" autocomplete="username" required/></label>
	'.captcha_field().'
	<input class="button" type="submit" value="'.lang('Далее','Далі').'"/>
	</form>';

require_once 'incfiles/foot.php';
