CREATE TABLE IF NOT EXISTS `gifts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `money` int(11) default '0',
  `rating` int(11) default NULL,
  `cat` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT= 0;

CREATE TABLE IF NOT EXISTS `gifts_cat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name_ua` varchar(100) NOT NULL,
  `name_ru` varchar(100) NOT NULL,
  `count` int(11) default '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT= 0;

CREATE TABLE IF NOT EXISTS `gifts_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `from_id` int(11) NOT NULL,
  `for_id` int(11) NOT NULL,
  `gift_id` int(11) NOT NULL,
  `text` varchar(10000) DEFAULT NULL,
  `type` int(11) default '0',
  `time` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT= 0;
