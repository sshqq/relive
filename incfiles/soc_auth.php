<?php

require_once HOME.'/lib/SocialAuther/autoload.php';

// Ключі задаються в incfiles/config.php, розділ social. Способи без client_id вимкнені
$adapters = array();
foreach ($config['social'] ?? array() as $adapter => $settings)
{
	if (empty($settings['client_id']) || !is_file(HOME.'/lib/SocialAuther/Adapter/'.ucfirst($adapter).'.php')) continue;
	if (empty($settings['redirect_uri'])) $settings['redirect_uri'] = URL.'/login.php?provider='.$adapter;
	$class = 'SocialAuther\\Adapter\\'.ucfirst($adapter);
	$adapters[$adapter] = new $class($settings);
}

// Параметр state захищає від підміни входу
if (!empty($_GET['auth']) && isset($adapters[$_GET['auth']]))
{
	$_SESSION['soc_state'] = bin2hex(random_bytes(16));
	$allow_external_go = true;
	go($adapters[$_GET['auth']]->getAuthUrl().'&state='.$_SESSION['soc_state']);
}

if (!empty($_GET['provider']) && isset($adapters[$_GET['provider']]) && !empty($_GET['code']))
{
	$state = $_SESSION['soc_state'] ?? '';
	unset($_SESSION['soc_state']);
	if ($state === '' || !is_string($_GET['state'] ?? null) || !hash_equals($state, $_GET['state'])) go(URL.'/login.php');

	$auther = $adapters[$_GET['provider']];
	if ($auther->authenticate() && $auther->getSocialId())
	{
		// social_id старих записів - число, тому порівнюємо як текст
		$provider = check($auther->getProvider());
		$social_id = check($auther->getSocialId());
		$record = db_row("SELECT * FROM `users` WHERE `provider` = '".$provider."' AND `social_id` = '".$social_id."' LIMIT 1");
		if ($record) {auth_login($record['id']); go(URL.'/feed/');}
		if ($system['reg'] == 3) go(URL.'/reg.php');

		$name = explode(' ', trim((string)$auther->getName()), 2);
		$bd = array_map('intval', explode('.', (string)$auther->getBirthday())) + array(0, 0, 0);
		$mail = check($auther->getEmail());
		// Чужий обліковий запис з тим самим e-mail не прив'язуємо автоматично
		if (!filter_var($mail, FILTER_VALIDATE_EMAIL) || db_count("`users` WHERE `mail` = '".$mail."'") || db_count("`users_new` WHERE `mail` = '".$mail."'")) $mail = '';

		$mysqli->query("INSERT INTO `users` SET `provider` = '".$provider."', `social_id` = '".$social_id."', `name` = '".text_limit(check($name[0] ?: 'User'), 30)."', `surname` = '".text_limit(check($name[1] ?? ''), 30)."', `mail` = '".$mail."', `pass` = '".esc(password_make(bin2hex(random_bytes(16))))."', `sex` = '".($auther->getSex() == 'female' ? 2 : 1)."', `day` = '".$bd[0]."', `month` = '".$bd[1]."', `year` = '".$bd[2]."', `regtime` = '".time()."', `ip` = '".$ip."', `ua` = '".$ua."', `device` = '".$device."'");
		$new_id = $mysqli->insert_id;
		if ($mail) send_mail($mail, 'Реєстрація', 'Вітаємо! Ви успішно зареєструвалися на сайті '.site_name().'. Щоб входити також за паролем, скористайтеся відновленням доступу.');
		auth_login($new_id);
		go(URL.'/user/settings.php');
	}
}

go(URL.'/login.php');
