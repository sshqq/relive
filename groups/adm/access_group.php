<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(2);
$id = (int)$arr_group['id'];
$link = '/groups/adm/access_group.php?id='.$id;

$fields = array(
	'type' => array(lang('Тип сообщества','Тип спільноти'), group_types()),
	'access_new_users' => array(lang('Вступление','Вступ'), array(lang('Свободное','Вільний'), lang('По заявке или приглашению администрации','За заявкою або запрошенням адміністрації'))),
	'access_wall' => array(lang('Публикуют записи','Публікують записи'), array(lang('Все пользователи','Усі користувачі'), lang('Только участники','Тільки учасники'), lang('Только администрация','Тільки адміністрація'), lang('Участники предлагают, администрация публикует','Учасники пропонують, адміністрація публікує'))),
	'access_comm' => array(lang('Комментируют записи','Коментують записи'), array(lang('Все пользователи','Усі користувачі'), lang('Только участники','Тільки учасники'), lang('Только администрация','Тільки адміністрація'))),
	'access_forum' => array(lang('Создают темы в обсуждениях','Створюють теми в обговореннях'), array(lang('Участники','Учасники'), lang('Только администрация','Тільки адміністрація'), lang('Обсуждения отключены','Обговорення вимкнено'))),
);
if (!empty($_POST['save']))
{
	foreach ($fields as $name => $f)
	{
		$value = (int)($_POST[$name] ?? 0);
		db_exec("UPDATE `groups` SET `".$name."` = ? WHERE `id` = ?", array(isset($f[1][$value]) ? $value : 0, $id));
	}
	$arr_group = group_get($id, true);
	$ok = lang('Изменения сохранены','Зміни збережено');
}

$title = lang('Доступ и модерация','Доступ і модерація');
require_once '../../incfiles/head.php';
group_adm_head($arr_group, $title);
echo err($err).ok($ok ?? '');

echo '<form class="js_form block form_page" method="post" action="'.URL.$link.'">';
foreach ($fields as $name => $f) echo '<label>'.$f[0].'<select class="input" name="'.$name.'">'.options($f[1], (int)$arr_group[$name]).'</select></label>';
echo '<input type="hidden" name="save" value="1"/><input class="button2" type="submit" value="'.lang('Сохранить','Зберегти').'"/></form>';

require_once '../../incfiles/foot.php';
