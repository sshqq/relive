<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(2);
$id = (int)$arr_group['id'];
$link = '/groups/adm/edit_group.php?id='.$id;

if (isset($_POST['name']))
{
	$name = text_limit(check($_POST['name']), 200);
	$status = text_limit(check($_POST['status'] ?? ''), 500);
	$url = site_url(text_limit($_POST['url'] ?? '', 100));
	$about = text_limit(check($_POST['about'] ?? ''), 10000);
	$category = (int)($_POST['category'] ?? 0);
	if (!db_count("`groups_category` WHERE `id` = '".$category."'")) $category = 0;
	list($region, $city) = region_post();
	if ($name === '') $err = lang('Укажите название.','Вкажіть назву.');
	else if (trim($_POST['url'] ?? '') !== '' && $url === '') $err = lang('Адрес сайта указан неправильно.','Адресу сайту вказано неправильно.');
	else
	{
		$mysqli->query("UPDATE `groups` SET `name` = '".$name."', `status` = '".$status."', `url` = '".esc(h($url))."', `region` = '".$region."', `city` = '".$city."', `category` = '".$category."', `about` = '".$about."' WHERE `id` = '".$id."'");
		$arr_group = group_get($id, true);
		$ok = lang('Изменения сохранены','Зміни збережено');
	}
}

$title = lang('Информация о сообществе','Інформація про спільноту');
require_once '../../incfiles/head.php';
group_adm_head($arr_group, $title);
echo err($err).ok($ok ?? '');

$categories = array(0 => lang('Выбрать','Вибрати'));
$res = $mysqli->query("SELECT * FROM `groups_category` ORDER BY `id`");
while ($arr = $res->fetch_assoc()) $categories[$arr['id']] = lang($arr['ru_name'], $arr['ua_name']);

echo '<form class="js_form block form_page" method="post" action="'.URL.$link.'">
	<label>'.lang('Название','Назва').'<input class="input" type="text" name="name" maxlength="200" value="'.$arr_group['name'].'" required/></label>
	<label>'.lang('Приветствие','Привітання').'<input class="input" type="text" name="status" maxlength="500" value="'.$arr_group['status'].'"/></label>
	<label>'.lang('Сайт','Сайт').'<input class="input" type="url" name="url" maxlength="100" value="'.$arr_group['url'].'" placeholder="https://"/></label>
	<label>'.lang('Область','Область').'<select class="input" name="region">'.options(regions(), (int)$arr_group['region']).'</select></label>
	<label>'.lang('Город','Місто').'<input class="input" name="city" type="text" maxlength="100" value="'.$arr_group['city'].'"/></label>
	<label>'.lang('Тематика','Тематика').'<select class="input" name="category">'.options($categories, (int)$arr_group['category']).'</select></label>
	<label>'.lang('О сообществе','Про спільноту').'<textarea class="input" name="about" rows="6" maxlength="10000">'.no_tags($arr_group['about']).'</textarea></label>
	<input class="button2" type="submit" value="'.lang('Сохранить','Зберегти').'"/>
	</form>';

require_once '../../incfiles/foot.php';
