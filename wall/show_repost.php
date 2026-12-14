<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

$arr_item = item_get('wall', (int)($_GET['id'] ?? 0));
if (!$arr_item || !item_can_view('wall', $arr_item)) go(URL.'/');

$title = lang('Репосты','Репости');
require_once '../incfiles/head.php';
repost_page($arr_item, URL.'/wall/show_repost.php?id='.$arr_item['id'].'&');
echo '<div class="block"><a class="button2" href="'.post_link('wall', $arr_item).'" onclick="Page.Go(this.href); return false">Назад</a></div>';
require_once '../incfiles/foot.php';
