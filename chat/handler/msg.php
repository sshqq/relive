<?php

if (isset($_POST['msg']))
{
	$msg = text_limit(check($_POST['msg']), 900);
	if ($msg === '') $err = lang('Напишите сообщение.','Напишіть повідомлення.');
	else if (is_flood('chat')) $err = lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.');
	else
	{
		$for_id = 0;
		$reuser = (int)($_POST['reuser'] ?? 0);
		if ($reuser && $reuser != $user_id && db_count("`users` WHERE `id` = '".$reuser."'"))
		{
			$for_id = $reuser;
			$msg = esc(user_get($for_id)['name']).', '.$msg;
		}
		$mysqli->query("INSERT INTO `chat` SET `user_id` = '".$user_id."', `for_id` = '".$for_id."', `msg` = '".$msg."', `time` = '".time()."'");
		if ($for_id) notify($for_id, 'chat', 're', $user_id);
	}
}
else if (is_moder() && !empty($_GET['del']))
{
	$mysqli->query("DELETE FROM `chat` WHERE `id` = '".(int)$_GET['del']."' LIMIT 1");
	admin_log('chat_del', (int)$_GET['del']);
}
