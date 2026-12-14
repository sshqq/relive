<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');
if ($arr_group['access_forum'] == 2) go(URL.'/groups/?id='.$id);

if (isset($_POST['title']) && forum_can_create($arr_group) && group_can_view($arr_group))
{
	$name = text_limit(check($_POST['title']), 200);
	$text = text_limit(check($_POST['text'] ?? ''), 10000);
	if ($name === '' || $text === '') $err = lang('Укажите название и текст темы.','Вкажіть назву і текст теми.');
	else if (is_flood('groups_forum')) $err = lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.');
	else
	{
		$from_group = group_role($arr_group) >= 2 ? 1 : 0;
		$c = wall_cache_take(0);
		$mysqli->query("INSERT INTO `groups_forum` SET `user_id` = '".$user_id."', `from_group` = '".$from_group."', `group_id` = '".$id."', `title` = '".$name."', `text` = '".$text."', `photos` = '".esc($c['photos'])."', `audio` = '".esc($c['audio'])."', `uptime` = '".time()."', `time` = '".time()."'");
		$theme = (int)$mysqli->insert_id;
		if ($from_group) attach_to_group($c['photos'], '', $user_id, $id);
		$mysqli->query("UPDATE `groups` SET `count_forum` = '".db_count("`groups_forum` WHERE `group_id` = '".$id."'")."' WHERE `id` = '".$id."'");
		go(URL.'/groups/forum/theme.php?id='.$theme);
	}
}

$title = $arr_group['name'].' :: '.lang('Обсуждения','Обговорення');
require_once '../../incfiles/head.php';
group_access($arr_group);

$all = db_count("`groups_forum` WHERE `group_id` = '".$id."'");
echo title_back('/groups/?id='.$id, $arr_group['name'].' '.icon('caret-right').' '.lang('Обсуждения','Обговорення'), $all).err($err);
if (forum_can_create($arr_group)) echo '<div class="block">'.a('/groups/forum/new.php?id='.$id, icon('plus').lang('Новая тема','Нова тема'), 'class="button2"').'</div>';
if ($all == 0) echo empty_block(lang('Обсуждений пока нет','Обговорень поки немає'), 'chats');
list($p, $cp, $start) = page_range($all, 15);
$res = $mysqli->query("SELECT * FROM `groups_forum` WHERE `group_id` = '".$id."' ORDER BY `fix` DESC, `uptime` DESC LIMIT ".$start.", 15");
while ($arr = $res->fetch_assoc())
{
	echo '<div class="block"><div class="right time">'.icon('chat-circle').' '.$arr['cpost'].'</div>'.icon($arr['type'] == 1 ? 'lock-simple' : ($arr['fix'] == 1 ? 'push-pin' : 'chats')).' '.a('/groups/forum/theme.php?id='.$arr['id'], '<b>'.$arr['title'].'</b>').'<br/><span class="time">';
	echo $arr['cpost'] > 0 && $arr['upuser'] ? a('/groups/forum/theme.php?id='.$arr['id'].'&p='.ceil($arr['cpost'] / 10), user_name3($arr['upuser'])).', '.vtime($arr['uptime']) : vtime($arr['time']);
	echo '</span></div>';
}
navi($p, $cp, URL.'/groups/forum/?id='.$id.'&');

require_once '../../incfiles/foot.php';
