<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

adm_need(1);
if (!empty($_GET['del'])) {db_exec("DELETE FROM `users_new` WHERE `id` = ?", array((int)$_GET['del'])); admin_log('reg_del', '#'.(int)$_GET['del']); go(URL.'/adm/users_reg.php');}

$title = lang('Проходят регистрацию','Проходять реєстрацію');
require_once '../incfiles/head.php';
echo adm_title($title).'<div class="note">'.lang('Эти люди получили письмо с паролем, но еще не вошли на сайт.','Ці люди отримали лист із паролем, але ще не увійшли на сайт.').'</div>';
$all = db_count("`users_new`");
if ($all == 0) echo empty_block(lang('Никого нет','Нікого немає'), 'user-plus');
list($p, $cp, $start) = page_range($all, 20);
$res = $mysqli->query("SELECT * FROM `users_new` ORDER BY `regtime` DESC LIMIT ".$start.", 20");
while ($arr = $res->fetch_assoc()) echo '<div class="block list_row"><div><b>'.$arr['name'].' '.$arr['surname'].'</b><br/>'.$arr['mail'].', '.vtime($arr['regtime']).'</div>'.a('/adm/users_reg.php?del='.$arr['id'], icon('trash'), 'class="button3" title="'.lang('Удалить','Видалити').'"').'</div>';
navi($p, $cp, URL.'/adm/users_reg.php?');

require_once '../incfiles/foot.php';
