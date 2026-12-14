<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(1);
$id = (int)$arr_group['id'];
$link = '/groups/adm/ban.php?id='.$id;

$ban_id = (int)($_GET['ban_id'] ?? 0);
$my = is_admin() ? 3 : group_role($arr_group);
if (!$ban_id || $ban_id == $user_id || !user_get($ban_id)['id'] || group_role($arr_group, $ban_id) >= $my || in_array($ban_id, id_list($arr_group['banlist']))) go(URL.'/groups/adm/banlist.php?id='.$id);

$terms = array(1 => array('1 '.lang('час','година'), 3600), array('6 '.lang('часов','годин'), 21600), array('24 '.lang('часа','години'), 86400), array('1 '.lang('неделя','тиждень'), 604800), array('2 '.lang('недели','тижні'), 1209600), array('4 '.lang('недели','тижні'), 2419200));
if (!empty($_POST['do']))
{
	$time = time() + ($terms[(int)$_POST['do']] ?? $terms[1])[1];
	$mysqli->query("INSERT INTO `groups_ban` SET `group_id` = '".$id."', `ban_id` = '".$ban_id."', `text` = '".text_limit(check($_POST['text'] ?? ''), 1000)."', `do` = '".$time."', `time` = '".time()."'");
	db_exec("UPDATE `groups` SET `banlist` = ?, `moders` = ?, `admins` = ? WHERE `id` = ?", array(list_add($arr_group['banlist'], $ban_id), list_del($arr_group['moders'], $ban_id), list_del($arr_group['admins'], $ban_id), $id));
	go(URL.'/groups/adm/banlist.php?id='.$id);
}

$title = lang('Блокировка участника','Блокування учасника');
require_once '../../incfiles/head.php';
group_adm_head($arr_group, $title);
echo err($err).ok($ok ?? '');

echo '<form class="js_form block form_page" data-go="'.URL.'/groups/adm/banlist.php?id='.$id.'" method="post" action="'.URL.$link.'&ban_id='.$ban_id.'">
	<p>'.user_name($ban_id).'</p>
	<label>'.lang('Срок','Строк').'<select class="input" name="do">'.options(array_map(function ($v) { return $v[0]; }, $terms), 3).'</select></label>
	<label>'.lang('Причина','Причина').'<input class="input" type="text" name="text" maxlength="1000"/></label>
	<input class="button2" id="bg_red" type="submit" value="'.lang('Заблокировать','Заблокувати').'"/>
	</form>';

require_once '../../incfiles/foot.php';
