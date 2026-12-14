<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$target = $_GET['target'] ?? '';
if (!in_array($target, array('wall', 'group_wall', 'group_forum'))) go(URL.'/');
$fid = (int)($_GET['fid'] ?? 0);
if (db_count("`audio` WHERE `id` = '".$fid."'")) wall_cache_add('audio', $fid);

go(attach_return($target, (int)($_GET['from'] ?? 0)));
