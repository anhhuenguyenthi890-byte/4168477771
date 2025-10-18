--
--  数据库结构累积更新
--  版本: v4
--  功能: 允许多域名、增加域名注释、增加用户状态
--

-- ** v2 更新 **
-- 1. 移除 `subdomains` 表中对 `user_id` 的唯一约束
-- 这将允许一个user_id在表中出现多次，从而实现一人多域名的功能
ALTER TABLE `subdomains` DROP INDEX `user_id`;

-- ** v4 更新 **
-- 2. 在 `domains` 表中添加 `comment` 字段，用于存储管理员对主域名的注释/提示
ALTER TABLE `domains` ADD `comment` VARCHAR(255) NULL DEFAULT NULL AFTER `is_active`;

-- 3. 在 `users` 表中添加 `status` 字段，用于管理用户账户状态
-- 1 = 正常, 0 = 封禁
ALTER TABLE `users` ADD `status` TINYINT(1) NOT NULL DEFAULT '1' AFTER `is_admin`;

-- 更新完成
