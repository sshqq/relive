<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) // Діалог
{
	if ($user_id == $id) go(URL.'/mail/');
	$arr_mail_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
	if (!$arr_mail_user) go(URL.'/mail/');
	$location = 'dialog';

	// Без JavaScript форма працює звичайним способом
	if (isset($_POST['text']))
	{
		$err = mail_send($arr_mail_user, $_POST['text'], upload_files('file'));
		if (!$err) go(URL.'/mail/?id='.$id);
	}
	$arr_dialog = mail_dialog_get($id);
	if (!empty($_GET['del']))
	{
		$arr = db_row("SELECT * FROM ".mail_where($id)." AND `id` = '".(int)$_GET['del']."' LIMIT 1");
		if ($arr) mail_delete($arr, $arr_dialog['dir'] ?? '');
		go(URL.'/mail/?id='.$id);
	}

	$rows = $mysqli->query("SELECT * FROM ".mail_where($id)." ORDER BY `id` DESC LIMIT 31")->fetch_all(MYSQLI_ASSOC);
	mail_read($id);

	$title = lang('Диалог с','Діалог з').' '.$arr_mail_user['name'].' '.$arr_mail_user['surname'];
	require_once '../incfiles/head.php';

	echo '<div class="title mail_head">'.drop_menu('<a href="'.URL.'/?id='.$id.'" onclick="Page.Go(this.href); return false">'.icon('user').lang('Открыть страницу','Відкрити сторінку').'</a><a href="'.URL.'/mail/del.php?id='.$id.'" onclick="Page.Go(this.href); return false">'.icon('trash').lang('Удалить диалог','Видалити діалог').'</a>').'
	<a class="title_a_img" href="'.URL.'/mail/" title="'.lang('Все диалоги','Усі діалоги').'" onclick="Page.Go(this.href); return false">'.icon('arrow-left').'</a>
	'.user_name($id).'<br/><span class="time" id="mail_visit">'.mail_visit_text($arr_mail_user).'</span></div>';

	$more = count($rows) > 30;
	$rows = array_reverse(array_slice($rows, 0, 30));
	echo '<div id="dialog" data-id="'.$id.'">';
	if ($more) echo '<a class="mail_more" href="#" onclick="Mail.Old(); return false">'.lang('Показать предыдущие','Показати попередні').'</a>';
	echo '<div id="dialog_list">';
	foreach ($rows as $arr) echo mail_row($arr);
	echo '</div></div><div id="mail_typing" class="time">'.icon('pencil-simple').' '.$arr_mail_user['name'].' '.lang('пишет...','пише...').'</div>
	<div id="mail_err">'.err($err).'</div>';

	if ($arr_mail_user['ban'] == 1) echo err(lang('Страница пользователя заблокирована администрацией сайта.','Сторінка користувача заблокована адміністрацією сайту.'));
	else if (!can_write_mail($arr_mail_user)) echo err($arr_mail_user['name'].' '.($arr_mail_user['sex'] == 2 ? lang('ограничила','обмежила') : lang('ограничил','обмежив')).' доступ '.lang('к своей почте: только для друзей.','до своєї пошти: тільки для друзів.'));
	else echo '<form id="mail_form" class="mail_form" method="post" action="'.URL.'/mail/?id='.$id.'" enctype="multipart/form-data">
	<div id="mail_files"></div>
	<div class="mail_row">
	<label class="button3" title="'.lang('Прикрепить файл','Прикріпити файл').'">'.icon('paperclip').'<input type="file" name="file[]" multiple hidden/></label>
	<a class="button3" href="'.URL.'/ajax/smiles.php" title="'.lang('Смайлы','Смайли').'" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a>
	<textarea id="textarea" class="input" name="text" rows="1" maxlength="10000" placeholder="'.lang('Сообщение','Повідомлення').'"></textarea>
	<button class="button2" type="submit" title="'.lang('Отправить','Надіслати').'">'.icon('paper-plane-right').'</button>
	</div></form><div id="form_content"></div>';
	echo '<script>Mail.Start('.$id.');</script>';
}
else // Діалоги
{
	$title = lang('Мои сообщения','Мої повідомлення');

	if (!empty($_POST['del']))
	{
		$del = (int)$_POST['del'];
		$arr_dialog = mail_dialog_get($del);
		if ($arr_dialog)
		{
			foreach ($mysqli->query("SELECT * FROM ".mail_where($del))->fetch_all(MYSQLI_ASSOC) as $arr) mail_delete($arr, $arr_dialog['dir']);
			$mysqli->query("UPDATE `mail_dialog` SET `del` = '".$user_id."', `np` = 0, `count` = 0 WHERE `id` = '".(int)$arr_dialog['id']."' LIMIT 1");
			$user['notifications_mail'] = db_count("`mail_msg` WHERE `for_id` = '".$user_id."' AND `np` = 1 AND `del` != '".$user_id."'");
			$mysqli->query("UPDATE `users` SET `notifications_mail` = '".$user['notifications_mail']."' WHERE `id` = '".$user_id."'");
		}
	}

	require_once '../incfiles/head.php';
	echo '<div class="title">'.$title.'</div>';

	$where = "`mail_dialog` WHERE `for_id` = '".$user_id."' AND `del` != '".$user_id."'";
	$all = db_count($where);
	if ($all == 0) echo empty_block(lang('Диалогов пока нет. Откройте страницу друга и нажмите "Написать".','Діалогів поки немає. Відкрийте сторінку друга та натисніть "Написати".'), 'envelope-simple');
	else
	{
		list($p, $cp, $start) = page_range($all, 15);
		$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC LIMIT ".$start.", 15");
		while ($arr = $res->fetch_assoc())
		{
			$from = user_get($arr['from_id']);
			$my = $arr['from'] == $user_id;
			echo '<a class="dialog_row'.($arr['count'] > 0 ? ' dialog_new' : '').'" href="'.URL.'/mail/?id='.$arr['from_id'].'" onclick="Page.Go(this.href); return false"><img src="'.user_ava_src($from).'" alt=""/>
			<span class="dialog_text"><b>'.$from['name'].' '.$from['surname'].'</b> '.user_online($from).'<br/><span class="dialog_last">'.($my ? '<span class="time">Ви:</span> ' : '').(no_tags($arr['text']) !== '' ? smiles(strip_tags($arr['text'])) : icon('paperclip').' '.lang('Вложение','Вкладення')).'</span></span>
			<span class="dialog_info">'.vtime($arr['time']).'<br/>'.($arr['count'] > 0 ? '<b class="count">'.$arr['count'].'</b>' : ($my ? '<span class="time">'.icon($arr['np'] ? 'check' : 'checks').'</span>' : '')).'</span></a>';
		}
		navi($p, $cp, URL.'/mail/?');
	}
}

require_once '../incfiles/foot.php';
