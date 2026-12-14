<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id)) go(URL.'/');

$id = (int)($_GET['id'] ?? 0);
if (!db_count("`audio` WHERE `id` = '".$id."'")) $text = lang('Трек не найден','Трек не знайдено');
else if (playlist_add($user_id, $id)) $text = lang('Трек добавлен к Вашим аудиозаписям','Трек додано до Ваших аудіозаписів');
else $text = lang('Этот трек уже есть в Ваших аудиозаписях','Цей трек вже є у Ваших аудіозаписах');

if ($ajax_query == false) go(URL.'/audio/?id='.$user_id);
echo $text;
