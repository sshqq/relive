<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(2);
$id = (int)$arr_group['id'];
$link = '/groups/adm/users.php?id='.$id;

// Адміністраторів призначає лише власник; нижчу роль змінює лише вища
$my = is_admin() ? 3 : group_role($arr_group);
foreach (array('admin', 'moder', 'u', 'del', 'blacklist') as $act)
{
	$u = (int)($_GET[$act] ?? 0);
	if (!$u || $u == $user_id || !group_member($arr_group, $u) || group_role($arr_group, $u) >= $my || ($act == 'admin' && $my < 3)) continue;
	if ($act == 'del' || $act == 'blacklist')
	{
		group_user_del($arr_group, $u);
		if ($act == 'blacklist') db_exec("UPDATE `groups` SET `blacklist` = ? WHERE `id` = ?", array(list_add($arr_group['blacklist'], $u), $id));
		$ok = user_name3($u).' - '.($act == 'del' ? lang('больше не участник','більше не учасник') : lang('в черном списке','у чорному списку'));
	}
	else
	{
		$admins = list_del($arr_group['admins'], $u);
		$moders = list_del($arr_group['moders'], $u);
		if ($act == 'admin') $admins = list_add($admins, $u);
		if ($act == 'moder') $moders = list_add($moders, $u);
		db_exec("UPDATE `groups` SET `admins` = ?, `moders` = ? WHERE `id` = ?", array($admins, $moders, $id));
		notify($u, 'group', 'role', $id);
	}
	$arr_group = group_get($id, true);
	if ($act != 'del' && $act != 'blacklist') $ok = user_name3($u).' - '.mb_strtolower(group_role_name(group_role($arr_group, $u)));
}

$title = lang('Участники и роли','Учасники та ролі');
require_once '../../incfiles/head.php';
group_adm_head($arr_group, $title);
echo err($err).ok($ok ?? '');

$search = text_limit(check($_GET['search'] ?? ''), 50);
$q = array_reverse(id_list($arr_group['users']));
if ($search !== '')
{
	$like = like($search);
	$q = array_column($mysqli->query("SELECT `id` FROM `users` WHERE `id` IN (".id_list_sql($arr_group['users']).") AND CONCAT(`name`, ' ', `surname`) LIKE '%".$like."%' LIMIT 100")->fetch_all(MYSQLI_ASSOC), 'id');
}
echo '<div class="block2"><form class="search_form" method="get" action="'.URL.'/groups/adm/users.php"><input type="hidden" name="id" value="'.$id.'"/><input class="input2" type="search" name="search" value="'.$search.'" placeholder="'.lang('Имя','Ім\'я').'"/> <button class="button2" type="submit">'.icon('magnifying-glass').lang('Найти','Знайти').'</button></form></div>';
list($p, $cp, $start) = page_range(count($q), 20);
$link_p = $link.'&p='.$p.'&';
foreach (array_slice($q, $start, 20) as $u)
{
	$role = group_role($arr_group, $u);
	$menu = '';
	if ($u != $user_id && $role < $my)
	{
		if ($my == 3 && $role != 2) $menu .= a($link_p.'admin='.$u, icon('shield-star').lang('Назначить администратором','Призначити адміністратором'));
		if ($role != 1) $menu .= a($link_p.'moder='.$u, icon('shield-check').lang('Назначить модератором','Призначити модератором'));
		if ($role != 0) $menu .= a($link_p.'u='.$u, icon('user').lang('Сделать участником','Зробити учасником'));
		$menu .= a('/groups/adm/ban.php?id='.$id.'&ban_id='.$u, icon('prohibit').lang('Заблокировать','Заблокувати'))
			.a($link_p.'del='.$u, icon('user-minus').lang('Исключить','Виключити'))
			.a($link_p.'blacklist='.$u, icon('x-circle').lang('В черный список','До чорного списку'));
	}
	echo '<div class="block list_row">'.user_name($u).($role ? '<span class="label">'.group_role_name($role).'</span>' : '').(in_array($u, id_list($arr_group['banlist'])) ? '<span class="label label_red">'.lang('заблокирован','заблоковано').'</span>' : '').drop_menu($menu).'</div>';
}
navi($p, $cp, URL.$link.($search !== '' ? '&search='.urlencode(plain($search)) : '').'&');

require_once '../../incfiles/foot.php';
