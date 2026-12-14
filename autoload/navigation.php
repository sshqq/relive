<?php

// Попередній / наступний елемент по колу
function p($page, $count_page, $link) {
	echo '<a class="knop" href="'.$link.'n='.($page - 1 >= 1 ? $page - 1 : $count_page).'" title="'.lang('Назад','Назад').'" onclick="Page.Go(this.href); return false">'.icon('caret-left').'</a>';
}

function n($page, $count_page, $link) {
	echo '<a class="knop" href="'.$link.'n='.($page + 1 <= $count_page ? $page + 1 : 1).'" title="'.lang('Вперед','Вперед').'" onclick="Page.Go(this.href); return false">'.icon('caret-right').'</a>';
}

function navi($page, $pages, $link, $js = 'Page.Go') {
	if ($pages <= 1) return;
	echo '<div class="navi">';
	for ($k = 1; $k <= $pages; $k++)
	{
		if ($k != 1 && $k != $pages && abs($page - $k) > 2) continue;
		if ($k == $pages && $page < $pages - 3) echo ' <u>...</u> ';
		if ($k == $page) echo ' <b>'.$k.'</b> ';
		else echo ' <a href="'.$link.'p='.$k.'" onclick="'.$js.'(this.href); return false">'.$k.'</a> ';
		if ($k == 1 && $page > 4) echo ' <u>...</u> ';
	}
	echo '</div>';
}

function navi_window($page, $pages, $link) {
	navi($page, $pages, $link, 'FormContent.Go');
}

// "1 з 10" зі стрілками для перегляду фото
function photo_nav($n, $count, $link) {
	if ($count < 2) return;
	echo '<div class="photo_nav">';
	p($n, $count, $link);
	echo '<b>'.$n.' '.lang('из','з').' '.$count.'</b>';
	n($n, $count, $link);
	echo '</div>';
}
