<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$target = $_GET['target'] ?? '';
if (!in_array($target, array('wall', 'group_wall'))) go(URL.'/');
$arr = db_row("SELECT * FROM `video` WHERE `id` = '".(int)($_GET['id'] ?? 0)."' AND `user_id` = '".$user_id."' LIMIT 1");
if ($arr) wall_cache_add('video', $arr['name']);

go(attach_return($target, (int)($_GET['from'] ?? 0)));
