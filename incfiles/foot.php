<?php

$foot = '<div class="panel_foot">
	<a href="'.URL.'/">'.lang('Главная','Головна').'</a><a href="'.URL.'/about.php">'.lang('О сайте','Про сайт').'</a><a href="'.URL.'/about.php?act=rules">Правила</a>
	</div>
	<p>'.lang('Язык','Мова').': <a href="'.URL.'/lang.php?l=ua">UA</a> | <a href="'.URL.'/lang.php?l=ru">RU</a></p>
	<p>'.lang('Версия сайта','Версія сайту').': '.($site_version == 'lite' ? '<a href="'.URL.'/site_version.php?v=default">Default</a> | <b>Lite</b>' : '<b>Default</b> | <a href="'.URL.'/site_version.php?v=lite">Lite</a>').'</p>
	<p>'.site_name().' &copy; '.date('Y').'</p>';

echo '</div>';

if ($ajax_query == false)
{
	echo '</div>';
	if ($site_version == 'default') echo '<div class="content_right"><div id="rekl"></div><div class="foot">'.$foot.'</div></div>';
	echo '</div>';
	if ($site_version == 'lite') echo '<div class="foot">'.$foot.'</div>';
	else echo '<div class="foot foot_mobile">'.$foot.'</div>
	<div id="panel_notifications"></div>
	<div id="window"></div>
	<div id="loading"></div>
	<script>
	$(function(){
		Info.Start();
		'.(!empty($user_id) ? 'Notifications.Start();' : '').'
	});
	</script>';
	echo '</body></html>';
}

// Сповіщення запитують відкритий діалог або чат, щоб не дублювати їх у спливаючих блоках
if (!empty($user_id) && $site_version == 'default') echo '<script>Notifications.place = '.js($location == 'dialog' ? 'id='.(int)$id : ($location == 'chat' ? 'location=chat' : '')).';</script>';
