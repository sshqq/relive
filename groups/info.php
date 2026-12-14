<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');

$title = $arr_group['name'].' :: '.lang('Информация','Інформація');
require_once '../incfiles/head.php';
group_access($arr_group);

$arr_category = db_row("SELECT * FROM `groups_category` WHERE `id` = '".(int)$arr_group['category']."' LIMIT 1");
echo title_back('/groups/?id='.$id, $arr_group['name']).'<div class="block">'
	.info_row(lang('Тип','Тип'), $arr_group['type'] == 1 ? lang('закрытое сообщество','закрита спільнота') : lang('открытое сообщество','відкрита спільнота'))
	.info_row(lang('Тематика','Тематика'), $arr_category ? lang($arr_category['ru_name'], $arr_category['ua_name']) : '')
	.info_row(lang('Город','Місто'), city_text($arr_group))
	.info_row(lang('Сайт','Сайт'), site_link($arr_group['url']))
	.info_row(lang('Владелец','Власник'), a('/?id='.$arr_group['user_id'], user_name3($arr_group['user_id'])))
	.info_row(lang('Дата создания','Дата створення'), date('d.m.Y', $arr_group['time'])).'</div>';
if (!empty($arr_group['about'])) echo '<div class="title">'.lang('О сообществе','Про спільноту').'</div><div class="block post_text">'.links(smiles($arr_group['about'])).'</div>';

require_once '../incfiles/foot.php';
