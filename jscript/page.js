/*
 * Переходи між сторінками без перезавантаження, вікна та сповіщення (звичайна версія сайту).
 */

$(function(){
	$(window).on('scroll', function(){ $('.scroll_fix_bg').toggle($(window).scrollTop() > 1000); });
	$('.scroll_fix_bg').on('click', function(){ $(window).scrollTop(0); });
	history.replaceState({link: location.href}, '', location.href);
});

window.addEventListener('popstate', function(e){ if (e.state && e.state.link) Page.Load(e.state.link, false); });

var Page = {
	xhr: null, request: null,
	Loading: function(f) {
		$('#loading').stop(true)[f == 'start' ? 'fadeIn' : 'fadeOut'](200);
	},
	Show: function(html) { $('.content').html(html); },
	Go: function(h) { Page.Load(h, true); },
	Load: function(h, push) {
		// Чужі адреси відкриваються звичайним способом
		var url = new URL(h, location.href);
		if (url.origin != location.origin) { location.href = h; return; }
		if (Page.request) Page.request.abort();
		$('.head_panel').removeClass('open');
		Page.Loading('start');
		Page.request = $.ajax({url: url.href, type: 'POST', data: {ajax: 'yes'}, xhr: function(){ return Page.xhr = $.ajaxSettings.xhr(); }}).done(function(html){
			// Після переадресації в адресному рядку має бути кінцева сторінка
			var link = Page.Clean(Page.xhr.responseURL || url.href) + url.hash;
			if (push) history.pushState({link: link}, '', link);
			Page.Show(html);
			$('html, body').scrollTop(0);
			Page.Loading('stop');
		}).fail(ajaxError).always(function(){ Page.request = null; });
	},
	// Параметри-дії не лишаються в історії, щоб "Назад" не повторив дію
	Clean: function(h) {
		var url = new URL(h, location.href);
		['del', 'add', 'anonim', 'del_post', 'del_comm', 'del_photo', 'del_video', 'del_audio', 'del_avatar', 'del_z', 'ok', 'no', 'admin', 'moder', 'u', 'blacklist', 'fix', 'pin_post', 'pin_comm', 'update', 'refresh_updates', 'group', 'send'].forEach(function(k){ url.searchParams.delete(k); });
		return url.href;
	}
};

var Window = {
	Open: function(h) { $('#window').html('<div class="window_content"></div>').fadeIn(100).find('.window_content').load(h, {ajax: 'yes', window: 'yes'}); },
	Close: function() { $('#window').fadeOut(100); }
};

var Notifications = {
	place: '',
	Start: function() { setInterval(Notifications.Load, 10000); setTimeout(Notifications.Load, 1500); },
	Load: function() {
		if (document.hidden) return;
		$.ajax({url: '/notifications/index.php?' + Notifications.place, dataType: 'json'}).done(function(r){
			$.each(r.counts || {}, function(name, html){ $('.count_' + name).html(html); });
			if (!r.blocks || !r.blocks.length) return;
			$.each(r.blocks, function(i, html){
				var block = $(html).appendTo('#panel_notifications').hide().slideDown(200);
				setTimeout(function(){ block.fadeOut(300, function(){ block.remove(); }); }, 12000);
			});
			// Браузер може заборонити звук, доки користувач нічого не натиснув
			var sound = document.createElement('audio');
			sound.src = '/notifications/sound.ogg';
			var play = sound.play();
			if (play) play.catch(function(){});
		});
	},
	Close: function(el) { $(el).closest('.block_notification').remove(); }
};

// Інформаційні блоки правої колонки; на вузьких екранах їх не видно, тож не завантажуємо
var Info = {
	Start: function() { if ($('#rekl').is(':visible')) $('#rekl').load('/ajax/rekl.php'); }
};
