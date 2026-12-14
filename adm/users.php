<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need();

$filters = array(
	''       => array(lang('Все','Усі'), '1'),
	'online' => array('Онлайн', '`online` = 1'),
	'new'    => array(lang('Новые','Нові'), "`regtime` > '".(time() - 86400 * 7)."'"),
	'ban'    => array(lang('Заблокированные','Заблоковані'), '`ban` = 1'),
	'team'   => array(lang('Администрация','Адміністрація'), '`level` > 0'),
	'social' => array(lang('Через соцсети','Через соцмережі'), "`social_id` IS NOT NULL AND `social_id` != ''"),
);
$filter = isset($filters[$_GET['filter'] ?? '']) ? (string)($_GET['filter'] ?? '') : '';
$search = text_limit(check($_GET['search'] ?? ''), 100);
$link = '/adm/users.php?filter='.$filter.($search !== '' ? '&search='.urlencode(plain($search)) : '');

$title = lang('Пользователи','Користувачі');
require_once '../incfiles/head.php';
$tabs = array();
foreach ($filters as $key => $f) $tabs['/adm/users.php'.($key ? '?filter='.$key : '')] = $f[0];
echo adm_title($title).tabs($tabs, '/adm/users.php'.($filter ? '?filter='.$filter : '')).'
	<div class="block2"><form class="search_form" action="'.URL.'/adm/users.php" method="get"><input type="hidden" name="filter" value="'.$filter.'"/>
	<input class="input2" type="search" name="search" maxlength="100" value="'.$search.'" placeholder="'.(is_admin() ? lang('Имя, e-mail, IP или ID','Ім\'я, e-mail, IP або ID') : lang('Имя или ID','Ім\'я або ID')).'"/> <button class="button2" type="submit">'.icon('magnifying-glass').lang('Найти','Знайти').'</button></form></div>';

$where = "`users` WHERE ".$filters[$filter][1];
if (preg_match('/^\d+$/', $search)) $where .= " AND `id` = '".(int)$search."'";
// E-mail та IP - особисті дані, їх бачить лише адміністратор
else if (is_admin() && (strpos($search, '@') !== false || filter_var($search, FILTER_VALIDATE_IP))) $where .= " AND (`mail` LIKE '".like($search)."%' OR `ip` = '".$search."')";
else foreach (array_slice(preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY), 0, 4) as $word) $where .= " AND (`name` LIKE '".like($word)."%' OR `surname` LIKE '".like($word)."%')";
$all = db_count($where);
echo '<div class="block3">'.lang('Найдено','Знайдено').': <b>'.$all.'</b></div>';
list($p, $cp, $start) = page_range($all, 20);
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `regtime` DESC, `id` DESC LIMIT ".$start.", 20");
while ($arr = $res->fetch_assoc())
{
	$label = $arr['ban'] ? '<span class="label label_red">'.lang('заблокирован','заблоковано').'</span>' : ($arr['level'] == 1 ? '<span class="label">'.lang('администратор','адміністратор').'</span>' : ($arr['level'] > 1 ? '<span class="label">модератор</span>' : ''));
	echo '<div class="block list_row"><div>'.user_name($arr['id']).' '.$label.'<br/><span class="time">ID '.$arr['id'].(is_admin() ? ', '.$arr['mail'] : '').', '.lang('регистрация','реєстрація').' '.date('d.m.Y', $arr['regtime']).($arr['provider'] ? ', '.$arr['provider'] : '').'</span></div>'.a('/adm/user.php?id='.$arr['id'], icon('gear'), 'class="button3" title="'.lang('Управление','Керування').'"').'</div>';
}
navi($p, $cp, URL.$link.'&');

require_once '../incfiles/foot.php';
