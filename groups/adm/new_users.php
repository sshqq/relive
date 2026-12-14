<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(1);
$id = (int)$arr_group['id'];
$link = '/groups/adm/new_users.php?id='.$id;

$u = (int)($_GET['ok'] ?? ($_GET['no'] ?? 0));
if ($u && in_array($u, id_list($arr_group['new_users'])))
{
	if (!empty($_GET['ok'])) {group_user_add($arr_group, $u); notify($u, 'group', 'accept', $id);}
	else
	{
		$list = list_del($arr_group['new_users'], $u);
		db_exec("UPDATE `groups` SET `new_users` = ?, `count_new_users` = ? WHERE `id` = ?", array($list, count(id_list($list)), $id));
	}
	$ok = user_name3($u).' - '.(!empty($_GET['ok']) ? lang('заявка принята','заявку прийнято') : lang('заявка отклонена','заявку відхилено'));
	$arr_group = group_get($id, true);
}

$title = lang('Заявки на вступление','Заявки на вступ');
require_once '../../incfiles/head.php';
group_adm_head($arr_group, $title);
echo err($err).ok($ok ?? '');

$q = id_list($arr_group['new_users']);
if (!$q) echo empty_block(lang('Новых заявок нет','Нових заявок немає'), 'user-plus');
list($p, $cp, $start) = page_range(count($q), 20);
foreach (array_slice($q, $start, 20) as $u) echo '<div class="block list_row">'.user_name($u).a($link.'&ok='.$u, icon('check').lang('Принять','Прийняти'), 'class="button2"').a($link.'&no='.$u, icon('x').lang('Отклонить','Відхилити'), 'class="button2" id="bg_gray"').'</div>';
navi($p, $cp, URL.$link.'&');

require_once '../../incfiles/foot.php';
