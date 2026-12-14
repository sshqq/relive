<?php

// Сповіщення у журнал користувача. Собі та заблокованим не надсилається
// $from_id - інший відправник (для опублікованої пропозиції це номер спільноти)
function notify($for_id, $mod, $type, $refid, $from_id = 0) {
	global $user_id, $user;
	$for_id = (int)$for_id;
	if (!$for_id || $for_id == $user_id) return;
	if ($mod == 'group_avatar') return;
	// Повторне сповіщення про ту саму реакцію не дублюємо
	if ($type == 'like' && db_count("`notifications` WHERE `for_id` = '".$for_id."' AND `from_id` = '".(int)$user_id."' AND `mod` = '".esc($mod)."' AND `type` = 'like' AND `refid` = '".(int)$refid."'")) return;
	db_exec("INSERT INTO `notifications` SET `from_id` = ?, `sex` = ?, `for_id` = ?, `mod` = ?, `type` = ?, `refid` = ?, `time` = ?, `count` = 1, `new` = 1",
		array((int)($from_id ?: $user_id), (int)($user['sex'] ?? 1), $for_id, $mod, $type, (int)$refid, time()));
	db_exec("UPDATE `users` SET `notifications` = 1, `notifications_journal` = `notifications_journal` + 1 WHERE `id` = ?", array($for_id));
}

// Антифлуд: true, якщо користувач додавав запис у таблицю менше ніж 5 секунд тому
function is_flood($table, $seconds = 5, $field = 'user_id') {
	global $user_id;
	return db_count("`".$table."` WHERE `".$field."` = '".(int)$user_id."' AND `time` > '".(time() - $seconds)."'") > 0;
}
