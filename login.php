<?php

require_once 'incfiles/core.php';
require_once 'incfiles/func.php';
require_once 'incfiles/auth.php';
require_once 'incfiles/user.php';

if (!empty($user_id)) go(URL.'/feed/');
if (!empty($_GET['auth']) || !empty($_GET['provider'])) {require_once 'incfiles/soc_auth.php'; exit;}

$login_error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);

$index = true;
$title = site_title();
require_once 'incfiles/head.php';

echo '<div class="login">
	<div class="login_about">
	<h1>'.site_name().'</h1>
	<p>'.h(setting('site_about', lang('Общайтесь с друзьями, делитесь фотографиями, музыкой и видео, создавайте сообщества по интересам.','Спілкуйтеся з друзями, діліться фотографіями, музикою та відео, створюйте спільноти за інтересами.'))).'</p>
	<ul>
	<li>'.icon('newspaper').lang('Стена и новости друзей','Стіна та новини друзів').'</li>
	<li>'.icon('chats-circle').lang('Личные сообщения и чат','Особисті повідомлення та чат').'</li>
	<li>'.icon('images').lang('Альбомы, видео и музыка','Альбоми, відео та музика').'</li>
	<li>'.icon('users-three').lang('Открытые и закрытые сообщества','Відкриті та закриті спільноти').'</li>
	</ul>
	</div>
	<div class="login_form">
	'.err($login_error).'
	<form action="'.URL.'/login.php" method="post">
	<label>E-mail<input class="input" type="email" name="auth_mail" autocomplete="username" required/></label>
	<label>Пароль<input class="input" type="password" name="auth_pass" autocomplete="current-password" required/></label>
	<input class="button" type="submit" value="'.lang('Войти','Увійти').'"/>
	</form>
	<p><a href="'.URL.'/restore.php">'.lang('Забыли пароль?','Забули пароль?').'</a></p>';
	if ($system['reg'] != 3) echo '<a class="button button_reg" href="'.URL.'/reg.php">'.lang('Регистрация','Реєстрація').'</a>';

	$social = array();
	foreach ($config['social'] ?? array() as $name => $keys) if (!empty($keys['client_id'])) $social[] = '<a class="button_a" href="'.URL.'/login.php?auth='.h($name).'">'.(in_array($name, array('google', 'facebook')) ? icon($name.'-logo') : icon('sign-in')).' '.h(ucfirst($name)).'</a>';
	if ($social) echo '<p class="time">'.lang('или войдите через','або увійдіть через').':</p>'.implode(' ', $social);
echo '</div></div>';

require_once 'incfiles/foot.php';
