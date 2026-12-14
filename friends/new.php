<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');
$id = (int)($_GET['new'] ?? 0);
$arr_user = user_get($id);
if (!$arr_user['id'] || $id == $user_id || is_friend($user_id, $id)) go(URL.'/?id='.$id);

if (($_GET['send'] ?? '') == 'ok') {friend_request_send($id); go(URL.'/?id='.$id);}

$title = lang('Предложить дружбу','Запропонувати дружбу');
require_once '../incfiles/head.php';
echo '<div class="title">'.$title.'</div><div class="block">'.user_name($id).'<p>'.lang('Отправить пользователю заявку на дружбу?','Надіслати користувачу заявку на дружбу?').'</p>'
	.a('/friends/new.php?new='.$id.'&send=ok', lang('Отправить','Надіслати'), 'class="button2"').' '.a('/?id='.$id, lang('Отменить','Скасувати'), 'class="button2" id="bg_gray"').'</div>';

require_once '../incfiles/foot.php';
