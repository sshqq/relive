<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$id = (int)($_GET['id'] ?? 0);
$arr_group = group_get($id);
if (!$arr_group['id']) go(URL.'/groups/all_groups.php');
if (!group_member($arr_group) || group_banned($arr_group) || $arr_group['access_wall'] != 3) go(URL.'/groups/?id='.$id);

$where = "`groups_wall_moder` WHERE `group_id` = '".$id."' AND `user_id` = '".$user_id."'";
if (!empty($_POST['form_wall']))
{
	if (db_count($where) >= 10) $err = lang('На рассмотрении уже 10 Ваших записей. Дождитесь решения.','На розгляді вже 10 Ваших записів. Дочекайтеся рішення.');
	else $err = wall_publish('moder', $id);
}
else if (!empty($_GET['del_post'])) group_moder_del($id, db_row("SELECT * FROM ".$where." AND `id` = '".(int)$_GET['del_post']."' LIMIT 1"));

$title = lang('Предложить запись','Запропонувати запис');
require_once '../../incfiles/head.php';

echo '<div class="title"><a class="title_a_img" href="'.URL.'/groups/?id='.$id.'" onclick="Page.Go(this.href); return false">'.icon('arrow-left').'</a>'.$arr_group['name'].' '.icon('caret-right').' '.$title.'</div>
	<div class="note">'.icon('info').' '.lang('Запись появится в сообществе после проверки администрацией.','Запис з\'явиться у спільноті після перевірки адміністрацією.').'</div>'
	.wall_form(URL.'/groups/wall/add.php?id='.$id, URL.'/groups/wall/upload.php?from='.$id);

echo '<div id="content_wall">'.err($err).'<div class="title">'.lang('На рассмотрении','На розгляді').'</div>';
$res = $mysqli->query("SELECT * FROM ".$where." ORDER BY `time` DESC LIMIT 10");
if ($res->num_rows == 0) echo empty_block(lang('Предложенных записей нет','Запропонованих записів немає'), 'clock');
while ($arr = $res->fetch_assoc()) echo group_moder_post($arr, '<a class="button2" id="bg_orange" href="'.URL.'/groups/wall/add.php?id='.$id.'&del_post='.$arr['id'].'" onclick="Page.Go(this.href); return false">'.lang('Удалить','Видалити').'</a>');
echo '</div>';

require_once '../../incfiles/foot.php';
