<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

if (!empty($_GET['del'])) ask_del((int)$_GET['del'], $user_id);
$text = text_limit(check($_POST['re_text'] ?? ''), 1000);
$arr_msg = db_row("SELECT * FROM `ask_msg` WHERE `id` = '".(int)($_GET['id'] ?? 0)."' AND `ask_id` = '".$user_id."' AND `new` = 1 LIMIT 1");
if ($text !== '' && $arr_msg)
{
	$mysqli->query("UPDATE `ask_msg` SET `re_text` = '".$text."', `new` = 0, `time` = '".time()."' WHERE `id` = '".$arr_msg['id']."'");
	ask_recount($user_id);
	notify($arr_msg['user_id'], 'ask', 're_ask', $user_id);
}

$title = lang('Новые вопросы','Нові запитання');
require_once '../incfiles/head.php';

$all = db_count("`ask_msg` WHERE `ask_id` = '".$user_id."' AND `new` = 1");
echo '<div class="title">'.user_link($user).' '.icon('caret-right').' '.lang('Спроси меня','Запитай мене').'</div>'.tabs(array('/ask/?id='.$user_id => lang('Ответы','Відповіді'), '/ask/ask.php' => lang('Новые вопросы','Нові запитання').($all ? ' <b>'.$all.'</b>' : '')), '/ask/ask.php').'<div id="content_comm">';
if ($all == 0) echo empty_block(lang('Новых вопросов нет','Нових запитань немає'), 'question');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT * FROM `ask_msg` WHERE `ask_id` = '".$user_id."' AND `new` = 1 ORDER BY `time` DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc()) echo '<div class="block">'.drop_menu('<a href="'.URL.'/ask/ask.php?p='.$p.'&del='.$arr['id'].'" onclick="Form.delPost(this.href); return false">'.icon('trash').lang('Удалить','Видалити').'</a>')
	.($arr['anonim'] == 1 ? '<b>'.lang('Аноним','Анонім').'</b>' : user_name($arr['user_id'])).'<br/>'.vtime($arr['time']).'<div class="quote">'.smiles($arr['text']).'</div>
	<form class="js_form" data-load="#content_comm" method="post" action="'.URL.'/ask/ask.php?id='.$arr['id'].'"><textarea class="input" name="re_text" rows="2" maxlength="1000" placeholder="'.lang('Ваш ответ','Ваша відповідь').'" required></textarea>
	<input class="button2" type="submit" value="'.lang('Ответить','Відповісти').'"/></form></div>';
navi($p, $cp, URL.'/ask/ask.php?');
echo '</div>';

require_once '../incfiles/foot.php';
