<?php

require_once 'incfiles/core.php';
require_once 'incfiles/func.php';
require_once 'incfiles/auth.php';
require_once 'incfiles/user.php';

if (!empty($user_id))
{
	$mysqli->query("UPDATE `users` SET `online` = 0 WHERE `id` = '".$user_id."' LIMIT 1");
	$mysqli->query("UPDATE `friends` SET `online` = '".(time()-3600)."' WHERE `friend_id` = '".$user_id."'");
	auth_logout();
}

go(URL.'/login.php');
