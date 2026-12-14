<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$id = (int)($_GET['del'] ?? 0);
if (!$id || !is_friend($user_id, $id)) go(URL.'/?id='.($id ?: $user_id));

if (($_GET['send'] ?? '') == 'ok') {friend_del($id); go(URL.'/?id='.$id);}

$title = lang('Удалить из друзей','Видалити з друзів');
require_once '../incfiles/head.php';
echo '<div class="title">'.$title.'</div><div class="block">'.user_name($id).'<p>'.lang('Удалить пользователя из списка друзей?','Видалити користувача зі списку друзів?').'</p>'
	.a('/friends/del.php?del='.$id.'&send=ok', lang('Удалить','Видалити'), 'class="button2" id="bg_orange"').' '.a('/?id='.$id, lang('Отменить','Скасувати'), 'class="button2" id="bg_gray"').'</div>';

require_once '../incfiles/foot.php';
