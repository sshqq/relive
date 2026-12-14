<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
list($arr_theme, $arr_group) = forum_theme($id);
$role = group_role($arr_group);
$can = forum_can_reply($arr_group, $arr_theme);

// Закрити або закріпити тему можуть модератори та адміністрація
if ($role > 0 && isset($_GET['type'])) {db_exec("UPDATE `groups_forum` SET `type` = ? WHERE `id` = ?", array($_GET['type'] == 'close' ? 1 : 0, $id)); go(URL.'/groups/forum/theme.php?id='.$id);}
if ($role > 0 && !empty($_GET['fix'])) {db_exec("UPDATE `groups_forum` SET `fix` = ? WHERE `id` = ?", array($_GET['fix'] == 1 ? 1 : 0, $id)); go(URL.'/groups/forum/theme.php?id='.$id);}

if (!empty($_GET['del_post']))
{
	$arr = db_row("SELECT * FROM `groups_forum_post` WHERE `id` = '".(int)$_GET['del_post']."' AND `tid` = '".$id."' LIMIT 1");
	if ($arr && !empty($user_id) && ($user_id == $arr['user_id'] || $role > 0 || is_moder())) db_exec("DELETE FROM `groups_forum_post` WHERE `id` = ?", array($arr['id']));
}
if (!empty($_POST['post']) && $can)
{
	$text = text_limit(check($_POST['post']), 1000);
	$arr_re = db_row("SELECT * FROM `groups_forum_post` WHERE `id` = '".(int)($_POST['re_id'] ?? 0)."' AND `tid` = '".$id."' LIMIT 1");
	if (is_flood('groups_forum_post')) $err = lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.');
	else if ($text !== '')
	{
		$mysqli->query("INSERT INTO `groups_forum_post` SET `tid` = '".$id."', `user_id` = '".$user_id."', `text` = '".$text."', `quote` = '".esc($arr_re['text'] ?? '')."', `quote_id` = '".(int)($arr_re['user_id'] ?? 0)."', `post_id` = '".(int)($arr_re['id'] ?? 0)."', `time` = '".time()."'");
		db_exec("UPDATE `groups_forum` SET `upuser` = ?, `uptime` = ? WHERE `id` = ?", array($user_id, time(), $id));
		if ($arr_re) notify($arr_re['user_id'], 'group_forum', 're_post', $id);
		if ($arr_theme['from_group'] == 0 && $arr_theme['user_id'] != ($arr_re['user_id'] ?? 0)) notify($arr_theme['user_id'], 'group_forum', 'post', $id);
		$_GET['p'] = 1000000;
	}
}

$title = $arr_theme['title'].' :: '.$arr_group['name'];
require_once '../../incfiles/head.php';
group_access($arr_group);

$link = '/groups/forum/theme.php?id='.$id;
$menu = '';
if (forum_theme_can_edit($arr_theme, $arr_group)) $menu .= a('/groups/forum/edit_theme.php?id='.$id, icon('pencil-simple').lang('Редактировать','Редагувати'));
if ($role > 0) $menu .= a($link.'&fix='.($arr_theme['fix'] == 1 ? 2 : 1), icon($arr_theme['fix'] == 1 ? 'push-pin-slash' : 'push-pin').($arr_theme['fix'] == 1 ? lang('Открепить','Відкріпити') : lang('Закрепить','Закріпити')))
	.a($link.'&type='.($arr_theme['type'] == 1 ? 'open' : 'close'), icon($arr_theme['type'] == 1 ? 'lock-simple-open' : 'lock-simple').($arr_theme['type'] == 1 ? lang('Открыть','Відкрити') : lang('Закрыть','Закрити')));

echo title_back('/groups/forum/?id='.$arr_group['id'], $arr_theme['title']);
if ($arr_theme['type'] == 1) echo '<div class="note">'.icon('lock-simple').' '.lang('Тема закрыта для обсуждения','Тему закрито для обговорення').'</div>';
echo '<div class="block">'.drop_menu($menu).($arr_theme['from_group'] > 0 ? group_name($arr_theme['group_id'], 1) : user_name($arr_theme['user_id'])).'<br/>'.vtime($arr_theme['time']).'<div class="clear"></div>
	<div class="post_text">'.links(smiles(($_GET['text'] ?? '') == 'full' ? $arr_theme['text'] : cut($arr_theme['text'], URL.$link.'&text=full', 1000))).'</div>'
	.post_attach('group_wall', array('id' => 0, 'no_page' => 1, 'wall_id' => $arr_theme['group_id'], 'video' => '') + $arr_theme).'</div>';

$all = db_count("`groups_forum_post` WHERE `tid` = '".$id."'");
if ($all != $arr_theme['cpost']) db_exec("UPDATE `groups_forum` SET `cpost` = ? WHERE `id` = ?", array($all, $id));
list($p, $cp, $start) = page_range($all, 10);
if (($_GET['p'] ?? 0) == 1000000) {$p = $cp; $start = ($cp - 1) * 10;}

echo '<div id="content_comm"><div class="title"><div class="right">'.$all.'</div>'.lang('Ответы','Відповіді').'</div>'.err($err);
if ($all == 0) echo empty_block(lang('Ответов пока нет','Відповідей поки немає'), 'chat-circle');
$res = $mysqli->query("SELECT * FROM `groups_forum_post` WHERE `tid` = '".$id."' ORDER BY `time` ASC, `id` ASC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc())
{
	$own = !empty($user_id) && $user_id == $arr['user_id'];
	$menu = '';
	if ($own && $can) $menu .= a('/groups/forum/edit_post.php?id='.$arr['id'], icon('pencil-simple').lang('Редактировать','Редагувати'));
	if ($own || $role > 0 || is_moder()) $menu .= '<a href="'.URL.$link.'&p='.$p.'&del_post='.$arr['id'].'" onclick="Form.delPost(this.href); return false">'.icon('trash').lang('Удалить','Видалити').'</a>';
	if (!$own && $role > group_role($arr_group, $arr['user_id'])) $menu .= a('/groups/adm/ban.php?id='.$arr_group['id'].'&ban_id='.$arr['user_id'], icon('prohibit').lang('Заблокировать','Заблокувати'));
	echo '<div class="block comm">'.drop_menu($menu).user_name($arr['user_id']).'<br/>'.vtime($arr['time']).'<div class="clear"></div>'
		.(!empty($arr['quote_id']) ? '<div class="quote"><b>'.user_name3($arr['quote_id']).':</b> '.smiles(text_limit($arr['quote'], 300)).'</div>' : '').'<div class="post_text">'.links(smiles($arr['text'])).'</div>';
	if ($can && !$own) echo '<a class="link_re_comm" href="'.URL.'/groups/forum/re_post.php?id='.$arr['id'].'" onclick="Page.Go(this.href); return false">'.icon('arrow-bend-up-left').' '.lang('Ответить','Відповісти').'</a>';
	echo '</div>';
}
navi($p, $cp, URL.$link.'&');
echo '</div>';

if ($can) echo '<div class="block2"><form class="js_form" data-load="#content_comm" method="post" action="'.URL.$link.'">
	<textarea id="textarea" class="input" name="post" rows="3" maxlength="1000" placeholder="'.lang('Ваш ответ','Ваша відповідь').'"></textarea>
	<div class="form_panel"><input class="button2" type="submit" value="'.lang('Отправить','Надіслати').'"/>
	<a class="button3" href="'.URL.'/ajax/smiles.php" title="'.lang('Смайлы','Смайли').'" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a></div>
	</form></div><div id="form_content"></div>';

require_once '../../incfiles/foot.php';
