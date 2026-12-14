<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$title = lang('Видео','Відео');
require_once '../incfiles/head.php';

$act = ($_GET['act'] ?? '') == 'pop' ? 'pop' : '';
echo '<div class="title">'.$title.'</div>'.tabs(array('/video/search.php' => lang('Новое','Нове'), '/video/search.php?act=pop' => lang('Популярное','Популярне')), '/video/search.php'.($act ? '?act=pop' : ''));

// Лише відео з відкритих сторінок
$where = "`video` JOIN `users` ON `users`.`id` = `video`.`user_id` WHERE `users`.`access_page` = 0 AND `users`.`access_media` = 0 AND `users`.`ban` = 0";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Видеозаписей пока нет','Відеозаписів поки немає'), 'video');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT `video`.* FROM ".$where." ORDER BY ".($act ? "`video`.`clike` DESC, " : "")."`video`.`time` DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc()) echo video_row($arr, '', true);
navi($p, $cp, URL.'/video/search.php?'.($act ? 'act=pop&' : ''));

require_once '../incfiles/foot.php';
