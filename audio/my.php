<?php

// Власний список відтворення для плеєра у шапці
require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id) || $ajax_query == false) go(URL.'/');

$q = array_slice(id_list(playlist_get($user_id)['tracks']), 0, 100);
if (!$q) echo '<div class="time">'.lang('Список пуст','Список порожній').'. <a href="'.URL.'/audio/search.php" onclick="Page.Go(this.href); return false">'.lang('Найти музыку','Знайти музику').'</a></div>';
foreach ($q as $track) echo track($track);
