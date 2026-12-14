/*
 * Спільні функції звичайної та полегшеної версій сайту.
 */

// Усі AJAX-запити мають токен захисту від підроблених дій
$.ajaxSetup({headers: {'X-CSRF-Token': $('meta[name="csrf"]').attr('content') || ''}});

var Lite = function(){ return $('body').hasClass('version_lite'); };

// Помилка сервера: показати пояснення, а не мовчати
function ajaxError(xhr) {
	if (typeof Page !== 'undefined') Page.Loading('stop');
	if (xhr.statusText === 'abort') return;
	var text = $('<div>').append($.parseHTML(xhr.responseText || '')).find('.simple_box .block').text();
	alert($.trim(text) || 'Немає з\'єднання із сервером. Спробуйте ще раз.');
}

// Вставка смайлу у поле, яке було активним останнім
var lastField = null;
$(document).on('focus', 'textarea', function(){ lastField = this; });
function clc(txt) {
	var el = lastField && document.contains(lastField) ? lastField : document.getElementById('textarea');
	if (!el) return;
	var start = el.selectionStart;
	el.value = el.value.substring(0, start) + txt + el.value.substring(el.selectionEnd);
	el.focus();
	el.selectionStart = el.selectionEnd = start + txt.length;
}

// Замінює частину сторінки ($sel) відповідним блоком з отриманого HTML
function replaceBlock(sel, html) {
	var box = $('<div>').append($.parseHTML(html, document, false));
	var block = box.find(sel);
	if (block.length) $(sel).replaceWith(block);
	return block.length > 0;
}

var Form = {
	Toggle: function(sel) {
		$(sel).slideToggle(150, function(){ $(this).find('textarea').first().trigger('focus'); });
		$('.drop').removeClass('drop_on');
	},
	// Посилання-дія, після якої оновлюється блок сторінки
	Refresh: function(h, sel) {
		$.ajax({url: h, type: 'POST', data: {ajax: 'yes'}}).done(function(html){ replaceBlock(sel, html); }).fail(ajaxError);
	},
	delPost: function(h) { Form.Refresh(h, '#content_comm'); },
	delWall: function(h) { Form.Refresh(h, '#content_wall'); }
};

// Форми <form class="js_form">: data-load - блок, який треба оновити, data-go - сторінка, яку відкрити, data-clear - що очистити
$(document).on('submit', 'form.js_form', function(e){
	if (Lite()) return;
	e.preventDefault();
	var form = $(this), load = form.data('load'), go = form.data('go'), btn = form.find(':submit');
	var data = new FormData(this);
	if (e.originalEvent && e.originalEvent.submitter && e.originalEvent.submitter.name) data.append(e.originalEvent.submitter.name, e.originalEvent.submitter.value);
	data.append('ajax', 'yes');
	btn.prop('disabled', true);
	Page.Loading('start');
	$.ajax({url: form.attr('action'), type: 'POST', data: data, contentType: false, processData: false}).done(function(html){
		// Сторінка з помилкою показується замість переходу
		var error = $('<div>').append($.parseHTML(html)).find('.err').not('.wrap .wrap .err');
		if (load) {
			form.prev('.err').remove();
			if (!replaceBlock(load, html)) Page.Show(html);
			else if (error.length) { if (!$(load).find('.err').length) form.before(error.first()); }
			else {
				form.find('textarea').val('');
				$('#form_content').empty();
				if (form.data('clear')) $(form.data('clear')).empty();
			}
		}
		else if (go && !error.length) { Page.Go(go); return; }
		else Page.Show(html);
		Page.Loading('stop');
	}).fail(ajaxError).always(function(){ btn.prop('disabled', false); });
});

// GET-форми пошуку та фільтрів відкриваються без перезавантаження
$(document).on('submit', 'form.search_form', function(e){
	if (Lite()) return;
	e.preventDefault();
	Page.Go(this.action.split('?')[0] + '?' + $(this).serialize());
});

// Завантаження кількох файлів по черзі: <label class="js_upload" data-action data-append>
$(document).on('change', '.js_upload input[type=file]', function(){
	var label = $(this).closest('.js_upload'), files = $.makeArray(this.files), input = this, box = $(label.data('append'));
	var next = function(){
		var file = files.shift();
		if (!file) { input.value = ''; return; }
		var wait = $('<span class="upload_wait"><i class="ph ph-spinner icon_spin"></i></span>').appendTo(box);
		var data = new FormData();
		data.append('file', file);
		data.append('ajax', 'yes');
		$.ajax({url: label.data('action'), type: 'POST', data: data, contentType: false, processData: false})
			.done(function(html){ wait.replaceWith(html); next(); })
			.fail(function(xhr){ wait.remove(); ajaxError(xhr); });
	};
	next();
});

var FormContent = {
	Go: function(h) { $('#form_content').load(h, {ajax: 'yes'}); },
	Smiles: function(h) {
		var box = $('#form_content');
		if (box.children().length) { FormContent.Close(); return; }
		box.hide().load(h, {ajax: 'yes'}, function(){ box.slideDown(150); });
	},
	Close: function() { $('#form_content').slideUp(150, function(){ $(this).empty().show(); }); },
	// Прибирає вкладення з форми
	DelCache: function(el, closest) {
		$.ajax({url: el.href, type: 'POST', data: {ajax: 'del'}}).done(function(){ $(closest ? $(el).closest(closest) : el).remove(); }).fail(ajaxError);
	}
};

var Like = {
	Go: function(h, id) {
		$.ajax({url: h, type: 'POST', data: {ajax: 'yes'}}).done(function(html){ $('#' + id).html(html).addClass('reaction_done'); setTimeout(function(){ $('#' + id).removeClass('reaction_done'); }, 600); }).fail(ajaxError);
	}
};
// На сенсорному екрані список реакцій відкриває довге натискання
$(document).on('contextmenu', '.reaction_main', function(e){
	if (!window.matchMedia('(hover: none)').matches) return;
	e.preventDefault();
	$(this).closest('.reaction_box').toggleClass('reaction_open');
});

var Post = {
	Del: function(el) {
		if (!confirm('Видалити цей запис?')) return;
		$.ajax({url: el.href, type: 'POST', data: {ajax: 'del'}}).done(function(){ $(el).closest('.post').slideUp(200, function(){ $(this).remove(); }); }).fail(ajaxError);
	}
};

// Меню "три крапки"
var Drop = {
	Open: function(el) {
		var box = $(el).closest('.drop'), on = box.hasClass('drop_on');
		$('.drop').removeClass('drop_on');
		box.toggleClass('drop_on', !on);
	}
};
$(document).on('click', function(e){
	if (!$(e.target).closest('.drop').length) $('.drop').removeClass('drop_on');
	if (!$(e.target).closest('.reaction_box').length) $('.reaction_box').removeClass('reaction_open');
});

var Title = {Open: function(){ $('#title_menu').slideToggle(150); }};

// Перегляд фото на весь екран
var Photo = {
	Open: function(h) {
		Photo.Close();
		$('<div id="photo_view"><img alt=""/><a href="#" title="Закрити"><i class="ph ph-x"></i></a></div>').appendTo('body').on('click', function(){ Photo.Close(); return false; }).find('img').attr('src', h);
	},
	Close: function() { $('#photo_view').remove(); }
};
$(document).on('keydown', function(e){ if (e.key === 'Escape') Photo.Close(); });

var Chat = {
	timer: 0,
	// Відповідь на повідомлення: ім'я вставляється як текст, а не як HTML
	reMsg: function(el) {
		$('#form_remsg').empty().append($('<b>').text($(el).text()), ' ', $('<a href="#"><i class="ph ph-x"></i></a>').on('click', function(){ $('#form_remsg').empty(); return false; }), $('<input type="hidden" name="reuser"/>').val($(el).data('id')));
		$('#textarea').trigger('focus');
	},
	Start: function() {
		clearInterval(Chat.timer);
		Chat.timer = setInterval(function(){
			if (!$('#content_chat').length) { clearInterval(Chat.timer); return; }
			if (!document.hidden) $.ajax({url: '/chat/', type: 'POST', data: {ajax: 'yes'}}).done(function(html){ replaceBlock('#content_chat', html); });
		}, 10000);
	}
};

// Діалог: короткі AJAX-запити кожні 4 секунди, без WebSocket
var Mail = {
	id: 0, timer: 0, busy: false, typing: 0,
	Start: function(id) {
		Mail.id = id;
		Mail.busy = false;
		Mail.typing = 0;
		clearInterval(Mail.timer);
		Mail.timer = setInterval(Mail.Poll, 4000);
		Mail.Bottom();
		$('#dialog img').on('load', Mail.Bottom);
	},
	Last: function() { return $('#dialog_list .msg').last().data('id') || 0; },
	Bottom: function() { var d = $('#dialog')[0]; if (d) d.scrollTop = d.scrollHeight; },
	Apply: function(r) {
		var d = $('#dialog')[0];
		if (!d || typeof r !== 'object') return;
		var bottom = d.scrollHeight - d.scrollTop - d.clientHeight < 120;
		if (r.html) {
			$($.parseHTML(r.html)).filter('.msg').each(function(){ if (!document.getElementById(this.id)) $('#dialog_list').append(this); });
			if (bottom) { Mail.Bottom(); $('#dialog_list .msg').last().find('img').on('load', Mail.Bottom); }
		}
		$('#dialog .msg_my').each(function(){ if ($(this).data('id') <= r.read) $(this).find('.msg_read .ph-check').attr('class', 'ph ph-checks'); });
		$('#mail_typing').toggleClass('on', !!r.typing);
		if (r.visit !== undefined) $('#mail_visit').html(r.visit);
	},
	Poll: function() {
		if (!$('#dialog[data-id="' + Mail.id + '"]').length) { clearInterval(Mail.timer); return; }
		if (Mail.busy || document.hidden) return;
		Mail.busy = true;
		$.ajax({url: '/mail/ajax.php', type: 'POST', dataType: 'json', data: {act: 'poll', id: Mail.id, after: Mail.Last(), typing: Mail.typing, visible: 1}}).done(Mail.Apply).always(function(){ Mail.busy = false; });
		Mail.typing = 0;
	},
	Send: function(form) {
		if (Mail.busy === 'send') return;
		var data = new FormData(form);
		if (!$.trim(data.get('text')) && !$(form).find('input[type=file]')[0].files.length) return;
		data.append('act', 'send'); data.append('id', Mail.id); data.append('after', Mail.Last());
		Mail.busy = 'send';
		$(form).addClass('sending');
		$.ajax({url: '/mail/ajax.php', type: 'POST', dataType: 'json', data: data, contentType: false, processData: false}).done(function(r){
			$('#mail_err').empty();
			if (r.error) $('<div class="err">').text(r.error).appendTo('#mail_err');
			else { form.reset(); $('#mail_files').empty(); $(form).find('textarea').css('height', ''); FormContent.Close(); }
			Mail.Apply(r);
			Mail.Bottom();
		}).fail(ajaxError).always(function(){ Mail.busy = false; $(form).removeClass('sending'); $(form).find('textarea').trigger('focus'); });
	},
	Old: function() {
		$.ajax({url: '/mail/ajax.php', type: 'POST', dataType: 'json', data: {act: 'old', id: Mail.id, before: $('#dialog_list .msg').first().data('id')}}).done(function(r){
			var d = $('#dialog')[0], h = d.scrollHeight;
			$('#dialog_list').prepend(r.html);
			d.scrollTop += d.scrollHeight - h;
			if (!r.more) $('.mail_more').remove();
		}).fail(ajaxError);
	},
	Del: function(id) {
		if (!confirm('Видалити це повідомлення у себе?')) return;
		$.ajax({url: '/mail/ajax.php', type: 'POST', dataType: 'json', data: {act: 'del', id: Mail.id, msg: id}}).done(function(){ $('#msg_' + id).remove(); }).fail(ajaxError);
	}
};
$(document).on('submit', '#mail_form', function(e){ e.preventDefault(); Mail.Send(this); });
$(document).on('input', '#mail_form textarea', function(){
	Mail.typing = 1;
	this.style.height = 'auto';
	this.style.height = Math.min(this.scrollHeight + 2, 160) + 'px';
});
$(document).on('keydown', '#mail_form textarea', function(e){
	// Enter надсилає на комп'ютері, на телефоні робить новий рядок
	if (e.key === 'Enter' && !e.shiftKey && !e.originalEvent.isComposing && window.matchMedia('(hover: hover)').matches) { e.preventDefault(); Mail.Send(this.form); }
});
$(document).on('change', '#mail_form input[type=file]', function(){
	$('#mail_files').empty();
	$.each(this.files, function(i, f){ $('<span class="label">').text(f.name).prepend('<i class="ph ph-paperclip"></i> ').appendTo('#mail_files'); });
});
