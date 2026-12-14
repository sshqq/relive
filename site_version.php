<?php

require_once 'incfiles/core.php';
require_once 'incfiles/func.php';
require_once 'incfiles/auth.php';
require_once 'incfiles/user.php';

cookie_set('site_version', ($_GET['v'] ?? '') == 'lite' ? 'lite' : 'default');

go($_SERVER['HTTP_REFERER'] ?? '');
