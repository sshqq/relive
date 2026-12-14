-- Міграція 2: реакції, відповіді на коментарі, закріплення, скарги, вкладення, запрошення, приватність.

-- Тип реакції. Списки ulike та лічильники clike у старих таблицях лишаються основними
CREATE TABLE IF NOT EXISTS `reactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mod` varchar(20) NOT NULL,
  `item_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'like',
  `time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `item` (`mod`, `item_id`, `user_id`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Скарги: status 0 - нова, 1 - вжито заходів, 2 - відхилено
CREATE TABLE IF NOT EXISTS `reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mod` varchar(20) NOT NULL,
  `item_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reason` int(2) NOT NULL DEFAULT '0',
  `text` varchar(1000) NOT NULL DEFAULT '',
  `status` int(1) NOT NULL DEFAULT '0',
  `admin_id` int(11) NOT NULL DEFAULT '0',
  `time` int(11) NOT NULL DEFAULT '0',
  `uptime` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `status` (`status`, `time`),
  KEY `item` (`mod`, `item_id`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Файли в особистих повідомленнях. msg_id = 0 - файл ще не надіслано
CREATE TABLE IF NOT EXISTS `mail_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `msg_id` int(11) NOT NULL DEFAULT '0',
  `from_id` int(11) NOT NULL,
  `for_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL DEFAULT '',
  `file` varchar(100) NOT NULL,
  `size` int(11) NOT NULL DEFAULT '0',
  `time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `msg_id` (`msg_id`),
  KEY `pair` (`from_id`, `for_id`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `groups_invites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(11) NOT NULL,
  `from_id` int(11) NOT NULL,
  `for_id` int(11) NOT NULL,
  `time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `pair` (`group_id`, `for_id`),
  KEY `for_id` (`for_id`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Назва папки старих вкладень складається з двох id і не завжди вміщалася в число
ALTER TABLE `mail_dialog` MODIFY `dir` varchar(50) NOT NULL DEFAULT '';

-- Редагування і закріплення записів
ALTER TABLE `wall` ADD `pinned` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `wall` ADD `edited` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `groups_wall` ADD `pinned` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `groups_wall` ADD `edited` int(11) NOT NULL DEFAULT '0';

-- Відповіді (parent_id - кореневий коментар), редагування і закріплення коментарів
ALTER TABLE `wall_comm` ADD `parent_id` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `wall_comm` ADD `pinned` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `wall_comm` ADD `edited` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `wall_comm` ADD KEY `parent_id` (`parent_id`);
ALTER TABLE `groups_wall_comm` ADD `parent_id` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `groups_wall_comm` ADD `pinned` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `groups_wall_comm` ADD `edited` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `groups_wall_comm` ADD KEY `parent_id` (`parent_id`);
ALTER TABLE `photos_comm` ADD `parent_id` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `photos_comm` ADD `pinned` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `photos_comm` ADD `edited` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `photos_comm` ADD KEY `parent_id` (`parent_id`);
ALTER TABLE `avatars_comm` ADD `parent_id` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `avatars_comm` ADD `pinned` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `avatars_comm` ADD `edited` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `avatars_comm` ADD KEY `parent_id` (`parent_id`);
ALTER TABLE `video_comm` ADD `parent_id` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `video_comm` ADD `pinned` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `video_comm` ADD `edited` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `video_comm` ADD KEY `parent_id` (`parent_id`);
ALTER TABLE `wall_comm` MODIFY `post_id` int(11) NOT NULL DEFAULT '0';
ALTER TABLE `groups_wall_comm` MODIFY `post_id` int(11) NOT NULL DEFAULT '0';

-- Профіль: додаткові поля
ALTER TABLE `users` ADD `work` varchar(150) NOT NULL DEFAULT '';
ALTER TABLE `users` ADD `study` varchar(150) NOT NULL DEFAULT '';
ALTER TABLE `users` ADD `site` varchar(150) NOT NULL DEFAULT '';
ALTER TABLE `users` ADD `ban_text` varchar(500) NOT NULL DEFAULT '';

-- Хто бачить розділи сторінки: 0 - усі, 1 - друзі, 2 - лише власник
ALTER TABLE `users` ADD `access_online` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `users` ADD `access_info` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `users` ADD `access_contacts` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `users` ADD `access_friends` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `users` ADD `access_photos` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `users` ADD `access_media` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `users` ADD `access_groups` int(1) NOT NULL DEFAULT '0';

-- Альбоми: опис і доступ
ALTER TABLE `photos_albums` ADD `access` int(1) NOT NULL DEFAULT '0';
ALTER TABLE `photos_albums` ADD `about` varchar(500) NOT NULL DEFAULT '';
