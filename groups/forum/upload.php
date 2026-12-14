<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$from = (int)($_GET['from'] ?? 0);
$arr_group = group_get($from);
if (!$arr_group['id'] || !group_can_view($arr_group) || group_banned($arr_group)) go(URL.'/groups/?id='.$from);
wall_upload_handle('group_forum', $from);

$title = lang('Вложения','Вкладення');
require_once '../../incfiles/head.php';
wall_upload_page('group_forum', $from, URL.'/groups/forum/upload.php?from='.$from);
require_once '../../incfiles/foot.php';
