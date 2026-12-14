<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$id = (int)($_GET['id'] ?? 0);
if (!mail_dialog_get($id)) go(URL.'/mail/');

$title = lang('Удаление диалога','Видалення діалогу');
require_once '../incfiles/head.php';

echo '<div class="title">'.$title.'</div>
	<div class="block">'.lang('Удалить всю переписку с этим пользователем у себя? Отменить это действие будет невозможно.','Видалити все листування з цим користувачем у себе? Скасувати цю дію буде неможливо.').'
	<form class="js_form" data-go="'.URL.'/mail/" method="post" action="'.URL.'/mail/">
	<input type="hidden" name="del" value="'.$id.'"/><br/>
	<input id="bg_orange" class="button2" type="submit" value="'.lang('Удалить','Видалити').'"/>
	<a class="button2" href="'.URL.'/mail/?id='.$id.'" onclick="Page.Go(this.href); return false">Назад</a>
	</form></div>';

require_once '../incfiles/foot.php';
