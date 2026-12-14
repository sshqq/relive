<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$id = (int)($_GET['id'] ?? 0);
$arr_post = item_get('wall', $id);
if (!$arr_post || !item_can_view('wall', $arr_post)) go(URL.'/');

// Репост репосту посилається на першоджерело
if ($arr_post['type'] == 'repost') go(URL.'/wall/repost.php?id='.$arr_post['repost_id'].'&rid='.$id);
if ($arr_post['type'] == 'group_repost') go(URL.'/groups/wall/repost.php?id='.$arr_post['repost_id'].'&rid='.$id);

$arr_repost = item_get('wall', (int)($_GET['rid'] ?? 0));
if ($arr_repost && ($arr_repost['repost_id'] != $id || $arr_repost['type'] != 'repost' || !item_can_view('wall', $arr_repost))) $arr_repost = null;

if (!empty($_POST['form_repost']) && !($err = repost_make('wall', $arr_post, $arr_repost))) go(URL.'/?id='.$user_id);

$title = lang('Поделиться записью','Поділитися записом');
require_once '../incfiles/head.php';
echo '<div class="title">'.$title.'</div>';
repost_form('wall', $arr_post, URL.'/wall/repost.php?id='.$id.($arr_repost ? '&rid='.$arr_repost['id'] : ''));
require_once '../incfiles/foot.php';
