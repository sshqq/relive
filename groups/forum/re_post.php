<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$arr_post = db_row("SELECT * FROM `groups_forum_post` WHERE `id` = '".(int)($_GET['id'] ?? 0)."' LIMIT 1");
if (!$arr_post) go(URL.'/');
list($arr_theme, $arr_group) = forum_theme($arr_post['tid']);
$link = '/groups/forum/theme.php?id='.$arr_theme['id'];
if (!forum_can_reply($arr_group, $arr_theme)) go(URL.$link);

$title = lang('Ответить','Відповісти');
require_once '../../incfiles/head.php';
echo title_back($link, $arr_theme['title']).'<div class="block">'.user_name($arr_post['user_id']).'<br/>'.vtime($arr_post['time']).'<div class="post_text">'.links(smiles($arr_post['text'])).'</div></div>
	<div class="block2"><form class="js_form" action="'.URL.$link.'" method="post">
	<textarea id="textarea" class="input" name="post" rows="4" maxlength="1000" required></textarea>
	<input type="hidden" name="re_id" value="'.$arr_post['id'].'"/>
	<div class="form_panel"><input class="button2" type="submit" value="'.$title.'"/>
	<a class="button3" href="'.URL.'/ajax/smiles.php" title="'.lang('Смайлы','Смайли').'" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a></div>
	</form></div><div id="form_content"></div>';

require_once '../../incfiles/foot.php';
