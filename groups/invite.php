<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');
// У закриту спільноту запрошує лише адміністрація
if (!group_member($arr_group) || group_banned($arr_group) || ($arr_group['type'] == 1 && group_role($arr_group) == 0)) go(URL.'/groups/?id='.$id);

$u = (int)($_GET['add'] ?? 0);
if ($u && is_friend($user_id, $u) && !group_member($arr_group, $u) && !in_array($u, id_list($arr_group['blacklist'])))
{
	$mysqli->query("INSERT IGNORE INTO `groups_invites` SET `group_id` = '".$id."', `from_id` = '".$user_id."', `for_id` = '".$u."', `time` = '".time()."'");
	if ($mysqli->affected_rows > 0) notify($u, 'group', 'invite', $id);
}
if (!empty($_GET['del'])) db_exec("DELETE FROM `groups_invites` WHERE `group_id` = ? AND `for_id` = ? AND `from_id` = ?", array($id, (int)$_GET['del'], $user_id));

$title = lang('Пригласить друзей','Запросити друзів');
require_once '../incfiles/head.php';
echo title_back('/groups/?id='.$id, $arr_group['name'].' '.icon('caret-right').' '.$title);

$invited = array_column($mysqli->query("SELECT `for_id` FROM `groups_invites` WHERE `group_id` = '".$id."'")->fetch_all(MYSQLI_ASSOC), 'for_id');
$where = "`friends` WHERE `user_id` = '".$user_id."' AND `friend_id` NOT IN (".id_list_sql($arr_group['users']).")";
$all = db_count($where);
if ($all == 0) echo empty_block(lang('Все Ваши друзья уже здесь','Усі Ваші друзі вже тут'), 'users');
list($p, $cp, $start) = page_range($all, 15);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC LIMIT ".$start.", 15");
while ($arr = $res->fetch_assoc())
{
	$f = (int)$arr['friend_id'];
	echo '<div class="block list_row">'.user_name($f).(in_array($f, $invited) ? a('/groups/invite.php?id='.$id.'&p='.$p.'&del='.$f, icon('x').lang('Отменить','Скасувати'), 'class="button2" id="bg_gray"') : a('/groups/invite.php?id='.$id.'&p='.$p.'&add='.$f, icon('user-plus').lang('Пригласить','Запросити'), 'class="button2"')).'</div>';
}
navi($p, $cp, URL.'/groups/invite.php?id='.$id.'&');

require_once '../incfiles/foot.php';
