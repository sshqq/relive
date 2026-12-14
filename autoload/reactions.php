<?php

/*
 * Реакції на записи, фото, аватарки та відео.
 * Поля ulike/clike старих таблиць лишаються основними: у них список і кількість тих, хто відреагував.
 * Тип реакції зберігається у таблиці reactions; лайки без запису в ній - звичайне "Подобається".
 */

function reaction_types() {
	return array(
		'like'  => array('heart', lang('Нравится','Подобається')),
		'fire'  => array('fire', lang('Огонь','Вогонь')),
		'haha'  => array('smiley', lang('Смешно','Смішно')),
		'wow'   => array('smiley-x-eyes', lang('Вау','Вау')),
		'sad'   => array('smiley-sad', lang('Грустно','Сумно')),
		'angry' => array('smiley-angry', lang('Злюсь','Злюся')),
	);
}

function reaction_my($mod, $id) {
	global $user_id;
	$row = db_row("SELECT `type` FROM `reactions` WHERE `mod` = '".esc($mod)."' AND `item_id` = '".(int)$id."' AND `user_id` = '".(int)$user_id."' LIMIT 1");
	return $row ? $row['type'] : 'like';
}

// Кнопка реакції: натискання ставить або знімає "Подобається", наведення відкриває вибір
function reaction_button($mod, $arr) {
	global $user_id;
	if (!$arr) return '';
	$info = item_mods()[$mod];
	$types = reaction_types();
	$id = (int)$arr['id'];
	$own = $mod == 'group_wall' ? ($arr['user_id'] == $user_id && $arr['from_group'] == 0) : ($mod != 'group_avatar' && $arr['user_id'] == $user_id);
	$who = URL.'/'.$info['path'].'/show_like.php?id='.$id;
	$count = $arr['clike'] > 0 ? '<a class="reaction_count" href="'.$who.'" title="'.lang('Кто отреагировал','Хто відреагував').'" onclick="Page.Go(this.href); return false"><b>'.(int)$arr['clike'].'</b></a>' : '';

	if (empty($user_id) || $own) return '<span class="crl reaction"><a href="'.$who.'" onclick="Page.Go(this.href); return false">'.icon('heart').'</a>'.$count.'</span>';

	$my = in_array($user_id, id_list($arr['ulike'])) ? reaction_my($mod, $id) : '';
	if ($my && !isset($types[$my])) $my = 'like';
	$box = 'like_'.$mod.'_'.$id;
	$like = URL.'/'.$info['path'].'/like.php?id='.$id;
	$html = '<span class="reaction_box" id="'.$box.'"><span class="crl reaction"><a class="reaction_main'.($my ? ' reaction_on reaction_'.$my : '').'" href="'.$like.($my ? '&type='.$my : '').'" title="'.($my ? $types[$my][1] : $types['like'][1]).'" onclick="Like.Go(this.href,\''.$box.'\'); return false">'.icon($my ? $types[$my][0] : 'heart').'</a>'.$count.'</span><span class="reaction_list">';
	foreach ($types as $type => $t) $html .= '<a class="reaction_'.$type.($my == $type ? ' reaction_on' : '').'" href="'.$like.'&type='.$type.'" title="'.$t[1].'" onclick="Like.Go(this.href,\''.$box.'\'); return false">'.icon($t[0]).'</a>';
	return $html.'</span></span>';
}

// Ставить, змінює або знімає (якщо така вже стоїть) реакцію
function reaction_set($mod, $arr, $type, $only_add = false) {
	global $mysqli, $user_id;
	$table = item_mods()[$mod]['table'];
	$id = (int)$arr['id'];
	$had = in_array($user_id, id_list($arr['ulike']));

	if ($had && $only_add) return false;
	if ($had && reaction_my($mod, $id) == $type)
	{
		db_exec("UPDATE `".$table."` SET `ulike` = REPLACE(`ulike`, ?, ''), `clike` = GREATEST(`clike` - 1, 0) WHERE `id` = ? AND `ulike` LIKE ?", array('|'.$user_id.'|', $id, '%|'.$user_id.'|%'));
		db_exec("DELETE FROM `reactions` WHERE `mod` = ? AND `item_id` = ? AND `user_id` = ?", array($mod, $id, $user_id));
		return false;
	}
	if (!$had) db_exec("UPDATE `".$table."` SET `ulike` = CONCAT(?, IFNULL(`ulike`, '')), `clike` = `clike` + 1 WHERE `id` = ? AND IFNULL(`ulike`, '') NOT LIKE ?", array('|'.$user_id.'|', $id, '%|'.$user_id.'|%'));
	db_exec("INSERT INTO `reactions` (`mod`, `item_id`, `user_id`, `type`, `time`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `type` = VALUES(`type`), `time` = VALUES(`time`)", array($mod, $id, $user_id, $type, time()));
	return !$had;
}

// Реакція на репост передається і першоджерелу, а на запис "оновив аватарку" - самій аватарці
function reaction_spread($mod, $arr, $type) {
	global $user_id;
	if ($mod != 'wall' && $mod != 'group_wall') return;

	if ($arr['type'] == 'repost' || $arr['type'] == 'group_repost')
	{
		$src_mod = $arr['type'] == 'group_repost' ? 'group_wall' : $mod;
		$src = item_get($src_mod, $arr['repost_id']);
		if ($src && $src['user_id'] != $user_id && item_can_view($src_mod, $src))
		{
			reaction_set($src_mod, $src, $type, true);
			if ($src['type'] == 'update_avatar') reaction_spread($src_mod, $src, $type);
		}
	}
	else if ($arr['type'] == 'update_avatar')
	{
		if ($mod == 'wall') $ava = db_row("SELECT * FROM `avatars` WHERE `name` = '".esc($arr['photos'])."' AND `user_id` = '".(int)$arr['user_id']."' LIMIT 1");
		else $ava = db_row("SELECT * FROM `groups_avatars` WHERE `name` = '".esc($arr['photos'])."' AND `group_id` = '".(int)$arr['wall_id']."' LIMIT 1");
		if ($ava && ($mod != 'wall' || $ava['user_id'] != $user_id)) reaction_set($mod == 'wall' ? 'avatar' : 'group_avatar', $ava, $type, true);
	}
}

// Обробник */like.php
function reaction_request($mod) {
	global $user_id, $ajax_query;
	if (empty($user_id)) go(URL.'/');

	$id = (int)($_GET['id'] ?? 0);
	$type = $_GET['type'] ?? 'like';
	$arr = item_get($mod, $id);
	if (!$arr || !item_can_view($mod, $arr) || !isset(reaction_types()[$type])) go(URL.'/');
	if ($mod == 'group_wall' && group_banned(item_group($mod, $arr))) go(URL.'/');

	$owner = $mod == 'group_avatar' || ($mod == 'group_wall' && $arr['from_group'] == 1) ? 0 : (int)$arr['user_id'];
	if ($owner != $user_id && ($owner == 0 || user_get($owner)['ban'] != 1))
	{
		if (reaction_set($mod, $arr, $type))
		{
			if ($owner) notify($owner, $mod, 'like', $id);
			reaction_spread($mod, $arr, $type);
		}
	}

	if ($ajax_query == false) go(URL.'/'.item_mods()[$mod]['view'].$id);
	echo reaction_inner(reaction_button($mod, item_get($mod, $id)));
}

// Вміст кнопки без зовнішнього контейнера, який лишається на сторінці
function reaction_inner($html) {
	return preg_replace('/^<span class="reaction_box"[^>]*>(.*)<\/span>$/s', '$1', $html);
}

// Сторінка */show_like.php: хто і як відреагував
function reaction_page($mod, $arr) {
	global $mysqli;
	$info = item_mods()[$mod];
	$types = reaction_types();
	$id = (int)$arr['id'];

	$map = array();
	$res = $mysqli->query("SELECT `user_id`, `type` FROM `reactions` WHERE `mod` = '".$mod."' AND `item_id` = '".$id."'");
	while ($row = $res->fetch_assoc()) $map[$row['user_id']] = $row['type'];

	$users = id_list($arr['ulike']);
	$counts = array();
	foreach ($users as $uid) {$t = $map[$uid] ?? 'like'; if (!isset($types[$t])) $t = 'like'; $map[$uid] = $t; $counts[$t] = ($counts[$t] ?? 0) + 1;}

	$link = URL.'/'.$info['path'].'/show_like.php?id='.$id;
	$type = $_GET['type'] ?? '';
	if (!isset($types[$type])) $type = '';

	echo '<div class="title"><div class="right">'.count($users).'</div>'.lang('Реакции','Реакції').'</div>';
	if (count($counts) > 0)
	{
		echo '<div class="tabs"><a '.($type == '' ? 'class="tab_on"' : '').' href="'.$link.'" onclick="Page.Go(this.href); return false">'.lang('Все','Усі').' <b>'.count($users).'</b></a>';
		foreach ($types as $key => $t) if (!empty($counts[$key])) echo '<a class="reaction_'.$key.($type == $key ? ' tab_on' : '').'" href="'.$link.'&type='.$key.'" onclick="Page.Go(this.href); return false" title="'.$t[1].'">'.icon($t[0]).' <b>'.$counts[$key].'</b></a>';
		echo '</div>';
	}
	if ($type) $users = array_values(array_filter($users, function ($uid) use ($map, $type) { return $map[$uid] == $type; }));
	if (!$users) {echo empty_block(lang('Пока никто не отреагировал','Поки ніхто не відреагував'), 'heart'); return;}

	list($p, $cp, $start) = page_range(count($users), 20);
	foreach (array_slice($users, $start, 20) as $uid) echo '<div class="block list_row"><div class="right reaction_'.$map[$uid].'">'.icon($types[$map[$uid]][0], 'icon_big').'</div>'.user_name($uid).'</div>';
	navi($p, $cp, $link.($type ? '&type='.$type : '').'&');
}

// Сторінка */show_repost.php
function repost_page($arr, $link) {
	$users = id_list($arr['urepost']);
	echo '<div class="title"><div class="right">'.count($users).'</div>'.lang('Репосты','Репости').'</div>';
	if (!$users) {echo empty_block(lang('Этой записью еще не делились','Цим записом ще не ділилися'), 'share-fat'); return;}
	list($p, $cp, $start) = page_range(count($users), 20);
	foreach (array_slice($users, $start, 20) as $uid) echo '<div class="block list_row">'.user_name($uid).'</div>';
	navi($p, $cp, $link);
}
