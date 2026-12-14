<?php

require_once '../../incfiles/core.php';
require_once '../../incfiles/func.php';
require_once '../../incfiles/auth.php';
require_once '../../incfiles/user.php';

$arr_group = group_need(1);
$id = (int)$arr_group['id'];
$link = '/groups/adm/moder_wall.php?id='.$id;

$arr_post = db_row("SELECT * FROM `groups_wall_moder` WHERE `id` = '".(int)($_GET['add'] ?? ($_GET['del_post'] ?? 0))."' AND `group_id` = '".$id."' LIMIT 1");
if ($arr_post && !empty($_GET['add']))
{
	db_exec("INSERT INTO `groups_wall` SET `user_id` = ?, `from_group` = 1, `from_user` = ?, `from_anonim` = ?, `wall_id` = ?, `repost_id` = 0, `type` = 'post', `text` = ?, `photos` = ?, `video` = ?, `audio` = ?, `ulike` = '', `urepost` = '', `time` = ?",
		array($user_id, $arr_post['user_id'], ($_GET['anonim'] ?? '') == 'yes' ? 1 : 0, $id, $arr_post['text'], $arr_post['photos'], (string)$arr_post['video'], $arr_post['audio'], time()));
	$post_id = (int)$mysqli->insert_id;
	db_exec("UPDATE `groups` SET `count_wall` = `count_wall` + 1 WHERE `id` = ?", array($id));
	attach_to_group($arr_post['photos'], $arr_post['video'], $arr_post['user_id'], $id);
	notify($arr_post['user_id'], 'group_wall', 'moder', $post_id, $id);
	$ok = lang('Запись опубликована','Запис опубліковано');
}
if ($arr_post) {group_moder_del($id, $arr_post); $arr_group = group_get($id, true);}
if ($arr_post && !empty($_GET['del_post'])) $ok = lang('Запись отклонена','Запис відхилено');

$title = lang('Предложенные записи','Запропоновані записи');
require_once '../../incfiles/head.php';
group_adm_head($arr_group, $title);
echo err($err).ok($ok ?? '');

$all = db_count("`groups_wall_moder` WHERE `group_id` = '".$id."'");
if ($all == 0) echo empty_block(lang('Предложенных записей нет','Запропонованих записів немає'), 'note-pencil');
list($p, $cp, $start) = page_range($all, 10);
$res = $mysqli->query("SELECT * FROM `groups_wall_moder` WHERE `group_id` = '".$id."' ORDER BY `time` ASC LIMIT ".$start.", 10");
while ($arr = $res->fetch_assoc()) echo group_moder_post($arr, a($link.'&add='.$arr['id'], lang('Опубликовать','Опублікувати'), 'class="button2"').' '.a($link.'&add='.$arr['id'].'&anonim=yes', lang('Без имени автора','Без імені автора'), 'class="button2" id="bg_gray"').' '.a($link.'&del_post='.$arr['id'], lang('Отклонить','Відхилити'), 'class="button2" id="bg_orange"'));
navi($p, $cp, URL.$link.'&');

require_once '../../incfiles/foot.php';
