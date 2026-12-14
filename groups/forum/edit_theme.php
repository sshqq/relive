<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$id = (int)($_GET['id'] ?? 0);
list($arr_theme, $arr_group) = forum_theme($id);
if (!forum_theme_can_edit($arr_theme, $arr_group)) go(URL.'/groups/forum/theme.php?id='.$id);

if (!empty($_GET['del']))
{
	db_exec("DELETE FROM `groups_forum` WHERE `id` = ?", array($id));
	db_exec("DELETE FROM `groups_forum_post` WHERE `tid` = ?", array($id));
	db_exec("UPDATE `groups` SET `count_forum` = ? WHERE `id` = ?", array(db_count("`groups_forum` WHERE `group_id` = '".(int)$arr_group['id']."'"), $arr_group['id']));
	go(URL.'/groups/forum/?id='.$arr_group['id']);
}
foreach (array('photo' => 'photos', 'audio' => 'audio') as $get => $type)
{
	if (empty($_GET['del_'.$get])) continue;
	db_exec("UPDATE `groups_forum` SET `".$type."` = ? WHERE `id` = ?", array(str_replace('|'.$_GET['del_'.$get].'|', '', (string)$arr_theme[$type]), $id));
	if ($ajax == 'del') exit;
	go(URL.'/groups/forum/edit_theme.php?id='.$id);
}
if (isset($_POST['title']))
{
	$name = text_limit(check($_POST['title']), 200);
	$text = text_limit(check($_POST['text'] ?? ''), 10000);
	if ($name !== '' && $text !== '') {$mysqli->query("UPDATE `groups_forum` SET `title` = '".$name."', `text` = '".$text."' WHERE `id` = '".$id."' LIMIT 1"); go(URL.'/groups/forum/theme.php?id='.$id);}
	$err = lang('Укажите название и текст темы.','Вкажіть назву і текст теми.');
}

$title = lang('Редактирование темы','Редагування теми');
require_once '../../incfiles/head.php';
$link = URL.'/groups/forum/edit_theme.php?id='.$id;
$dir = $arr_theme['from_group'] > 0 ? 'groups/wall/'.$arr_theme['group_id'] : 'wall/'.$arr_theme['user_id'];
echo title_back('/groups/forum/theme.php?id='.$id, $title).err($err).'<div class="block2"><form class="js_form" method="post" action="'.$link.'">
	<label>'.lang('Название','Назва').'<input class="input" type="text" name="title" maxlength="200" value="'.$arr_theme['title'].'" required/></label>
	<label>'.lang('Текст','Текст').'<textarea id="textarea" class="input" name="text" rows="6" maxlength="10000" required>'.no_tags($arr_theme['text']).'</textarea></label>
	'.attach_preview($arr_theme['photos'], $dir.'/photos', '', '', $arr_theme['audio'], $link.'&').'
	<div class="form_panel"><input class="button2" type="submit" value="'.lang('Сохранить','Зберегти').'"/>
	<a class="button2" id="bg_orange" href="'.$link.'&del=1" onclick="if (confirm(\''.lang('Удалить тему со всеми ответами?','Видалити тему з усіма відповідями?').'\')) Page.Go(this.href); return false">'.lang('Удалить тему','Видалити тему').'</a></div>
	</form></div>';

require_once '../../incfiles/foot.php';
