<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(2);
$id = (int)$arr_group['id'];
$link = '/groups/adm/blacklist.php?id='.$id;

if (!empty($_GET['del']))
{
	db_exec("UPDATE `groups` SET `blacklist` = ? WHERE `id` = ?", array(list_del($arr_group['blacklist'], $_GET['del']), $id));
	$arr_group = group_get($id, true);
}

$title = lang('Черный список','Чорний список');
require_once '../../incfiles/head.php';
group_adm_head($arr_group, $title);
echo err($err).ok($ok ?? '');

$q = id_list($arr_group['blacklist']);
if (!$q) echo empty_block(lang('Список пуст','Список порожній'), 'user-minus');
list($p, $cp, $start) = page_range(count($q), 20);
foreach (array_slice($q, $start, 20) as $u) echo '<div class="block list_row">'.user_name($u).a($link.'&del='.$u, lang('Убрать из списка','Прибрати зі списку'), 'class="button2" id="bg_gray"').'</div>';
navi($p, $cp, URL.$link.'&');

require_once '../../incfiles/foot.php';
