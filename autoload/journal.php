<?php

/*
 * Текст сповіщення. $type: list - у журналі, notifications - спливаючий блок.
 */
function notifications_journal($arr, $type = 'list') {
	$w = $arr['sex'] == 2;
	$link = function ($url, $text) { return '<a href="'.URL.'/'.$url.'" onclick="Page.Go(this.href); return false">'.$text.'</a>'; };
	// Дієслово відповідного роду двома мовами
	$v = function ($ru_m, $ru_f, $ua_m, $ua_f) use ($w) { return $w ? lang($ru_f, $ua_f) : lang($ru_m, $ua_m); };

	$id = (int)$arr['refid'];
	$mod = $arr['mod'];
	$act = $arr['type'];
	$text = '';
	$ico = 'bell';

	// Матеріал: "Вашу фотографію", посилання на перегляд
	$names = array(
		'avatar'     => lang('Вашу аватарку','Вашу аватарку'),
		'photo'      => lang('Вашу фотографию','Вашу фотографію'),
		'video'      => lang('Вашу видеозапись','Ваш відеозапис'),
		'wall'       => lang('Вашу запись на стене','Ваш запис на стіні'),
		'group_wall' => lang('Вашу запись на стене сообщества','Ваш запис на стіні спільноти'),
	);

	if (isset($names[$mod]) && in_array($act, array('like', 'comm', 're_comm', 'repost')))
	{
		$info = item_mods()[$mod];
		if ($act == 'like')
		{
			$reaction = db_row("SELECT `type` FROM `reactions` WHERE `mod` = '".$mod."' AND `item_id` = '".$id."' AND `user_id` = '".(int)$arr['from_id']."' LIMIT 1");
			$ico = reaction_types()[$reaction['type'] ?? 'like'][0] ?? 'heart';
			$text = $v('оценил','оценила','оцінив','оцінила').' '.$link($info['path'].'/show_like.php?id='.$id, $names[$mod]);
		}
		else if ($act == 'comm') {$ico = 'chat-circle'; $text = $v('прокомментировал','прокомментировала','прокоментував','прокоментувала').' '.$link($info['view'].$id, $names[$mod]);}
		else if ($act == 're_comm') {$ico = 'arrow-bend-up-left'; $text = $v('ответил','ответила','відповів','відповіла').' на '.$link($info['view'].$id, lang('Ваш комментарий','Ваш коментар'));}
		else {$ico = 'share-fat'; $text = $v('поделился','поделилась','поділився','поділилася').' '.$link($info['path'].'/show_repost.php?id='.$id, $mod == 'wall' ? lang('Вашей записью на стене','Вашим записом на стіні') : lang('Вашей записью на стене сообщества','Вашим записом на стіні спільноти'));}
	}
	else if ($mod == 'wall' && $act == 'post') {$ico = 'note-pencil'; $text = $v('добавил запись','добавила запись','додав запис','додала запис').' '.$link('?id='.$id, lang('на Вашу стену','на Вашу стіну'));}
	else if ($mod == 'group_wall' && $act == 'moder') {$ico = 'check-circle'; $text = lang('Предложенная Вами запись опубликована:','Запропонований Вами запис опубліковано:').' '.$link('groups/wall/post.php?id='.$id, lang('посмотреть','переглянути'));}
	else if ($mod == 'friends' && $act == 'add_friend') {$ico = 'user-check'; $text = $v('принял Ваше предложение дружбы','приняла Ваше предложение дружбы','прийняв Вашу пропозицію дружби','прийняла Вашу пропозицію дружби');}
	else if ($mod == 'friends') {$ico = 'user-plus'; $text = $link('friends/z_in.php', $v('предлагает дружбу','предлагает дружбу','пропонує дружбу','пропонує дружбу'));}
	else if ($mod == 'ask' && $act == 'ask') {$ico = 'question'; $text = lang('Новый вопрос:','Нове запитання:').' '.$link('ask/ask.php', lang('Спроси меня','Запитай мене'));}
	else if ($mod == 'ask') {$ico = 'question'; $text = $v('ответил на','ответила на','відповів на','відповіла на').' '.$link('ask/?id='.$arr['from_id'], lang('Ваш вопрос','Ваше запитання'));}
	else if ($mod == 'group_forum')
	{
		$ico = 'chats';
		if ($act == 're_post') $text = $v('ответил на Ваш пост в','ответила на Ваш пост в','відповів на Ваш допис у','відповіла на Ваш допис у');
		else $text = $v('оставил сообщение в Вашей','оставила сообщение в Вашей','залишив повідомлення у Вашій','залишила повідомлення у Вашій');
		$text .= ' '.$link('groups/forum/theme.php?id='.$id, lang('теме','темі'));
	}
	else if ($mod == 'group' && $act == 'invite') {$ico = 'users-three'; $text = $v('пригласил Вас в сообщество','пригласила Вас в сообщество','запросив Вас до спільноти','запросила Вас до спільноти').' '.group_name2($id).'. '.$link('groups/my.php?act=invites', lang('Открыть приглашения','Відкрити запрошення'));}
	else if ($mod == 'group' && $act == 'accept') {$ico = 'users-three'; $text = lang('Вас приняли в сообщество','Вас прийнято до спільноти').' '.group_name2($id);}
	else if ($mod == 'group' && $act == 'role') {$ico = 'shield-check'; $text = $v('изменил Вашу роль в сообществе','изменила Вашу роль в сообществе','змінив Вашу роль у спільноті','змінила Вашу роль у спільноті').' '.group_name2($id);}
	else if ($mod == 'chat') {$ico = 'chats-circle'; $text = lang('сообщение в','повідомлення у').' '.$link('chat/', lang('Мини-чате','Міні-чаті'));}
	else if ($mod == 'gifts') {$ico = 'gift'; $text = $v('сделал Вам','сделала Вам','зробив Вам','зробила Вам').' '.$link('gifts/my.php?id='.$arr['for_id'], lang('подарок','подарунок'));}

	if ($mod == 'ask' && $act == 'ask') $who = '';
	else if ($mod == 'gifts' && $act == 2) $who = '<b>'.lang('Аноним','Анонім').'</b>';
	else if ($mod == 'group_wall' && $act == 'moder') $who = group_name($arr['from_id'], 1);
	else $who = user_name($arr['from_id']);

	$html = $type == 'list' ? '<div class="block journal'.($arr['new'] == 1 ? ' journal_new' : '').'"><div class="right">'.icon($ico, 'icon_big').'</div>' : '<div class="block_notification"><a class="right" href="#" title="'.lang('Закрыть','Закрити').'" onclick="Notifications.Close(this); return false">'.icon('x').'</a>';
	return $html.$who.'<div class="journal_text">'.$text.($type == 'list' ? ' '.vtime($arr['time']) : '').'</div></div>';
}
