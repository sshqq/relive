<?php

// Текст для атрибутів і заголовків без розмітки
function checkout($var)
{
	return strip_tags(html_entity_decode((string)$var, ENT_QUOTES, 'UTF-8'));
}

function text($mes)
{
	return nl2br((string)$mes);
}

function no_tags($mes)
{
	return str_replace("<br />", "\r\n", (string)$mes);
}

// Скорочує довгий запис і додає посилання "Читати далі"
function cut($str, $href, $num = 300)
{
	$str = (string)$str;
	if (mb_strlen($str) > $num) $str = str_replace("|", "<br />", text_limit(str_replace("<br />", "|", $str), $num)).'...<br/><a class="read_more" href="'.$href.'" onclick="Page.Go(this.href); return false">'.lang('Читать далее...','Читати далі...').'</a>';
	return $str;
}

// Ретранслит русских букв на латинницу

// Ретранслит латинских букв на русские
function translit($in)
{
	$trans1= array("w","yu","W","YU","JO","ZH","CH","SH","SCH","JE","JY","JA","jo","zh","ch","sh","sch","je","jy","ja","A","B","V","G","D","E","Z","I","J","K","L","M","N","O","P","R","S","T","U","F","H","C","'","Y","a","b","v","g","d","e","z","i","j","k","l","m","n","o","p","r","s","t","u","f","h","c","'","y");
	$trans2= array("ш","ю","Ш","Ю","Ё","Ж","Ч","Ш","Щ","Э","Ю","Я","ё","ж","ч","ш","щ","э","ю","я","А","Б","В","Г","Д","Е","З","И","Й","К","Л","М","Н","О","П","Р","С","Т","У","Ф","Х","Ц","Ь","Ы","а","б","в","г","д","е","з","и","й","к","л","м","н","о","п","р","с","т","у","ф","х","ц","ь","ы");
	return str_replace($trans1,$trans2,$in);
}

// Випадковий пароль
function generate($number)
{
	$chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$pass = '';
	for ($i = 0; $i < $number; $i++) $pass .= $chars[random_int(0, strlen($chars) - 1)];
	return $pass;
}

foreach (glob(HOME.'/autoload/*.php') as $file) require_once $file;

// Час запису: "5 хв. тому", "14:20", "Вчора о 14:20" або повна дата
function vtime($var, $title = false)
{
	$var = (int)$var;
	if (empty($var)) $var = time();
	$full_time = date('d.m.Y '.lang('в','о').' H:i', $var);

	if (date('d.m.Y', $var) == date('d.m.Y'))
	{
		$min = (int)floor((time() - $var) / 60);
		if ($min < 1) $full_time = lang('только что','щойно');
		else if ($min < 60) $full_time = $min.' '.lang('мин. назад','хв. тому');
		else $full_time = date('H:i', $var);
	}
	else if (date('d.m.Y', $var) == date('d.m.Y', time() - 86400)) $full_time = lang('Вчера в','Вчора о').' '.date('H:i', $var);

	if ($title == false) $full_time = '<time class="time" datetime="'.date('c', $var).'" title="'.date('d.m.Y H:i', $var).'">'.$full_time.'</time>';
	return $full_time;
}

function err($err)
{
	return $err ? '<div class="err">'.icon('warning-circle').' '.$err.'</div>' : '';
}

function ok($text)
{
	return $text ? '<div class="ok">'.icon('check-circle').' '.$text.'</div>' : '';
}

// Рекурсивне видалення папки
function delete_dir($dir)
{
	if (!is_dir($dir)) return is_file($dir) && @unlink($dir);
	foreach (array_diff(scandir($dir), array('.', '..')) as $file) delete_dir($dir.'/'.$file);
	return @rmdir($dir);
}
