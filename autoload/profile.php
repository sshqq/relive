<?php

/*
 * Дані сторінки користувача. Кожен розділ показується відповідно до налаштувань приватності.
 */

function user_birthday($arr_user) {
	if (empty($arr_user['day']) || empty($arr_user['month'])) return '';
	$text = $arr_user['day'].' '.mb_strtolower(hb($arr_user['month']));
	if ($arr_user['hide_year'] == 0 && $arr_user['year']) $text .= ' '.$arr_user['year'].' ('.age($arr_user['day'], $arr_user['month'], $arr_user['year']).')';
	return $text;
}

// Коротко на головній сторінці профілю
function user_info_short($arr_user) {
	$html = '';
	if (user_can_view($arr_user, 'info')) $html .= info_row(lang('Город','Місто'), $arr_user['city'])
		.info_row(lang('День рождения','День народження'), user_birthday($arr_user))
		.info_row(lang('Семейное положение','Сімейний стан'), (string)sp($arr_user['family'], $arr_user['sex']))
		.info_row(lang('Работа','Робота'), $arr_user['work'])
		.info_row(lang('Учеба','Навчання'), $arr_user['study']);
	if (user_can_view($arr_user, 'contacts')) $html .= info_row(lang('Сайт','Сайт'), site_link($arr_user['site']));
	return $html;
}

function user_info_full($arr_user) {
	global $user_id;
	$own = !empty($user_id) && $user_id == $arr_user['id'];
	$blocks = array();
	if (user_can_view($arr_user, 'info'))
	{
		$blocks['info'] = array(lang('Личные данные','Особисті дані'), info_row(lang('Пол','Стать'), $arr_user['sex'] == 2 ? lang('женский','жіноча') : lang('мужской','чоловіча'))
			.info_row(lang('Город','Місто'), city_text($arr_user))
			.info_row(lang('День рождения','День народження'), user_birthday($arr_user))
			.info_row(lang('Семейное положение','Сімейний стан'), (string)sp($arr_user['family'], $arr_user['sex']))
			.info_row(lang('Работа','Робота'), $arr_user['work'])
			.info_row(lang('Учеба','Навчання'), $arr_user['study'])
			.info_row(lang('Увлечения','Захоплення'), $arr_user['hobi'])
			.info_row(lang('О себе','Про себе'), $arr_user['about'] ? links(smiles($arr_user['about'])) : ''));
	}
	if (user_can_view($arr_user, 'contacts')) $blocks['contacts'] = array(lang('Контакты','Контакти'), info_row(lang('Сайт','Сайт'), site_link($arr_user['site']))
		.info_row(lang('Телефон','Телефон'), $arr_user['tel']).info_row('E-mail', $arr_user['email']).info_row('Skype', $arr_user['skype']).info_row('ICQ', $arr_user['icq']));
	$html = '';
	foreach ($blocks as $act => $b) if ($b[1] !== '' || $own) $html .= '<div class="title">'.($own ? a('/user/settings.php?act='.$act, icon('pencil-simple'), 'class="right" title="'.lang('Редактировать','Редагувати').'"') : '').$b[0].'</div><div class="block">'.($b[1] ?: '<span class="time">'.lang('Не заполнено','Не заповнено').'</span>').'</div>';
	return $html ?: empty_block(lang('Информация скрыта или не заполнена','Інформацію приховано або не заповнено'), 'user');
}
