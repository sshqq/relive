<?php

require_once '../incfiles/core.php';
require_once '../incfiles/func.php';
require_once '../incfiles/auth.php';
require_once '../incfiles/user.php';

if (empty($user_id) || $ajax_query == false) go(URL.'/');

$cats = array(1 => lang('Действия','Дії'), lang('Драки/Оружие','Бійки/Зброя'), lang('Еда/Алкоголь','Їжа/Алкоголь'), lang('Животные','Тварини'), lang('Любовь','Кохання'), lang('Надписи','Написи'), lang('Разное','Різне'), lang('Техника','Техніка'), 'Спорт', 'Добро/Зло', lang('Жесты','Жести'), lang('Музыка','Музика'), lang('Эмоции','Емоції'), lang('Цветы','Квіти'), lang('Персонажи','Персонажі'), 'Дурдом');
$cat = (int)($_GET['cat'] ?? 13);
if (!isset($cats[$cat])) $cat = 13;

echo '<div class="smiles_box"><div class="title"><a class="right" href="#" title="'.lang('Закрыть','Закрити').'" onclick="FormContent.Close(); return false">'.icon('x').'</a>'.lang('Смайлы','Смайли').'</div><div class="tabs">';
foreach ($cats as $n => $name) echo '<a'.($n == $cat ? ' class="tab_on"' : '').' href="'.URL.'/ajax/smiles.php?cat='.$n.'" onclick="FormContent.Go(this.href); return false">'.$name.'</a>';
echo '</div><div class="smiles_list">';

$all = db_count("`smiles` WHERE `dir_id` = '".$cat."'");
list($p, $cp, $start) = page_range($all, 30);
$res = $mysqli->query("SELECT * FROM `smiles` WHERE `dir_id` = '".$cat."' ORDER BY `id` LIMIT ".$start.", 30");
while ($arr = $res->fetch_assoc()) echo '<img loading="lazy" src="'.URL.'/design/smiles/'.$arr['dir_id'].'/'.$arr['lat_name'].'.gif" alt=".'.$arr['lat_name'].'." title="'.$arr['rus_name'].'" onclick="clc(this.alt)"/>';
echo '</div>';
navi_window($p, $cp, URL.'/ajax/smiles.php?cat='.$cat.'&');
echo '</div>';
