<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$all = db_count("`groups` WHERE `user_id` = '".$user_id."'");
$limit = is_admin() ? 1000 : 3;
if (isset($_POST['name']))
{
	$name = text_limit(check($_POST['name']), 200);
	$type = ($_POST['type'] ?? '') == 1 ? 1 : 0;
	if ($name === '') $err = lang('Укажите название сообщества.','Вкажіть назву спільноти.');
	else if ($all >= $limit) $err = lang('Можно создать не более трех сообществ.','Можна створити не більше трьох спільнот.');
	else
	{
		$mysqli->query("INSERT INTO `groups` SET `user_id` = '".$user_id."', `name` = '".$name."', `type` = '".$type."', `access_new_users` = '".$type."', `admins` = '|".$user_id."|', `moders` = '', `users` = '', `new_users` = '', `blacklist` = '', `banlist` = '', `time` = '".time()."'");
		$new = (int)$mysqli->insert_id;
		group_user_add(group_get($new), $user_id);
		go(URL.'/groups/?id='.$new);
	}
}

$title = lang('Управление сообществами','Керування спільнотами');
require_once '../incfiles/head.php';

echo '<div class="title">'.user_link($user).' '.icon('caret-right').' '.lang('Сообщества','Спільноти').'</div>'.tabs(array(
	'/groups/my.php?id='.$user_id => lang('Мои','Мої').' <b>'.$user['count_groups'].'</b>',
	'/groups/admin.php' => lang('Управление','Керування'),
	'/groups/my.php?act=invites' => lang('Приглашения','Запрошення'),
	'/groups/all_groups.php' => lang('Найти','Знайти')), '/groups/admin.php').err($err);

if ($all < $limit) echo '<div class="title">'.lang('Создать сообщество','Створити спільноту').'</div><div class="block">
	<form class="js_form" method="post" action="'.URL.'/groups/admin.php">
	<label>'.lang('Название','Назва').'<input class="input" type="text" name="name" maxlength="200" required/></label>
	<label>'.lang('Доступ','Доступ').'<select class="input" name="type">'.options(group_types(), 0).'</select></label>
	<input class="button2" type="submit" value="'.lang('Создать','Створити').'"/>
	</form></div>';

// Власні спільноти та ті, де користувач входить до адміністрації
$where = "`groups` WHERE `user_id` = '".$user_id."' OR `admins` LIKE '%|".$user_id."|%' OR `moders` LIKE '%|".$user_id."|%'";
$count = db_count($where);
echo '<div class="title">'.lang('Вы управляете','Ви керуєте').'</div>';
if ($count == 0) echo empty_block(lang('Вы пока не управляете сообществами','Ви поки не керуєте спільнотами'), 'users-three');
list($p, $cp, $start) = page_range($count, 10);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc()) echo '<div class="block">'.group_name($arr['id']).' <span class="label">'.group_role_name(group_role($arr)).'</span></div>';
navi($p, $cp, URL.'/groups/admin.php?');

require_once '../incfiles/foot.php';
