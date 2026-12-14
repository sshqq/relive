<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need(1);

// Повертає кількість подарунків у категорії та оновлює лічильник
$recount = function ($cat) { db_exec("UPDATE `gifts_cat` SET `count` = ? WHERE `id` = ?", array(db_count("`gifts` WHERE `cat` = '".(int)$cat."'"), $cat)); };
$arr_gift = db_row("SELECT * FROM `gifts` WHERE `id` = '".(int)($_GET['gift'] ?? 0)."' LIMIT 1");
$arr_cat = db_row("SELECT * FROM `gifts_cat` WHERE `id` = '".(int)($arr_gift['cat'] ?? ($_GET['cat'] ?? 0))."' LIMIT 1");
$id = (int)($arr_cat['id'] ?? 0);
$act = $_POST['act'] ?? '';
$ok = '';
$name_ua = text_limit(check($_POST['name_ua'] ?? ''), 100);
$name_ru = text_limit(check($_POST['name_ru'] ?? ''), 100);
if ($name_ru === '') $name_ru = $name_ua;
$money = max(0, (int)($_POST['money'] ?? 0));

if ($act == 'cat_new' || $act == 'cat_edit')
{
	if ($name_ua === '') $err = lang('Укажите название.','Вкажіть назву.');
	else $mysqli->query($act == 'cat_new' ? "INSERT INTO `gifts_cat` SET `name_ua` = '".$name_ua."', `name_ru` = '".$name_ru."'" : "UPDATE `gifts_cat` SET `name_ua` = '".$name_ua."', `name_ru` = '".$name_ru."' WHERE `id` = '".$id."' LIMIT 1");
}
else if ($act == 'cat_del' && $arr_cat)
{
	$mysqli->query("DELETE FROM `gifts` WHERE `cat` = '".$id."'");
	$mysqli->query("DELETE FROM `gifts_cat` WHERE `id` = '".$id."' LIMIT 1");
	if (is_dir(HOME.'/files/gifts/'.$id)) delete_dir(HOME.'/files/gifts/'.$id);
}
else if ($act == 'upload' && $arr_cat)
{
	foreach (upload_files('file') as $file)
	{
		if ($err = image_error($file)) break;
		$img = image_open($file['tmp_name']);
		$name = new_file_name();
		if (!$img || !make_dirs(HOME.'/files/gifts/'.$id) || !image_copy($img, 400, 400, false, HOME.'/files/gifts/'.$id.'/'.$name)) {$err = lang('Не удалось сохранить файл.','Не вдалося зберегти файл.'); break;}
		$mysqli->query("INSERT INTO `gifts` SET `name` = '".$name."', `money` = '".$money."', `cat` = '".$id."', `rating` = 0");
	}
	$recount($id);
}
else if ($act == 'gift_edit' && $arr_gift) $mysqli->query("UPDATE `gifts` SET `money` = '".$money."' WHERE `id` = '".$arr_gift['id']."' LIMIT 1");
else if ($act == 'gift_del' && $arr_gift)
{
	$mysqli->query("DELETE FROM `gifts` WHERE `id` = '".$arr_gift['id']."' LIMIT 1");
	@unlink(HOME.'/files/gifts/'.$id.'/'.basename($arr_gift['name']));
	$recount($id);
}
if ($act && !$err)
{
	admin_log('gifts', $act.' #'.($arr_gift['id'] ?? $id));
	go(URL.'/adm/gifts.php'.($id && $act != 'cat_del' ? '?cat='.$id : ''));
}

$title = lang('Управление подарками','Керування подарунками');
require_once '../incfiles/head.php';
$form = function ($act, $html, $button, $link, $attr = '') { return '<form class="js_form block form_page" method="post" action="'.URL.'/adm/gifts.php'.$link.'" enctype="multipart/form-data"><input type="hidden" name="act" value="'.$act.'"/>'.$html.'<input class="button2" '.$attr.' type="submit" value="'.$button.'"/></form>'; };
$names = function ($arr) { return '<label>'.lang('Название на украинском','Назва українською').'<input class="input" type="text" name="name_ua" maxlength="100" value="'.($arr['name_ua'] ?? '').'" required/></label><label>'.lang('Название на русском','Назва російською').'<input class="input" type="text" name="name_ru" maxlength="100" value="'.($arr['name_ru'] ?? '').'"/></label>'; };
if ($arr_gift) echo adm_title($title, '/adm/gifts.php?cat='.$id).err($err).'<div class="block"><img class="gift_big" src="'.URL.'/files/gifts/'.$id.'/'.$arr_gift['name'].'" alt=""/></div>'
	.$form('gift_edit', '<label>'.lang('Цена','Ціна').'<input class="input" type="number" min="0" name="money" value="'.(int)$arr_gift['money'].'"/></label>', lang('Сохранить','Зберегти'), '?gift='.$arr_gift['id'])
	.$form('gift_del', '<p>'.lang('Подарок исчезнет и у тех, кому его уже подарили.','Подарунок зникне і в тих, кому його вже подарували.').'</p>', lang('Удалить подарок','Видалити подарунок'), '?gift='.$arr_gift['id'], 'id="bg_orange"');
else if ($arr_cat)
{
	$all = db_count("`gifts` WHERE `cat` = '".$id."'");
	echo adm_title(lang($arr_cat['name_ru'], $arr_cat['name_ua']), '/adm/gifts.php').err($err)
		.$form('upload', '<label>'.lang('Изображения','Зображення').'<input class="input" type="file" name="file[]" accept="image/*" multiple required/></label><label>'.lang('Цена','Ціна').'<input class="input" type="number" min="0" name="money" value="0"/></label>', lang('Загрузить подарки','Завантажити подарунки'), '?cat='.$id);
	list($p, $cp, $start) = page_range($all, 40);
	if ($all)
	{
		echo '<div class="block gifts">';
		$res = $mysqli->query("SELECT * FROM `gifts` WHERE `cat` = '".$id."' ORDER BY `money`, `id` LIMIT ".$start.", 40");
		while ($arr = $res->fetch_assoc()) echo a('/adm/gifts.php?gift='.$arr['id'], '<img loading="lazy" src="'.URL.'/files/gifts/'.$id.'/'.$arr['name'].'" alt=""/><span class="label">'.(int)$arr['money'].'</span>', 'class="gift"');
		echo '</div>';
		navi($p, $cp, URL.'/adm/gifts.php?cat='.$id.'&');
	}
	echo '<div class="title">'.lang('Категория','Категорія').'</div>'.$form('cat_edit', $names($arr_cat), lang('Сохранить','Зберегти'), '?cat='.$id)
		.$form('cat_del', '<p>'.lang('Категория будет удалена вместе со всеми подарками.','Категорію буде видалено разом з усіма подарунками.').'</p>', lang('Удалить категорию','Видалити категорію'), '?cat='.$id, 'id="bg_orange"');
}
else
{
	echo adm_title($title).err($err).'<div class="content_block">';
	$res = $mysqli->query("SELECT * FROM `gifts_cat` ORDER BY `id`");
	while ($arr = $res->fetch_assoc()) echo a('/adm/gifts.php?cat='.$arr['id'], '<li>'.icon('gift').lang($arr['name_ru'], $arr['name_ua']).'<span>'.$arr['count'].'</span></li>');
	echo '</div><div class="title">'.lang('Новая категория','Нова категорія').'</div>'.$form('cat_new', $names(array()), lang('Создать','Створити'), '');
}

require_once '../incfiles/foot.php';
