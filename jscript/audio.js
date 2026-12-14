/*
 * Музичний плеєр на стандартному HTML5 audio. Грає під час переходів між сторінками.
 */
var Audio = {
	el: null, list: [], n: 0, repeat: false, box: null,
	Init: function() {
		if (Audio.el) return;
		Audio.el = document.createElement('audio');
		$(Audio.el).on('ended', function(){ if (Audio.repeat) Audio.Play(Audio.n); else Audio.Next(); })
			.on('play pause', Audio.Mark)
			.on('error', function(){ if (Audio.el.getAttribute('src')) $('.player_name').text('Не вдалося відтворити трек'); })
			.on('timeupdate', function(){
				var t = Audio.el.currentTime, d = Audio.el.duration || 0;
				$('.player_bar b').css('width', (d ? t / d * 100 : 0) + '%');
				$('.player_time').text(Audio.Time(t) + (d ? ' / ' + Audio.Time(d) : ''));
			});
		var btn = function(name, icon, title){ return '<a href="#" class="' + name + '" title="' + title + '"><i class="ph ph-' + icon + '"></i></a>'; };
		$('.player').html('<div class="player_in">' + btn('player_prev', 'skip-back', 'Попередній') + btn('player_play', 'play', 'Слухати') + btn('player_next', 'skip-forward', 'Наступний')
			+ '<div class="player_main"><div class="player_name"></div><div class="player_bar"><b></b></div></div><span class="player_time"></span>'
			+ btn('player_repeat', 'repeat', 'Повторювати') + '<input class="player_volume" type="range" min="0" max="1" step="0.05" title="Гучність"/>'
			+ btn('player_open', 'playlist', 'Мій список') + btn('player_close', 'x', 'Закрити') + '</div><div class="player_list"></div>');
		Audio.el.volume = parseFloat(localStorage.getItem('volume') || '0.8');
		$('.player_volume').val(Audio.el.volume).on('input', function(){ Audio.el.volume = this.value; localStorage.setItem('volume', this.value); });
		$('.player').on('click', '.player_in a', function(e){
			e.preventDefault();
			var c = this.className.split(' ')[0];
			if (c == 'player_prev') Audio.Play(Audio.n - 1);
			if (c == 'player_next') Audio.Next();
			if (c == 'player_play') { if (Audio.el.getAttribute('src')) Audio.el.paused ? Audio.el.play() : Audio.el.pause(); else Audio.Play(0); }
			if (c == 'player_repeat') { Audio.repeat = !Audio.repeat; $(this).toggleClass('on', Audio.repeat); }
			if (c == 'player_open') Audio.MyPlaylist();
			if (c == 'player_close') Audio.Close();
		});
		$('.player_bar').on('click', function(e){ if (Audio.el.duration) Audio.el.currentTime = (e.pageX - $(this).offset().left) / $(this).width() * Audio.el.duration; });
	},
	Time: function(s) { s = Math.floor(s || 0); return Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2); },
	// Натискання на трек: список відтворення складають усі треки цієї частини сторінки
	Toggle: function(a) {
		Audio.Init();
		var track = $(a).closest('.track'), src = track.attr('data-mp3');
		if (Audio.el.getAttribute('src') == src) { Audio.el.paused ? Audio.el.play() : Audio.el.pause(); return; }
		var scope = track.closest('.player_list');
		if (!scope.length) scope = $('.content');
		Audio.list = scope.find('.track[data-mp3]').map(function(){
			return {id: $(this).data('id'), src: $(this).attr('data-mp3'), name: $(this).find('.author').text() + ' - ' + $(this).find('.name').text()};
		}).get();
		$.each(Audio.list, function(i, t){ if (t.src == src) { Audio.n = i; return false; } });
		Audio.Play(Audio.n);
	},
	Play: function(n) {
		if (!Audio.list.length) return;
		Audio.n = (n + Audio.list.length) % Audio.list.length;
		var t = Audio.list[Audio.n];
		$('.player').show();
		$('body').addClass('with_player');
		$('.player_name').text(t.name);
		Audio.el.src = t.src;
		var play = Audio.el.play();
		if (play) play.catch(function(){});
	},
	Next: function() { if (Audio.n + 1 < Audio.list.length) Audio.Play(Audio.n + 1); else Audio.Mark(); },
	// Позначає трек, що грає, на сторінці та у плеєрі
	Mark: function() {
		var on = Audio.el && !Audio.el.paused, src = Audio.el ? Audio.el.getAttribute('src') : '';
		$('.player_play i').attr('class', 'ph ph-' + (on ? 'pause' : 'play'));
		$('.track[data-mp3]').each(function(){
			var now = $(this).attr('data-mp3') == src;
			$(this).toggleClass('track_on', now).find('.track_play i').attr('class', 'ph ph-' + (now && on ? 'pause' : 'play'));
		});
	},
	MyPlaylist: function() {
		Audio.Init();
		$('.player').show();
		$('body').addClass('with_player');
		var box = $('.player_list');
		if (box.children().length) { box.empty(); return; }
		box.load('/audio/my.php', {ajax: 'yes'}, Audio.Mark);
	},
	AddTrack: function(id) {
		$.ajax({url: '/ajax/addtrack.php?id=' + id, type: 'POST'}).done(function(text){
			var block = $('<div class="block_notification">').text(text).appendTo($('#panel_notifications').length ? '#panel_notifications' : 'body');
			setTimeout(function(){ block.remove(); }, 3000);
		}).fail(ajaxError);
	},
	Close: function() {
		Audio.el.pause();
		Audio.el.removeAttribute('src');
		$('.player').hide().find('.player_list').empty();
		$('body').removeClass('with_player');
		Audio.Mark();
	}
};
$(document).ajaxComplete(function(){ if (Audio.el) Audio.Mark(); });
