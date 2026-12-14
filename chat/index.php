<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$location = 'chat';
require_once 'handler/msg.php';

$title = lang('Мини-чат','Міні-чат');
require_once '../incfiles/head.php';

echo '<div class="title">'.$title.'</div>
	<div class="note">'.icon('info').' '.lang('Реклама сторонних ресурсов запрещена!','Реклама сторонніх ресурсів заборонена!').'</div>
	'.chat_form().'
	<div id="content_chat">'.err($err);

$res = $mysqli->query("SELECT * FROM `chat` ORDER BY `time` DESC, `id` DESC LIMIT 15");
if ($res->num_rows == 0) echo empty_block(lang('Пока никто ничего не написал','Поки ніхто нічого не написав'), 'chats-circle');
while ($arr = $res->fetch_assoc()) echo chat_row($arr);

echo '</div><div class="block"><a class="button_a" href="'.URL.'/chat/history.php" onclick="Page.Go(this.href); return false">'.icon('clock-counter-clockwise').' '.lang('Просмотреть историю чата','Переглянути історію чату').'</a></div>
	<script>Chat.Start();</script>';

require_once '../incfiles/foot.php';
