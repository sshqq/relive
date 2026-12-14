<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(1);
$id = (int)$arr_group['id'];
$admin = group_role($arr_group) >= 2 || is_admin();

$title = $arr_group['name'].' :: '.lang('Управление','Керування');
require_once '../../incfiles/head.php';
echo title_back('/groups/?id='.$id, $arr_group['name'].' '.icon('caret-right').' '.lang('Управление','Керування')).'<div class="content_block">';

$n = function ($count) { return $count > 0 ? '<span><b>'.$count.'</b></span>' : ''; };
$menu = array();
if ($admin) $menu = array(
	array('/groups/adm/edit_group.php', 'pencil-simple', lang('Информация о сообществе','Інформація про спільноту')),
	array('/groups/avatars/', 'camera', lang('Аватарка','Аватарка')),
	array('/groups/adm/access_group.php', 'lock-simple', lang('Доступ и модерация','Доступ і модерація')),
	array('/groups/adm/users.php', 'users', lang('Участники и роли','Учасники та ролі')));
$menu[] = array('/groups/adm/moder_wall.php', 'note-pencil', lang('Предложенные записи','Запропоновані записи').$n($arr_group['count_moder_wall']));
$menu[] = array('/groups/adm/new_users.php', 'user-plus', lang('Заявки на вступление','Заявки на вступ').$n($arr_group['count_new_users']));
$menu[] = array('/groups/adm/banlist.php', 'prohibit', lang('Временно заблокированные','Тимчасово заблоковані').$n(count(id_list($arr_group['banlist']))));
if ($admin)
{
	$menu[] = array('/groups/adm/blacklist.php', 'user-minus', lang('Черный список','Чорний список').$n(count(id_list($arr_group['blacklist']))));
	$menu[] = array('/groups/adm/wall_photos.php', 'images', lang('Вложения','Вкладення').$n($arr_group['count_wall_photos']));
}
foreach ($menu as $m) echo a($m[0].'?id='.$id, '<li>'.icon($m[1]).$m[2].'</li>');
echo '</div>';

require_once '../../incfiles/foot.php';
