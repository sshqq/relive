<?php

// Версія сайту: звичайна або полегшена (без переходів через AJAX)
$site_version = ($_COOKIE['site_version'] ?? '') == 'lite' ? 'lite' : 'default';
$page_title = !empty($title) ? $title : site_title();
if (empty($logo)) $logo = '<a class="logo" href="'.URL.'/'.(!empty($user_id) ? 'feed/' : '').'"><img src="'.URL.h(setting('logo', '/design/img/logo.svg')).'" alt="'.site_name().'"/></a>';

if ($ajax_query == false)
{
	$v = RELIVE_VERSION.'.'.(int)$system['updates'];
	echo '<!DOCTYPE html>
	<html lang="'.lang('ru', 'uk').'">
	<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<meta name="description" content="'.h(setting('site_desc', lang('Социальная сеть','Соціальна мережа'))).'"/>
	<meta name="application-name" content="'.site_name().'"/>
	<meta name="theme-color" content="#0F7F6B">
	<meta name="csrf" content="'.csrf_token().'"/>
	<link rel="icon" href="'.URL.h(setting('favicon', '/design/img/favicon.ico')).'?r='.$v.'"/>
	<link rel="apple-touch-icon" href="'.URL.'/design/img/icon-180.png"/>
	<link rel="stylesheet" href="'.URL.'/design/phosphor/style.css?r='.$v.'"/>
	<link rel="stylesheet" href="'.URL.'/design/style.css?r='.$v.'"/>
	<link rel="stylesheet" href="'.URL.'/design/style2.css?r='.$v.'"/>
	'.($site_version == 'lite' ? '<link rel="stylesheet" href="'.URL.'/design/style_lite.css?r='.$v.'"/>' : '').'
	<script src="'.URL.'/jscript/jquery.js?r='.$v.'"></script>
	<script src="'.URL.'/jscript/form.js?r='.$v.'"></script>
	<script src="'.URL.'/jscript/'.($site_version == 'lite' ? 'page_lite' : 'page').'.js?r='.$v.'"></script>
	<script src="'.URL.'/jscript/audio.js?r='.$v.'"></script>
	<title>'.$page_title.'</title>
	</head>
	<body class="version_'.$site_version.(empty($user_id) ? ' guest' : '').'">
	<div class="player"></div>';

	$nav = '';
	if (!empty($user_id)) $nav = '<div class="head_nav">
	<a href="'.URL.'/user/menu.php" title="Меню" onclick="Page.Go(this.href); return false">'.icon('list').'<span class="count_feed">'.count_label('feed').'</span></a>
	<a href="'.URL.'/mail/" title="'.lang('Сообщения','Повідомлення').'" onclick="Page.Go(this.href); return false">'.icon('envelope-simple').'<span class="count_mail">'.count_label('mail').'</span></a>
	<a href="'.URL.'/user/journal.php" title="'.lang('Уведомления','Сповіщення').'" onclick="Page.Go(this.href); return false">'.icon('bell').'<span class="count_journal">'.count_label('journal').'</span></a>
	<a href="'.URL.'/user/more.php" title="'.lang('Еще','Ще').'" onclick="Page.Go(this.href); return false">'.icon('dots-three').'</a>
	</div>';

	if ($site_version == 'default')
	{
		echo '<div class="head"><div class="head_in">'.$logo;
		if (!empty($user_id)) echo '<div class="head_panel">
		<a href="'.URL.'/people/" onclick="Page.Go(this.href); return false">'.icon('magnifying-glass').'Люди</a>
		<a href="'.URL.'/chat/" onclick="Page.Go(this.href); return false">'.icon('chats-circle').lang('Мини-чат','Міні-чат').'</a>
		<a href="'.URL.'/groups/all_groups.php" onclick="Page.Go(this.href); return false">'.icon('users-three').lang('Сообщества','Спільноти').'</a>
		<a href="'.URL.'/video/search.php" onclick="Page.Go(this.href); return false">'.icon('video').lang('Видео','Відео').'</a>
		<a id="headplayer" href="'.URL.'/audio/?id='.$user_id.'" onclick="Audio.MyPlaylist(); return false">'.icon('music-notes').lang('Музыка','Музика').'</a>
		</div>';
		echo $nav.'</div></div>
		<div class="body"><div class="content_left"><div class="content_block">';

		if (!empty($user_id)) echo main_menu();
		else if ($index == false) echo '<form class="menu" action="'.URL.'/login.php" method="post">
		<label>E-mail<input class="input" type="email" name="auth_mail" autocomplete="username"/></label>
		<label>Пароль<input class="input" type="password" name="auth_pass" autocomplete="current-password"/></label>
		<input class="button" type="submit" value="'.lang('Войти','Увійти').'"/>
		<a href="'.URL.'/restore.php">'.lang('Забыли пароль?','Забули пароль?').'</a>
		<a href="'.URL.'/reg.php">'.lang('Регистрация','Зареєструватися').'</a>
		</form>';
		echo '</div><div class="scroll_fix_bg" title="'.lang('Наверх','Догори').'">'.icon('arrow-up').'</div></div><div class="content">';
	}
	else echo '<div class="head head_lite"><div class="head_in">'.$logo.$nav.'</div></div><div class="body"><div class="content">';
}
else echo '<script>document.title = '.js(plain($page_title)).';</script>';

echo '<div id="notifications"></div><div class="wrap">';

// Заблокована сторінка видна лише персоналу
if (!empty($arr_user) && !empty($arr_user['ban']))
{
	echo err(lang('Страница пользователя заблокирована администрацией сайта.','Сторінка користувача заблокована адміністрацією сайту.'));
	if (!is_moder()) {require_once HOME.'/incfiles/foot.php'; exit;}
}
