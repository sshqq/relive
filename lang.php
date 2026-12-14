<?php

require_once 'incfiles/core.php';
require_once 'incfiles/func.php';
require_once 'incfiles/auth.php';
require_once 'incfiles/user.php';

$l = ($_GET['l'] ?? '') == 'ru' ? 'ru' : 'ua';
if (!empty($user_id)) $mysqli->query("UPDATE `users` SET `lang` = '".$l."' WHERE `id` = '".$user_id."'");
else cookie_set('lang', $l);

go($_SERVER['HTTP_REFERER'] ?? '');
