<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need();
$id = (int)($_GET['id'] ?? 0);
$arr_user = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1");
if (!$arr_user) go(URL.'/adm/users.php');
$arr = $arr_user;
$arr_user = false;
$can = can_moderate_user($arr);
$name = plain($arr['name'].' '.$arr['surname']);
$ok = '';

if ($can && ($_POST['act'] ?? '') == 'ban')
{
	$text = text_limit(check($_POST['ban_text'] ?? ''), 500);
	$mysqli->query("UPDATE `users` SET `ban` = 1, `online` = 0, `ban_text` = '".$text."' WHERE `id` = '".$id."' LIMIT 1");
	report_close('users', $id, 1);
	admin_log('ban', '#'.$id.' '.$name.': '.plain($text));
	$ok = lang('Пользователь заблокирован','Користувача заблоковано');
}
else if ($can && ($_POST['act'] ?? '') == 'unban')
{
	$mysqli->query("UPDATE `users` SET `ban` = 0, `ban_text` = '' WHERE `id` = '".$id."' LIMIT 1");
	admin_log('unban', '#'.$id.' '.$name);
	$ok = lang('Пользователь разблокирован','Користувача розблоковано');
}
else if ($can && is_admin() && ($_POST['act'] ?? '') == 'edit')
{
	$new_name = trim((string)($_POST['name'] ?? ''));
	$new_surname = trim((string)($_POST['surname'] ?? ''));
	$mail = mb_strtolower(check($_POST['mail'] ?? ''));
	if (!name_valid($new_name) || !name_valid($new_surname)) $err = lang('Неправильное имя или фамилия.','Неправильне ім\'я або прізвище.');
	else if ($mail !== $arr['mail'] && !filter_var($mail, FILTER_VALIDATE_EMAIL) && !($mail === '' && $arr['social_id'])) $err = lang('Неправильный E-mail.','Неправильний E-mail.');
	else if ($mail !== '' && db_count("`users` WHERE `mail` = '".$mail."' AND `id` != '".$id."'")) $err = lang('Этот E-mail уже используется.','Цей E-mail вже використовується.');
	else
	{
		$mysqli->query("UPDATE `users` SET `name` = '".check($new_name)."', `surname` = '".check($new_surname)."', `mail` = '".$mail."', `status` = '".text_limit(check($_POST['status'] ?? ''), 500)."', `money` = '".max(0, (int)($_POST['money'] ?? 0))."' WHERE `id` = '".$id."' LIMIT 1");
		admin_log('user_edit', '#'.$id.' '.$name);
		$ok = lang('Изменения сохранены','Зміни збережено');
	}
}
else if ($can && is_admin() && ($_POST['act'] ?? '') == 'level')
{
	// Права адміністратора надають підтвердженням власного пароля
	$level = (int)($_POST['level'] ?? 0);
	if ($level < 0 || $level > 2) $level = 0;
	if (login_blocked($user['mail'])) $err = lang('Слишком много попыток. Попробуйте позже.','Забагато спроб. Спробуйте пізніше.');
	else if (!password_check((string)($_POST['mypass'] ?? ''), $user['pass'])) {login_failed($user['mail']); $err = lang('Ваш пароль указан неправильно.','Ваш пароль вказано неправильно.');}
	else
	{
		$mysqli->query("UPDATE `users` SET `level` = '".$level."' WHERE `id` = '".$id."' LIMIT 1");
		admin_log('level', '#'.$id.' '.$name.' -> '.$level);
		$ok = lang('Права изменены','Права змінено');
	}
}
else if ($can && is_admin() && ($_POST['act'] ?? '') == 'logout')
{
	db_exec("DELETE FROM `auth_tokens` WHERE `user_id` = ?", array($id));
	admin_log('logout', '#'.$id.' '.$name);
	$ok = lang('Все сеансы завершены','Усі сеанси завершено');
}
if ($ok) {$arr = db_row("SELECT * FROM `users` WHERE `id` = '".$id."' LIMIT 1"); $can = can_moderate_user($arr);}

$title = lang('Пользователь','Користувач').': '.$arr['name'].' '.$arr['surname'];
require_once '../incfiles/head.php';

$action = URL.'/adm/user.php?id='.$id;
echo adm_title($arr['name'].' '.$arr['surname'], '/adm/users.php').err($err).ok($ok).'<div class="block">'.user_name($id).'<div class="clear"></div>'
	.info_row('ID', $id).info_row(lang('Регистрация','Реєстрація'), date('d.m.Y H:i', $arr['regtime'])).info_row(lang('Последняя активность','Остання активність'), $arr['visit'] ? date('d.m.Y H:i', $arr['visit']) : '')
	.info_row(lang('Роль','Роль'), $arr['level'] == 1 ? lang('Администратор','Адміністратор') : ($arr['level'] > 1 ? 'Модератор' : lang('Пользователь','Користувач')))
	.info_row(lang('Статус','Статус'), $arr['ban'] ? '<span class="label label_red">'.lang('заблокирован','заблоковано').'</span> '.$arr['ban_text'] : lang('активен','активний'))
	.(is_admin() ? info_row('E-mail', $arr['mail']).info_row('IP', $arr['ip']).info_row('User-Agent', $arr['ua']).info_row(lang('Соцсеть','Соцмережа'), (string)$arr['provider']) : '')
	.info_row(lang('Жалобы','Скарги'), db_count("`reports` WHERE `mod` = 'users' AND `item_id` = '".$id."'")).'</div>';

if (!$can) echo '<div class="note">'.($id == $user_id ? lang('Это Ваша страница.','Це Ваша сторінка.') : lang('Управлять этим пользователем Вы не можете.','Керувати цим користувачем Ви не можете.')).'</div>';
else
{
	echo '<div class="title">'.lang('Блокировка','Блокування').'</div><form class="js_form block form_page" method="post" action="'.$action.'">';
	if ($arr['ban']) echo '<input type="hidden" name="act" value="unban"/><input class="button2" type="submit" value="'.lang('Разблокировать','Розблокувати').'"/>';
	else echo '<input type="hidden" name="act" value="ban"/><label>'.lang('Причина (ее увидит пользователь)','Причина (її побачить користувач)').'<input class="input" type="text" name="ban_text" maxlength="500"/></label><input class="button2" id="bg_orange" type="submit" value="'.lang('Заблокировать','Заблокувати').'"/>';
	echo '</form>';
	if (is_admin()) echo '<div class="title">'.lang('Данные','Дані').'</div><form class="js_form block form_page" method="post" action="'.$action.'"><input type="hidden" name="act" value="edit"/>
	<label>'.lang('Имя','Ім\'я').'<input class="input" type="text" name="name" maxlength="30" value="'.$arr['name'].'" required/></label>
	<label>'.lang('Фамилия','Прізвище').'<input class="input" type="text" name="surname" maxlength="30" value="'.$arr['surname'].'" required/></label>
	<label>E-mail<input class="input" type="email" name="mail" maxlength="100" value="'.$arr['mail'].'"/></label>
	<label>'.lang('Статус','Статус').'<input class="input" type="text" name="status" maxlength="500" value="'.$arr['status'].'"/></label>
	<label>'.lang('Монеты','Монети').'<input class="input" type="number" name="money" min="0" value="'.(int)$arr['money'].'"/></label>
	<input class="button2" type="submit" value="'.lang('Сохранить','Зберегти').'"/></form>
	<div class="title">'.lang('Права','Права').'</div><form class="js_form block form_page" method="post" action="'.$action.'"><input type="hidden" name="act" value="level"/>
	<label>'.lang('Роль','Роль').'<select class="input" name="level">'.options(array(0 => lang('Пользователь','Користувач'), 2 => lang('Модератор: жалобы, материалы, блокировка','Модератор: скарги, матеріали, блокування'), 1 => lang('Администратор: полный доступ','Адміністратор: повний доступ')), (int)$arr['level']).'</select></label>
	<label>'.lang('Ваш пароль','Ваш пароль').'<input class="input" type="password" name="mypass" autocomplete="current-password" required/></label>
	<input class="button2" type="submit" value="'.lang('Изменить права','Змінити права').'"/></form>
	<div class="title">'.lang('Сеансы','Сеанси').'</div><form class="js_form block" method="post" action="'.$action.'"><input type="hidden" name="act" value="logout"/><span class="time">'.lang('Активных входов','Активних входів').': '.db_count("`auth_tokens` WHERE `user_id` = '".$id."'").'</span> <input class="button2" id="bg_gray" type="submit" value="'.lang('Завершить все','Завершити всі').'"/></form>';
}

require_once '../incfiles/foot.php';
