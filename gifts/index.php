<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$id = (int)($_GET['id'] ?? 0);
$arr_user = user_get($id);
if (!$arr_user['id'] || $id == $user_id || !user_can_view($arr_user)) go(URL.'/');

$link = '/gifts/?id='.$id;
$arr_gift = db_row("SELECT * FROM `gifts` WHERE `id` = '".(int)($_GET['gift'] ?? 0)."' LIMIT 1");
$arr_cat = db_row("SELECT * FROM `gifts_cat` WHERE `id` = '".(int)($arr_gift['cat'] ?? ($_GET['cat'] ?? 0))."' LIMIT 1");
$poor = $arr_gift && $arr_gift['money'] > 0 && $user['money'] < $arr_gift['money'];

if ($arr_gift && !$poor && !empty($_POST['send_gift']))
{
	$type = (int)($_POST['type'] ?? 0);
	if ($type < 0 || $type > 2) $type = 0;
	$text = text_limit(check($_POST['text'] ?? ''), 1000);
	if (is_flood('gifts_users', 5, 'from_id')) $err = lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.');
	else
	{
		// Монети списуються умовним запитом: два одночасні подарунки не зроблять рахунок від'ємним
		if ($arr_gift['money'] > 0) db_exec("UPDATE `users` SET `money` = `money` - ? WHERE `id` = ? AND `money` >= ?", array($arr_gift['money'], $user_id, $arr_gift['money']));
		if ($arr_gift['money'] == 0 || $mysqli->affected_rows > 0)
		{
			$mysqli->query("INSERT INTO `gifts_users` SET `from_id` = '".$user_id."', `for_id` = '".$id."', `gift_id` = '".$arr_gift['id']."', `text` = '".$text."', `type` = '".$type."', `time` = '".time()."'");
			db_exec("UPDATE `users` SET `count_gifts` = ? WHERE `id` = ?", array(db_count("`gifts_users` WHERE `for_id` = '".$id."'"), $id));
			db_exec("UPDATE `gifts` SET `rating` = ? WHERE `id` = ?", array(time(), $arr_gift['id']));
			notify($id, 'gifts', (string)$type, $user_id);
			go(URL.'/gifts/my.php?id='.$id);
		}
	}
}

$title = lang('Подарки','Подарунки');
require_once '../incfiles/head.php';

$gift = function ($arr) use ($link) { return a($link.'&gift='.$arr['id'], '<img loading="lazy" src="'.URL.'/files/gifts/'.$arr['cat'].'/'.$arr['name'].'" alt=""/>'.($arr['money'] > 0 ? '<span class="label">'.$arr['money'].'</span>' : ''), 'class="gift"'); };
if ($arr_gift)
{
	echo title_back($link.'&cat='.$arr_gift['cat'], lang('Подарок для','Подарунок для').' '.$arr_user['name'].' '.$arr_user['surname']).err($err).'<div class="block">
	<div class="post_photos"><img class="gift_big" src="'.URL.'/files/gifts/'.$arr_gift['cat'].'/'.$arr_gift['name'].'" alt=""/></div>
	<p>'.lang('Стоимость','Вартість').': '.money($arr_gift['money']).'. '.lang('На Вашем счету','На Вашому рахунку').': '.money($user['money']).'</p></div>';
	if ($poor) echo err(lang('У Вас недостаточно монет.','У Вас недостатньо монет.'));
	else echo '<div class="block2"><form class="js_form" method="post" action="'.URL.$link.'&gift='.$arr_gift['id'].'">
	<label class="check_row"><input type="radio" value="0" name="type" checked/> <span><b>'.lang('Публичный','Публічний').'</b><br/>'.lang('Все увидят подарок, сообщение и Ваше имя','Усі побачать подарунок, повідомлення та Ваше ім\'я').'</span></label>
	<label class="check_row"><input type="radio" value="1" name="type"/> <span><b>'.lang('Личный','Особистий').'</b><br/>'.lang('Ваше имя и сообщение увидит только получатель','Ваше ім\'я та повідомлення побачить лише отримувач').'</span></label>
	<label class="check_row"><input type="radio" value="2" name="type"/> <span><b>'.lang('Анонимный','Анонімний').'</b><br/>'.lang('Сообщение увидит только получатель, Ваше имя не увидит никто','Повідомлення побачить лише отримувач, Ваше ім\'я не побачить ніхто').'</span></label>
	<textarea id="textarea" name="text" class="input" rows="3" maxlength="1000">'.lang('Поздравляю!','Вітаю!').'</textarea>
	<input type="hidden" name="send_gift" value="1"/>
	<div class="form_panel"><input class="button2" type="submit" value="'.lang('Подарить','Подарувати').'"/>
	<a class="button3" href="'.URL.'/ajax/smiles.php" onclick="FormContent.Smiles(this.href); return false">'.icon('smiley').'</a></div></form></div><div id="form_content"></div>';
}
else if ($arr_cat)
{
	$all = db_count("`gifts` WHERE `cat` = '".$arr_cat['id']."'");
	echo title_back($link, lang($arr_cat['name_ru'], $arr_cat['name_ua']), (string)$all);
	if ($all == 0) echo empty_block(lang('Подарков пока нет','Подарунків поки немає'), 'gift');
	list($p, $cp, $start) = page_range($all, 24);
	echo '<div class="block gifts">';
	$res = $mysqli->query("SELECT * FROM `gifts` WHERE `cat` = '".$arr_cat['id']."' ORDER BY `money` ASC, `id` ASC LIMIT ".$start.", 24");
	while ($arr = $res->fetch_assoc()) echo $gift($arr);
	echo '</div>';
	navi($p, $cp, URL.$link.'&cat='.$arr_cat['id'].'&');
}
else
{
	echo title_back('/?id='.$id, lang('Подарок для','Подарунок для').' '.$arr_user['name'].' '.$arr_user['surname']);
	$res = $mysqli->query("SELECT * FROM `gifts` WHERE `rating` > 0 ORDER BY `rating` DESC LIMIT 6");
	if ($res->num_rows) {echo '<div class="title">'.lang('Популярные','Популярні').'</div><div class="block gifts">'; while ($arr = $res->fetch_assoc()) echo $gift($arr); echo '</div>';}
	$res = $mysqli->query("SELECT * FROM `gifts_cat` ORDER BY `id`");
	if ($res->num_rows == 0) echo empty_block(lang('Подарков пока нет','Подарунків поки немає'), 'gift');
	else {echo '<div class="title">'.lang('Категории','Категорії').'</div><div class="content_block">'; while ($arr = $res->fetch_assoc()) echo a($link.'&cat='.$arr['id'], '<li>'.icon('gift').lang($arr['name_ru'], $arr['name_ua']).'<span>'.$arr['count'].'</span></li>'); echo '</div>';}
}

require_once '../incfiles/foot.php';
