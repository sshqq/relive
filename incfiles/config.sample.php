<?php

/*
 * Конфігурація ReLiveCMS.
 * Зазвичай цей файл створює інсталятор (/install/). Для ручного налаштування
 * скопіюйте його як incfiles/config.php і впишіть свої значення.
 */

return array(
	'db_host' => 'localhost',
	'db_port' => 3306,
	'db_user' => '',
	'db_pass' => '',
	'db_name' => '',

	// Випадковий секрет (не менше 32 символів). Після зміни всі форми потрібно відкрити заново.
	'app_key' => '',

	'timezone' => 'Europe/Kyiv',

	// true - показувати помилки PHP у браузері. На робочому сайті тримайте false.
	'debug' => false,

	// true - лише якщо сайт працює за Cloudflare або іншим проксі, якому ви довіряєте.
	'trust_proxy' => false,

	// Ключі входу через соцмережі. Порожній client_id - спосіб входу вимкнено.
	'social' => array(
		'google'   => array('client_id' => '', 'client_secret' => '', 'redirect_uri' => ''),
		'facebook' => array('client_id' => '', 'client_secret' => '', 'redirect_uri' => ''),
	),
);
