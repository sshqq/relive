<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$id = (int)($_GET['id'] ?? 0);
$arr_post = db_row("SELECT * FROM `groups_forum_post` WHERE `id` = '".$id."' AND `user_id` = '".$user_id."' LIMIT 1");
if (!$arr_post) go(URL.'/');
list($arr_theme, $arr_group) = forum_theme($arr_post['tid']);
$link = '/groups/forum/theme.php?id='.$arr_theme['id'];
if (!forum_can_reply($arr_group, $arr_theme)) go(URL.$link);

$text = text_limit(check($_POST['text'] ?? ''), 1000);
if ($text !== '') {$mysqli->query("UPDATE `groups_forum_post` SET `text` = '".$text."' WHERE `id` = '".$id."' LIMIT 1"); go(URL.$link);}

$title = lang('Редактирование сообщения','Редагування повідомлення');
require_once '../../incfiles/head.php';
echo title_back($link, $title).'<div class="block2"><form class="js_form" method="post" action="'.URL.'/groups/forum/edit_post.php?id='.$id.'">
	<textarea id="textarea" class="input" name="text" rows="5" maxlength="1000" required>'.no_tags($arr_post['text']).'</textarea>
	<input class="button2" type="submit" value="'.lang('Сохранить','Зберегти').'"/></form></div>';

require_once '../../incfiles/foot.php';
