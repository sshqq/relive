<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? $user_id);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');
$own = !empty($user_id) && $user_id == $id;

$arr_ask = db_row("SELECT * FROM `ask` WHERE `user_id` = '".$id."' LIMIT 1");
if (!$arr_ask) {$mysqli->query("INSERT INTO `ask` SET `user_id` = '".$id."', `time` = '".time()."'"); $arr_ask = db_row("SELECT * FROM `ask` WHERE `user_id` = '".$id."' LIMIT 1");}
// access: 0 - усі, 1 - лише друзі, 2 - без анонімних, 3 - запитання вимкнено
$can = !empty($user_id) && !$own && user_can_view($arr_user) && $arr_ask['access'] != 3 && ($arr_ask['access'] != 1 || is_friend($id, $user_id));

$ok = '';
if ($can && isset($_POST['ask']))
{
	$text = text_limit(check($_POST['ask']), 500);
	$anonim = !empty($_POST['anonim']) && $arr_ask['access'] != 2 ? 1 : 0;
	if ($text === '') $err = lang('Напишите вопрос.','Напишіть запитання.');
	else if (is_flood('ask_msg', 10)) $err = lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.');
	else
	{
		$mysqli->query("INSERT INTO `ask_msg` SET `user_id` = '".$user_id."', `ask_id` = '".$id."', `text` = '".$text."', `anonim` = '".$anonim."', `time` = '".time()."', `new` = 1");
		db_exec("UPDATE `ask` SET `count_new` = ? WHERE `user_id` = ?", array(db_count("`ask_msg` WHERE `ask_id` = '".$id."' AND `new` = 1"), $id));
		notify($id, 'ask', 'ask', $id);
		$ok = lang('Вопрос отправлен','Запитання надіслано');
	}
}
if (!empty($_GET['del']) && ($own || is_moder())) ask_del((int)$_GET['del'], $id);

$title = $arr_user['name'].' '.$arr_user['surname'].' :: '.lang('Спроси меня','Запитай мене');
require_once '../incfiles/head.php';
user_access_page($arr_user);

$all = db_count("`ask_msg` WHERE `ask_id` = '".$id."' AND `new` = 0");
echo '<div class="title"><div class="right">'.$all.'</div>'.user_link($arr_user).' '.icon('caret-right').' '.lang('Спроси меня','Запитай мене').'</div>';
if ($own) echo tabs(array('/ask/?id='.$id => lang('Ответы','Відповіді'), '/ask/ask.php' => lang('Новые вопросы','Нові запитання').($arr_ask['count_new'] > 0 ? ' <b>'.$arr_ask['count_new'].'</b>' : '')), '/ask/?id='.$id);
echo err($err).ok($ok);
if ($can) echo '<div class="block2"><form class="js_form" action="'.URL.'/ask/?id='.$id.'" method="post">
	<textarea id="textarea" name="ask" class="input" rows="2" maxlength="500" placeholder="'.lang('Ваш вопрос','Ваше запитання').'" required></textarea>
	'.($arr_ask['access'] == 2 ? '' : '<label class="check_row"><input type="checkbox" name="anonim" value="1" checked/> '.lang('Анонимно','Анонімно').'</label>').'
	<input class="button2" type="submit" value="'.lang('Спросить','Запитати').'"/></form></div>';

echo '<div id="content_comm">';
if ($all == 0) echo empty_block(lang('Ответов пока нет','Відповідей поки немає'), 'question');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT * FROM `ask_msg` WHERE `ask_id` = '".$id."' AND `new` = 0 ORDER BY `time` DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc())
{
	$menu = $own || is_moder() ? '<a href="'.URL.'/ask/?id='.$id.'&p='.$p.'&del='.$arr['id'].'" onclick="Form.delPost(this.href); return false">'.icon('trash').lang('Удалить','Видалити').'</a>' : '';
	echo '<div class="block">'.drop_menu($menu).($arr['anonim'] == 1 ? '<b>'.lang('Аноним','Анонім').'</b>' : user_name($arr['user_id'])).'<br/>'.vtime($arr['time']).'<div class="quote">'.smiles($arr['text']).'</div><div class="post_text">'.links(smiles($arr['re_text'])).'</div></div>';
}
navi($p, $cp, URL.'/ask/?id='.$id.'&');
echo '</div>';

require_once '../incfiles/foot.php';
