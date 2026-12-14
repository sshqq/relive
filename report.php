<?php

require_once 'incfiles/core.php';
require_once 'incfiles/func.php';
require_once 'incfiles/auth.php';
require_once 'incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$mod = $_GET['mod'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$target = report_target($mod, $id);
if (!$target || $target[0] == $user_id) go(URL.'/');

$done = db_count("`reports` WHERE `mod` = '".esc($mod)."' AND `item_id` = '".$id."' AND `user_id` = '".$user_id."' AND `status` = 0") > 0;
if (!$done && isset($_POST['reason']))
{
	$reason = (int)$_POST['reason'];
	$text = text_limit(check($_POST['text'] ?? ''), 1000);
	if (!isset(report_reasons()[$reason])) $err = lang('Выберите причину.','Виберіть причину.');
	else if (is_flood('reports', 10)) $err = lang('Слишком часто. Подождите несколько секунд.','Занадто часто. Зачекайте кілька секунд.');
	else
	{
		$mysqli->query("INSERT INTO `reports` SET `mod` = '".esc($mod)."', `item_id` = '".$id."', `user_id` = '".$user_id."', `reason` = '".$reason."', `text` = '".$text."', `time` = '".time()."'");
		$done = true;
	}
}

$title = lang('Пожаловаться','Поскаржитися');
require_once 'incfiles/head.php';
echo '<div class="title">'.$title.'</div>'.err($err);
if ($done) echo empty_block(lang('Жалоба отправлена. Администрация рассмотрит ее в ближайшее время.','Скаргу надіслано. Адміністрація розгляне її найближчим часом.').'<br/><br/>'.($mod == 'mail' ? a('/mail/', lang('К сообщениям','До повідомлень'), 'class="button2"') : a($target[2], lang('Вернуться','Повернутися'), 'class="button2"')), 'check-circle');
else
{
	echo '<form class="js_form block form_page" method="post" action="'.URL.'/report.php?mod='.h($mod).'&id='.$id.'"><div class="quote"><b>'.$target[1].'</b><br/>'.adm_text($target[3]).'</div>';
	foreach (report_reasons() as $key => $name) echo '<label class="check_row"><input type="radio" name="reason" value="'.$key.'" required/> '.$name.'</label>';
	echo '<label>'.lang('Комментарий (необязательно)','Коментар (необов\'язково)').'<textarea class="input" name="text" rows="3" maxlength="1000"></textarea></label>
	<input class="button2" type="submit" value="'.lang('Отправить жалобу','Надіслати скаргу').'"/></form>';
}

require_once 'incfiles/foot.php';
