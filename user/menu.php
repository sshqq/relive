<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$title = 'Меню';
require_once '../incfiles/head.php';

echo '<div class="content_block menu_page">'.main_menu().'</div>';

require_once '../incfiles/foot.php';
