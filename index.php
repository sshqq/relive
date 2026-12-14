<?php

require_once 'incfiles/core.php';
require_once 'incfiles/func.php';
require_once 'incfiles/auth.php';
require_once 'incfiles/user.php';

if (empty($_GET['id']))
{
	if (!empty($user_id)) go(URL.'/?id='.$user_id);
	go(URL.'/login.php');
}
$id = (int)($_GET['id']);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/');
$own = !empty($user_id) && $user_id == $id;

if (!empty($_POST['form_wall']) && can_write_wall($arr_user))
{
	$err = wall_publish('wall', $id);
	$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
}

$title = $arr_user['name'].' '.$arr_user['surname'];
require_once 'incfiles/head.php';

// Шапка сторінки: обкладинка, аватарка, ім'я
$can = user_can_view($arr_user);
$cover = $can && $arr_user['cover'] && is_file(HOME.'/files/covers/'.$arr_user['cover']) ? ' style="background-image: url('.URL.'/files/covers/'.$arr_user['cover'].')"' : '';
$photos = user_can_view($arr_user, 'photos');
echo '<div class="profil"'.$cover.'><a href="'.URL.($arr_user['avatar'] && $photos ? '/avatars/preview.php?fname='.$arr_user['avatar'] : '/avatars/?id='.$id).'" onclick="Page.Go(this.href); return false"><img class="profil_avatar" src="'.URL.($arr_user['avatar'] ? '/files/avatars/'.$id.'/mini/'.$arr_user['avatar'] : '/design/img/noavatar.png').'" alt=""/></a>
	<div class="profil_name"><h1>'.$arr_user['name'].' '.$arr_user['surname'].'</h1>';
if ($arr_user['level'] > 0) echo '<span class="label">'.($arr_user['level'] == 1 ? lang('Администратор','Адміністратор') : lang('Модератор','Модератор')).'</span> ';
if (user_can_view($arr_user, 'online')) echo '<span class="visit">'.($arr_user['online'] == 1 ? icon($arr_user['device'] == 'Mobile' ? 'device-mobile' : 'desktop').' Online' : user_visit($arr_user['sex'], $arr_user['visit'])).'</span>';
echo '</div></div><div class="profil_button">';
if ($arr_user['ban'] == 1) echo err(lang('Страница заблокирована администрацией','Сторінку заблоковано адміністрацією'));
if ($own) echo a('/avatars/?id='.$id, icon('camera').'<b>'.lang('Аватарка','Аватарка').'</b>', 'class="button2" id="bg_gray"').a('/user/settings.php?act=cover', icon('image').'<b>'.lang('Обложка','Обкладинка').'</b>', 'class="button2" id="bg_gray"').a('/user/settings.php?act=info', icon('pencil-simple').'<b>'.lang('Редактировать','Редагувати').'</b>', 'class="button2" id="bg_gray"');
else if (!empty($user_id))
{
	if (can_write_mail($arr_user)) echo a('/mail/new.php?id='.$id, icon('envelope-simple').'<b>'.lang('Написать','Написати').'</b>', 'class="button2"');
	echo friend_button($id);
	if ($can) echo a('/gifts/?id='.$id, icon('gift').'<b>'.lang('Подарок','Подарунок').'</b>', 'class="button2" id="bg_gray"');
	$menu = report_link('users', $id);
	if (can_moderate_user($arr_user)) $menu .= a('/adm/user.php?id='.$id, icon('shield-check').lang('Модерировать','Модерувати'));
	echo drop_menu($menu);
}
echo '</div>';
user_access_page($arr_user);

if ($own) echo '<div class="status"><a href="'.URL.'/user/status.php" onclick="Window.Open(this.href); return false">'.(!empty($arr_user['status']) ? smiles($arr_user['status']) : icon('pencil-simple').' '.lang('изменить статус','змінити статус')).'</a></div>';
else if (!empty($arr_user['status'])) echo '<div class="status">'.smiles($arr_user['status']).'</div>';

$info = user_info_short($arr_user);
echo '<div class="block">'.$info.a('/user/info.php?id='.$id, lang('Подробная информация','Докладна інформація').' '.icon('caret-right'), 'class="more_link"').'</div>';

$panel = array();
if (user_can_view($arr_user, 'friends')) $panel[] = a('/friends/?id='.$id, '<b>'.$arr_user['count_friends'].'</b>'.lang('Друзья','Друзі'));
if ($photos) $panel[] = a('/photos/?id='.$id, '<b>'.($arr_user['count_photos'] + $arr_user['count_avatars']).'</b>'.lang('Фото','Фото'));
if (user_can_view($arr_user, 'media')) array_push($panel, a('/video/?id='.$id, '<b>'.$arr_user['count_video'].'</b>'.lang('Видео','Відео')), a('/audio/?id='.$id, '<b>'.$arr_user['count_audio'].'</b>'.lang('Музыка','Музика')));
if (user_can_view($arr_user, 'groups')) array_push($panel, a('/groups/my.php?id='.$id, '<b>'.$arr_user['count_groups'].'</b>'.lang('Сообщества','Спільноти')), a('/gifts/my.php?id='.$id, '<b>'.$arr_user['count_gifts'].'</b>'.lang('Подарки','Подарунки')));
$panel[] = a('/ask/?id='.$id, '<b>'.$arr_user['count_ask'].'</b>'.lang('Вопросы','Запитання'));
echo '<div class="panel">'.implode('', $panel).'</div>';

if (can_write_wall($arr_user)) echo wall_form(URL.'/?id='.$id, URL.'/wall/upload.php?from='.$id);
echo '<div class="title"><div class="right">'.$arr_user['count_wall'].'</div>'.lang('Стена','Стіна').'</div>';
wall_list('wall', $id);

require_once 'incfiles/foot.php';
