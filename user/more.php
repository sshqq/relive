<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$title = 'Меню';
require_once '../incfiles/head.php';

echo '<div class="content_block menu_page">
	<a href="'.URL.'/people/" onclick="Page.Go(this.href); return false"><li>'.icon('magnifying-glass').'Люди</li></a>
	<a href="'.URL.'/chat/" onclick="Page.Go(this.href); return false"><li>'.icon('chats-circle').lang('Мини-чат','Міні-чат').'</li></a>
	<a href="'.URL.'/groups/all_groups.php" onclick="Page.Go(this.href); return false"><li>'.icon('users-three').lang('Сообщества','Спільноти').'</li></a>
	<a href="'.URL.'/audio/search.php" onclick="Page.Go(this.href); return false"><li>'.icon('music-notes').lang('Музыка','Музика').'</li></a>
	<a href="'.URL.'/video/search.php" onclick="Page.Go(this.href); return false"><li>'.icon('video').lang('Видео','Відео').'</li></a>
	<a href="'.URL.'/about.php" onclick="Page.Go(this.href); return false"><li>'.icon('info').lang('О сайте','Про сайт').'</li></a>
	</div>';

require_once '../incfiles/foot.php';
