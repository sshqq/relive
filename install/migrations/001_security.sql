-- Міграція 1: безпека, службові таблиці, прибирання журналу відвідувань.
-- Перед виконанням система автоматично створює резервну копію бази.

-- Журнал переглядів сторінок (IP, адреса, referer кожного відвідування) більше не ведеться
DROP TABLE IF EXISTS `users_visit`;

-- Токени входу замість cookie з хешем пароля
CREATE TABLE IF NOT EXISTS `auth_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `selector` char(24) NOT NULL,
  `hash` char(64) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `ua` varchar(255) NOT NULL DEFAULT '',
  `time` int(11) NOT NULL DEFAULT '0',
  `uptime` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `selector` (`selector`),
  KEY `user_id` (`user_id`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Невдалі спроби входу за останню добу
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `mail` varchar(100) NOT NULL DEFAULT '',
  `time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `ip` (`ip`, `time`),
  KEY `mail` (`mail`, `time`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Журнал дій адміністрації
CREATE TABLE IF NOT EXISTS `admin_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL DEFAULT '0',
  `action` varchar(50) NOT NULL DEFAULT '',
  `item` varchar(255) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `time` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `time` (`time`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Додаткові налаштування: назва сайту, пошта, завантаження тощо
CREATE TABLE IF NOT EXISTS `settings_extra` (
  `name` varchar(50) NOT NULL,
  `value` text,
  PRIMARY KEY (`name`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Емодзі та інші 4-байтові символи
ALTER TABLE `ask` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `ask_msg` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `audio` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `audioplaylist` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `avatars` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `avatars_comm` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `chat` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `feed` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `friends` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_avatars` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_ban` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_category` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_wall` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_wall_comm` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_wall_photos` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_wall_video` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_wall_moder` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_forum` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups_forum_post` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `mail_dialog` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `mail_msg` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `my_groups` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `notifications` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `photos_albums` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `photos_comm` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `photos_file` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `region` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `settings` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `users` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `users_new` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `wall` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `wall_cache` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `wall_comm` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `wall_photos` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `gifts` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `gifts_cat` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `gifts_users` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `video_comm` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `video` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `smiles` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- IPv6 і довші адреси сайту
ALTER TABLE `users` MODIFY `ip` varchar(45) NOT NULL DEFAULT '';
ALTER TABLE `users` MODIFY `pass` varchar(255) NOT NULL;
ALTER TABLE `users` MODIFY `device` varchar(15) NOT NULL DEFAULT '';
ALTER TABLE `users_new` MODIFY `ip` varchar(45) NOT NULL DEFAULT '';
ALTER TABLE `users_new` MODIFY `pass` varchar(255) NOT NULL;
ALTER TABLE `settings` MODIFY `url` varchar(190) NOT NULL;
ALTER TABLE `settings` MODIFY `updates` int(11) NOT NULL DEFAULT '0';

-- Старі посилання на відновлення пароля були передбачуваними
UPDATE `users` SET `restore` = '';

-- Індекси для найчастіших запитів
ALTER TABLE `users` ADD KEY `mail` (`mail`);
ALTER TABLE `users` ADD KEY `online` (`online`);
ALTER TABLE `wall` ADD KEY `wall_time` (`wall_id`, `time`);
ALTER TABLE `wall` ADD KEY `user_id` (`user_id`);
ALTER TABLE `wall_comm` ADD KEY `pid` (`pid`);
ALTER TABLE `groups_wall` ADD KEY `wall_time` (`wall_id`, `time`);
ALTER TABLE `groups_wall` ADD KEY `user_id` (`user_id`);
ALTER TABLE `groups_wall_comm` ADD KEY `pid` (`pid`);
ALTER TABLE `photos_file` ADD KEY `aid` (`aid`, `time`);
ALTER TABLE `photos_file` ADD KEY `user_id` (`user_id`);
ALTER TABLE `photos_file` ADD KEY `name` (`name`);
ALTER TABLE `photos_albums` ADD KEY `user_id` (`user_id`);
ALTER TABLE `photos_comm` ADD KEY `fid` (`fid`);
ALTER TABLE `avatars` ADD KEY `user_id` (`user_id`, `time`);
ALTER TABLE `avatars` ADD KEY `name` (`name`);
ALTER TABLE `avatars_comm` ADD KEY `fid` (`fid`);
ALTER TABLE `video` ADD KEY `user_id` (`user_id`);
ALTER TABLE `video_comm` ADD KEY `vid` (`vid`);
ALTER TABLE `friends` ADD KEY `pair` (`user_id`, `friend_id`);
ALTER TABLE `friends` ADD KEY `friend_id` (`friend_id`);
ALTER TABLE `mail_dialog` ADD KEY `pair` (`for_id`, `from_id`);
ALTER TABLE `mail_msg` ADD KEY `pair` (`for_id`, `from_id`, `time`);
ALTER TABLE `mail_msg` ADD KEY `from_id` (`from_id`, `time`);
ALTER TABLE `notifications` ADD KEY `for_time` (`for_id`, `time`);
ALTER TABLE `my_groups` ADD KEY `user_id` (`user_id`);
ALTER TABLE `audioplaylist` ADD KEY `user_id` (`user_id`);
ALTER TABLE `wall_cache` ADD KEY `user_id` (`user_id`);
ALTER TABLE `wall_photos` ADD KEY `user_id` (`user_id`);
ALTER TABLE `groups_ban` ADD KEY `group_id` (`group_id`);
ALTER TABLE `groups_forum` ADD KEY `group_id` (`group_id`);
ALTER TABLE `groups_forum_post` ADD KEY `tid` (`tid`);
ALTER TABLE `gifts_users` ADD KEY `for_id` (`for_id`);
ALTER TABLE `ask` ADD KEY `user_id` (`user_id`);
ALTER TABLE `ask_msg` ADD KEY `ask_id` (`ask_id`);
ALTER TABLE `audio` ADD KEY `file` (`file`);
