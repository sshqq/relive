<?php

// Лист від імені сайту. Налаштування - в адмін-панелі, розділ "Електронна пошта"
function send_mail($to, $subject, $html) {
	$from = setting('mail_from', 'noreply@'.preg_replace('/(^www\.|:\d+$)/', '', parse_url(URL, PHP_URL_HOST)));
	$to = str_replace(array("\r", "\n"), '', plain($to));
	$from = str_replace(array("\r", "\n"), '', $from);
	if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;

	$name = '=?utf-8?B?'.base64_encode(setting('site_name', 'ReLiveCMS')).'?=';
	$headers = "MIME-Version: 1.0\r\n";
	$headers .= "Content-type: text/html; charset=utf-8\r\n";
	$headers .= "From: ".$name." <".$from.">\r\n";
	$html .= '<br/><br/>З повагою, адміністрація сайту '.site_name();

	if (setting('mail_type') == 'smtp')
	{
		require_once HOME.'/incfiles/SendMailSmtpClass.php';
		$host = (setting('smtp_secure', 'ssl') == 'ssl' ? 'ssl://' : '').setting('smtp_host');
		$smtp = new SendMailSmtpClass(setting('smtp_user'), setting('smtp_pass'), $host, $from, (int)setting('smtp_port', 465));
		$result = $smtp->send($to, $subject, $html, "To: <".$to.">\r\n".$headers);
		if ($result !== true) error_log('SMTP: '.$result);
		return $result === true;
	}

	$sent = @mail($to, '=?utf-8?B?'.base64_encode($subject).'?=', $html, $headers);
	if (!$sent) error_log('mail(): не вдалося надіслати лист');
	return $sent;
}
