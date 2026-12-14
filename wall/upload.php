<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$from = (int)($_GET['from'] ?? $user_id);
wall_upload_handle('wall', $from);

$title = lang('Вложения','Вкладення');
require_once '../incfiles/head.php';
wall_upload_page('wall', $from, URL.'/wall/upload.php?from='.$from);
require_once '../incfiles/foot.php';
