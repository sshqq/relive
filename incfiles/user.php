<?php

	$stop = false;
	if ($system['dostup'] == 2 && empty($user_id)) $stop = true;
	else if ($system['dostup'] == 3 && !is_moder()) $stop = true;
	else if ($system['dostup'] == 4 && !is_admin()) $stop = true;
	// Форми входу залишаються доступними, інакше адміністратор не зможе зайти на закритий сайт
	if (in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), array('login.php', 'restore.php', 'lang.php')) && empty($user_id)) $stop = false;

	if ($stop == true) simple_page('Технічні роботи!', 'Сайт тимчасово недоступний!'.(empty($user_id) ? '<br/><br/><a href="/login.php">Увійти</a>' : ''), 503);
	if ($user['ban'] == 1 && basename($_SERVER['SCRIPT_NAME'] ?? '') != 'exit.php') simple_page('Бан!', 'Ваша сторінка заблокована адміністрацією сайту!'.(!empty($user['ban_text']) ? '<br/>Причина: <b>'.$user['ban_text'].'</b>' : '').'<br/><br/><a href="/exit.php">Вийти</a>', 403);

	// Прибирання застарілих даних - приблизно раз на 20 запитів
	if (mt_rand(1, 20) == 1)
	{
		$mysqli->query("UPDATE `users` SET `online` = '0' WHERE `visit` < '".(time() - 600)."' AND `online` = '1'");

		// Строк блокування у групі минув: прибираємо і запис, і користувача зі списку
		$res_bans = $mysqli->query("SELECT * FROM `groups_ban` WHERE `do` < '".time()."'");
		while ($arr_old_ban = $res_bans->fetch_assoc())
		{
			db_exec("UPDATE `groups` SET `banlist` = REPLACE(`banlist`, ?, '') WHERE `id` = ?", array('|'.$arr_old_ban['ban_id'].'|', $arr_old_ban['group_id']));
			db_exec("DELETE FROM `groups_ban` WHERE `id` = ?", array($arr_old_ban['id']));
		}
	}
