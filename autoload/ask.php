<?php

// "Запитай мене": видалення та лічильники
function ask_recount($id) {
	$id = (int)$id;
	db_exec("UPDATE `ask` SET `count_new` = ? WHERE `user_id` = ?", array(db_count("`ask_msg` WHERE `ask_id` = '".$id."' AND `new` = 1"), $id));
	db_exec("UPDATE `users` SET `count_ask` = ? WHERE `id` = ?", array(db_count("`ask_msg` WHERE `ask_id` = '".$id."' AND `new` = 0"), $id));
}

function ask_del($msg_id, $id) {
	db_exec("DELETE FROM `ask_msg` WHERE `id` = ? AND `ask_id` = ?", array($msg_id, $id));
	ask_recount($id);
}
