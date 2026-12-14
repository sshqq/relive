/*
 * Полегшена версія: сторінки відкриваються звичайними переходами.
 * Об'єкт Page навмисно виконує перехід браузером, тому всі посилання працюють в обох версіях.
 */
var Page = {
	Loading: function(){},
	Show: function(html){ $('.content').html(html); },
	Go: function(h){ location.href = h; }
};
var Info = {Start: function(){}};
var Notifications = {Start: function(){}, Close: function(){}};
