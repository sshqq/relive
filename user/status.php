<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

if (isset($_POST['status']))
{
	$mysqli->query("UPDATE `users` SET `status` = '".text_limit(check($_POST['status']), 500)."' WHERE `id` = '".$user_id."' LIMIT 1");
	go(URL.'/?id='.$user_id);
}

$title = lang('Изменить статус','Змінити статус');
if (!$window) require_once '../incfiles/head.php';
echo '<div class="title">'.($window ? '<a class="right" href="#" title="'.lang('Закрыть','Закрити').'" onclick="Window.Close(); return false">'.icon('x').'</a>' : '').$title.'</div><div class="block">
	<form action="'.URL.'/user/status.php" method="post">
	<input class="input" name="status" type="text" maxlength="500" value="'.$user['status'].'" placeholder="'.lang('Что у Вас нового?','Що у Вас нового?').'"/>
	<input type="submit" class="button2" value="'.lang('Сохранить','Зберегти').'"/>
	</form></div>';
if (!$window) require_once '../incfiles/foot.php';
