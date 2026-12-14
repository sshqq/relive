CREATE TABLE IF NOT EXISTS `video_comm` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `vid` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `text` varchar(1000) NOT NULL,
  `quote` varchar(1000) DEFAULT NULL,
  `quote_id` int(11) DEFAULT NULL,
  `time` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8 AUTO_INCREMENT=0 ;

CREATE TABLE IF NOT EXISTS `video` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `name` varchar(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `about` varchar(10000) default NULL,
  `ulike` text,
  `ureview` text,
  `clike` int(11) DEFAULT '0',
  `creview` int(11) DEFAULT '0',
  `comm` int(11) DEFAULT '0',
  `time` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM  DEFAULT CHARSET=utf8 AUTO_INCREMENT=0 ;