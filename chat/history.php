<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$title = lang('История чата','Історія чату');
require_once '../incfiles/head.php';

echo '<div class="title"><a class="title_a_img" href="'.URL.'/chat/" onclick="Page.Go(this.href); return false">'.icon('arrow-left').'</a>'.$title.'</div>';

$all = db_count("`chat`");
list($p, $cp, $start) = page_range($all, 15);
$res = $mysqli->query("SELECT * FROM `chat` ORDER BY `time` DESC, `id` DESC LIMIT ".$start.", 15");
while ($arr = $res->fetch_assoc()) echo chat_row($arr);
navi($p, $cp, URL.'/chat/history.php?');

require_once '../incfiles/foot.php';
