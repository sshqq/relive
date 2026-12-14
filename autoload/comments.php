<?php

/*
 * Коментарі для записів, фото, аватарок і відео: одна реалізація замість п'яти копій.
 * Відповіді прив'язані до кореневого коментаря через parent_id. Старі коментарі з цитатою
 * (quote) без parent_id показуються як раніше.
 */

// Додавання, редагування, видалення, закріплення. Викликати до виводу коментарів
function comments_handle($mod, $arr_item) {
	global $mysqli, $user_id, $err;
	if (empty($user_id)) return;

	$info = item_mods()[$mod];
	$table = $info['comm'];
	$key = $info['key'];
	$item_id = (int)$arr_item['id'];

	if (!empty($_POST['comm']) || (!empty($_POST['re_comm']) && !empty($_POST['re_id'])))
	{
		if (!item_can_comment($mod, $arr_item)) {$err = lang('У Вас нет прав на комментирование.','У Вас немає прав на коментування.'); return;}
		if (is_flood($table)) {$err = lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.'); return;}

		$parent = 0; $quote = null; $quote_id = null;
		if (!empty($_POST['re_id']))
		{
			$arr_re = db_row("SELECT * FROM `".$table."` WHERE `id` = '".(int)$_POST['re_id']."' AND `".$key."` = '".$item_id."' LIMIT 1");
			if (!$arr_re) return;
			$parent = (int)($arr_re['parent_id'] ?: $arr_re['id']);
			$quote = $arr_re['text'];
			$quote_id = (int)$arr_re['user_id'];
		}
		$text = text_limit(check($_POST[$parent ? 're_comm' : 'comm']), 1000);
		if ($text === '') return;

		$mysqli->query("INSERT INTO `".$table."` SET `".$key."` = '".$item_id."', `user_id` = '".$user_id."', `text` = '".$text."', `quote` = '".esc($quote)."', `quote_id` = '".(int)$quote_id."', `parent_id` = '".$parent."', `time` = '".time()."'");
		$mysqli->query("UPDATE `".$info['table']."` SET `comm` = `comm` + 1 WHERE `id` = '".$item_id."'");

		$owner = $mod == 'group_wall' && $arr_item['from_group'] == 1 ? 0 : (int)$arr_item['user_id'];
		if ($owner && $owner != $quote_id) notify($owner, $mod, 'comm', $item_id);
		if ($quote_id) notify($quote_id, $mod, 're_comm', $item_id);
	}
	else if (!empty($_POST['edit_comm']) && !empty($_POST['edit_id']))
	{
		$arr = comment_get($mod, $item_id, $_POST['edit_id']);
		$text = text_limit(check($_POST['edit_comm']), 1000);
		if ($arr && $arr['user_id'] == $user_id && $text !== '' && item_can_comment($mod, $arr_item))
			$mysqli->query("UPDATE `".$table."` SET `text` = '".$text."', `edited` = '".time()."' WHERE `id` = '".$arr['id']."' LIMIT 1");
	}
	else if (!empty($_GET['del_comm']))
	{
		$arr = comment_get($mod, $item_id, $_GET['del_comm']);
		if ($arr && ($arr['user_id'] == $user_id || item_can_manage($mod, $arr_item))) comment_delete($mod, $arr);
	}
	else if (!empty($_GET['pin_comm']))
	{
		$arr = comment_get($mod, $item_id, $_GET['pin_comm']);
		if ($arr && empty($arr['parent_id']) && item_can_manage($mod, $arr_item))
		{
			// Закріпленим може бути лише один коментар
			$mysqli->query("UPDATE `".$table."` SET `pinned` = 0 WHERE `".$key."` = '".$item_id."' AND `id` != '".$arr['id']."'");
			$mysqli->query("UPDATE `".$table."` SET `pinned` = 1 - `pinned` WHERE `id` = '".$arr['id']."' LIMIT 1");
		}
	}
}

function comment_get($mod, $item_id, $id) {
	$info = item_mods()[$mod];
	return db_row("SELECT * FROM `".$info['comm']."` WHERE `id` = '".(int)$id."' AND `".$info['key']."` = '".(int)$item_id."' LIMIT 1");
}

// Видаляє коментар разом із відповідями та перераховує лічильник
function comment_delete($mod, $arr) {
	global $mysqli;
	$info = item_mods()[$mod];
	$item_id = (int)$arr[$info['key']];
	$mysqli->query("DELETE FROM `".$info['comm']."` WHERE `id` = '".(int)$arr['id']."' OR `parent_id` = '".(int)$arr['id']."'");
	$mysqli->query("UPDATE `".$info['table']."` SET `comm` = '".db_count("`".$info['comm']."` WHERE `".$info['key']."` = '".$item_id."'")."' WHERE `id` = '".$item_id."' LIMIT 1");
}

// Форма та список. $link - адреса сторінки матеріалу без "&" у кінці
function comments_show($mod, $arr_item, $link) {
	global $mysqli, $user_id, $err;
	$info = item_mods()[$mod];
	$id = (int)$arr_item['id'];
	$can = item_can_comment($mod, $arr_item);

	if ($can) echo '<div class="block2">
	<form class="js_form" data-load="#content_comm" method="post" action="'.$link.'">
	<textarea id="textarea" class="input" name="comm" rows="3" maxlength="1000" placeholder="'.lang('Написать комментарий','Написати коментар').'"></textarea>
	<div class="form_panel"><input class="button2" type="submit" value="'.lang('Отправить','Надіслати').'"/>
	<a class="button3" href="'.URL.'/ajax/smiles.php" title="'.lang('Смайлы','Смайли').'" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a></div>
	</form>
	</div>
	<div id="form_content"></div>';

	$all = db_count("`".$info['comm']."` WHERE `".$info['key']."` = '".$id."'");
	echo '<div id="content_comm"><div class="title"><div class="right">'.$all.'</div>'.lang('Комментарии','Коментарі').'</div>'.err($err);

	$roots = db_count("`".$info['comm']."` WHERE `".$info['key']."` = '".$id."' AND `parent_id` = 0");
	if ($roots == 0) echo empty_block($can ? lang('Комментариев пока нет. Будьте первыми!','Коментарів поки немає. Будьте першими!') : lang('Комментариев пока нет','Коментарів поки немає'), 'chat-circle');
	else
	{
		list($p, $cp, $start) = page_range($roots, 10);
		$rows = $mysqli->query("SELECT * FROM `".$info['comm']."` WHERE `".$info['key']."` = '".$id."' AND `parent_id` = 0 ORDER BY `pinned` DESC, `time` DESC, `id` DESC LIMIT ".$start.", 10")->fetch_all(MYSQLI_ASSOC);
		$replies = array();
		$res = $mysqli->query("SELECT * FROM `".$info['comm']."` WHERE `parent_id` IN (".implode(',', array_column($rows, 'id')).") ORDER BY `time` ASC, `id` ASC");
		while ($arr = $res->fetch_assoc()) $replies[$arr['parent_id']][] = $arr;

		$manage = item_can_manage($mod, $arr_item);
		$link_p = $link.(strpos($link, '?') === false ? '?' : '&');
		foreach ($rows as $arr)
		{
			comment_row($mod, $arr_item, $arr, $link_p.'p='.$p, $can, $manage);
			if (empty($replies[$arr['id']])) continue;
			echo '<div class="comm_replies">';
			foreach ($replies[$arr['id']] as $re) comment_row($mod, $arr_item, $re, $link_p.'p='.$p, $can, $manage);
			echo '</div>';
		}
		navi($p, $cp, $link_p);
	}
	echo '</div>';
}

function comment_row($mod, $arr_item, $arr, $link, $can, $manage) {
	global $user_id;
	$id = (int)$arr['id'];
	$own = !empty($user_id) && $user_id == $arr['user_id'];

	$menu = '';
	if ($own && $can) $menu .= '<a href="#" onclick="Form.Toggle(\'#edit_comm_'.$id.'\'); return false">'.icon('pencil-simple').lang('Редактировать','Редагувати').'</a>';
	if ($manage && empty($arr['parent_id'])) $menu .= '<a href="'.$link.'&pin_comm='.$id.'" onclick="Form.delPost(this.href); return false">'.icon($arr['pinned'] ? 'push-pin-slash' : 'push-pin').($arr['pinned'] ? lang('Открепить','Відкріпити') : lang('Закрепить','Закріпити')).'</a>';
	if ($own || $manage) $menu .= '<a href="'.$link.'&del_comm='.$id.'" onclick="Form.delPost(this.href); return false">'.icon('trash').lang('Удалить','Видалити').'</a>';
	if (!$own && !empty($user_id)) $menu .= report_link($mod.'_comm', $id);
	if ($mod == 'group_wall' && $manage && !$own) $menu .= '<a href="'.URL.'/groups/adm/ban.php?id='.$arr_item['wall_id'].'&ban_id='.$arr['user_id'].'" onclick="Page.Go(this.href); return false">'.icon('prohibit').lang('Заблокировать','Заблокувати').'</a>';

	echo '<div class="block comm" id="comm_'.$id.'">'.drop_menu($menu).user_name($arr['user_id']).'<br/>'.vtime($arr['time']);
	if ($arr['edited']) echo ' <span class="time">('.lang('изменено','змінено').')</span>';
	if ($arr['pinned']) echo ' <span class="label">'.icon('push-pin').' '.lang('Закреплено','Закріплено').'</span>';
	echo '<div class="clear"></div>';
	if (!empty($arr['quote_id'])) echo '<div class="quote"><b>'.user_name3($arr['quote_id']).':</b> '.smiles(text_limit($arr['quote'], 200)).'</div>';
	echo '<div class="post_text">'.links(smiles($arr['text'])).'</div>';

	if ($own && $can) echo '<form class="js_form display_none" id="edit_comm_'.$id.'" data-load="#content_comm" method="post" action="'.$link.'">
	<textarea class="input" name="edit_comm" rows="3" maxlength="1000">'.no_tags($arr['text']).'</textarea>
	<input type="hidden" name="edit_id" value="'.$id.'"/>
	<input class="button2" type="submit" value="'.lang('Сохранить','Зберегти').'"/>
	</form>';
	if ($can) echo '<a class="link_re_comm" href="#" onclick="Form.Toggle(\'#re_comm_'.$id.'\'); return false">'.icon('arrow-bend-up-left').' '.lang('Ответить','Відповісти').'</a>
	<form class="js_form display_none" id="re_comm_'.$id.'" data-load="#content_comm" method="post" action="'.$link.'">
	<textarea class="input" name="re_comm" rows="3" maxlength="1000"></textarea>
	<input type="hidden" name="re_id" value="'.$id.'"/>
	<input class="button2" type="submit" value="'.lang('Ответить','Відповісти').'"/>
	</form>';
	echo '</div>';
}
