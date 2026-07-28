-- =============================================================================
--  اینوتیکا — مهاجرت فاز ۱ کامیونیتی
--  این فایل را یک‌بار روی دیتابیس اجرا کنید (phpMyAdmin → Import یا mysql CLI).
--  همهٔ جدول‌ها utf8mb4 / utf8mb4_persian_ci هستند.
--
--  نکته: بخش «توسعهٔ جدول users و posts» فرض می‌کند این جدول‌ها از قبل وجود دارند.
--        اگر ستونی از قبل موجود بود، خطای «Duplicate column» را نادیده بگیرید یا
--        آن خط را حذف کنید.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- ۱) توسعهٔ جدول users — فیلدهای پروفایل کامیونیتی + شمارنده‌ها
-- -----------------------------------------------------------------------------
ALTER TABLE `users`
    ADD COLUMN `username`               VARCHAR(30)  NULL DEFAULT NULL AFTER `email`,
    ADD COLUMN `bio`                    VARCHAR(500) NULL DEFAULT NULL,
    ADD COLUMN `avatar`                 VARCHAR(255) NULL DEFAULT NULL,
    ADD COLUMN `website`                VARCHAR(255) NULL DEFAULT NULL,
    ADD COLUMN `twitter`                VARCHAR(50)  NULL DEFAULT NULL,
    ADD COLUMN `github`                 VARCHAR(50)  NULL DEFAULT NULL,
    ADD COLUMN `discord`                VARCHAR(50)  NULL DEFAULT NULL,
    ADD COLUMN `specialties`            VARCHAR(255) NULL DEFAULT NULL,
    ADD COLUMN `email_verified_at`      TIMESTAMP    NULL DEFAULT NULL,
    ADD COLUMN `showcases_count`        INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN `followers_count`        INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN `following_count`        INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN `upvotes_received_count` INT UNSIGNED NOT NULL DEFAULT 0,
    ADD UNIQUE KEY `uq_users_username` (`username`);

-- -----------------------------------------------------------------------------
-- ۲) توسعهٔ جدول posts — نگه‌داری یکپارچهٔ شوکیس/تازه‌ها/فروم (فیلد type)
--    ردیف‌های موجود «تازه‌ها» به‌صورت پیش‌فرض type='news' می‌مانند.
-- -----------------------------------------------------------------------------
ALTER TABLE `posts`
    ADD COLUMN `type`            VARCHAR(20)  NOT NULL DEFAULT 'news' AFTER `id`,
    ADD COLUMN `user_id`         INT UNSIGNED NULL DEFAULT NULL AFTER `type`,
    ADD COLUMN `tagline`         VARCHAR(160) NULL DEFAULT NULL,
    ADD COLUMN `live_demo_url`   VARCHAR(500) NULL DEFAULT NULL,
    ADD COLUMN `tech_stack`      VARCHAR(500) NULL DEFAULT NULL,
    ADD COLUMN `upvotes_count`   INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN `comments_count`  INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN `bookmarks_count` INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN `views_count`     INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN `deleted_at`      TIMESTAMP    NULL DEFAULT NULL,
    ADD KEY `idx_posts_type_status` (`type`, `status`, `published_at`),
    ADD KEY `idx_posts_user`        (`user_id`),
    ADD KEY `idx_posts_trending`    (`type`, `status`, `upvotes_count`);

-- -----------------------------------------------------------------------------
-- ۳) ابزارها (Claude, Cursor, ...) — رابطهٔ many-to-many
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tools` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(60)  NOT NULL,
    `slug`        VARCHAR(60)  NOT NULL,
    `color`       VARCHAR(9)   NULL DEFAULT NULL,
    `description` VARCHAR(255) NULL DEFAULT NULL,
    `sort_order`  INT NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tools_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- ابزارهایی که یک کاربر با آن‌ها کار می‌کند
CREATE TABLE IF NOT EXISTS `user_tools` (
    `user_id` INT UNSIGNED NOT NULL,
    `tool_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`user_id`, `tool_id`),
    KEY `idx_user_tools_tool` (`tool_id`),
    CONSTRAINT `fk_user_tools_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_user_tools_tool` FOREIGN KEY (`tool_id`) REFERENCES `tools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- ابزارهای استفاده‌شده در یک شوکیس (post)
CREATE TABLE IF NOT EXISTS `post_tools` (
    `post_id` INT UNSIGNED NOT NULL,
    `tool_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`post_id`, `tool_id`),
    KEY `idx_post_tools_tool` (`tool_id`),
    CONSTRAINT `fk_post_tools_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_post_tools_tool` FOREIGN KEY (`tool_id`) REFERENCES `tools` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- -----------------------------------------------------------------------------
-- ۴) گالری مدیای شوکیس (کاور در خود posts.cover_image است؛ اینجا اسکرین‌شات‌ها)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `post_media` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `post_id`    INT UNSIGNED NOT NULL,
    `path`       VARCHAR(255) NOT NULL,
    `thumb_path` VARCHAR(255) NULL DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_post_media_post` (`post_id`),
    CONSTRAINT `fk_post_media_post` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- -----------------------------------------------------------------------------
-- ۵) تعاملات polymorphic — آپ‌ووت / بوکمارک / کامنت
--    target_type: 'post' فعلاً؛ در فازهای بعد 'comment' و ... اضافه می‌شود.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `upvotes` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `target_type` VARCHAR(20) NOT NULL,
    `target_id`   INT UNSIGNED NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_upvote` (`user_id`, `target_type`, `target_id`),
    KEY `idx_upvote_target` (`target_type`, `target_id`),
    CONSTRAINT `fk_upvotes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

CREATE TABLE IF NOT EXISTS `bookmarks` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `target_type` VARCHAR(20) NOT NULL,
    `target_id`   INT UNSIGNED NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bookmark` (`user_id`, `target_type`, `target_id`),
    KEY `idx_bookmark_target` (`target_type`, `target_id`),
    CONSTRAINT `fk_bookmarks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

CREATE TABLE IF NOT EXISTS `comments` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,
    `target_type` VARCHAR(20) NOT NULL,
    `target_id`   INT UNSIGNED NOT NULL,
    `parent_id`   INT UNSIGNED NULL DEFAULT NULL,
    `body`        TEXT NOT NULL,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `deleted_at`  TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_comment_target` (`target_type`, `target_id`),
    KEY `idx_comment_parent` (`parent_id`),
    KEY `idx_comment_user`   (`user_id`),
    CONSTRAINT `fk_comments_user`   FOREIGN KEY (`user_id`)   REFERENCES `users` (`id`)    ON DELETE CASCADE,
    CONSTRAINT `fk_comments_parent` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- -----------------------------------------------------------------------------
-- ۶) فالو — رابطهٔ کاربر↔کاربر
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `follows` (
    `follower_id`  INT UNSIGNED NOT NULL,
    `following_id` INT UNSIGNED NOT NULL,
    `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`follower_id`, `following_id`),
    KEY `idx_follows_following` (`following_id`),
    CONSTRAINT `fk_follows_follower`  FOREIGN KEY (`follower_id`)  REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_follows_following` FOREIGN KEY (`following_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- -----------------------------------------------------------------------------
-- ۷) اعلان‌ها (Notification)
--    type: upvote | comment | reply | follow
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL,          -- گیرندهٔ اعلان
    `actor_id`    INT UNSIGNED NULL DEFAULT NULL, -- عامل رویداد
    `type`        VARCHAR(20) NOT NULL,
    `target_type` VARCHAR(20) NULL DEFAULT NULL,
    `target_id`   INT UNSIGNED NULL DEFAULT NULL,
    `data`        VARCHAR(500) NULL DEFAULT NULL, -- متن/عنوان کمکی
    `is_read`     TINYINT(1) NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notif_user_read` (`user_id`, `is_read`),
    KEY `idx_notif_user_time` (`user_id`, `created_at`),
    CONSTRAINT `fk_notif_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_notif_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- -----------------------------------------------------------------------------
-- ۸) تأیید ایمیل — توکن با انقضا (توکن به‌صورت hash ذخیره می‌شود)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_verifications` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL,       -- sha256 hex از توکن خام
    `expires_at` TIMESTAMP NOT NULL,
    `used_at`    TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ev_token` (`token_hash`),
    KEY `idx_ev_user` (`user_id`),
    CONSTRAINT `fk_ev_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- -----------------------------------------------------------------------------
-- ۹) گزارش محتوا (report) — صف مدیریت در پنل ادمین
--    status: open | resolved | dismissed
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reports` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reporter_id` INT UNSIGNED NULL DEFAULT NULL,
    `target_type` VARCHAR(20) NOT NULL,   -- post | comment
    `target_id`   INT UNSIGNED NOT NULL,
    `reason`      VARCHAR(60) NOT NULL,
    `note`        VARCHAR(500) NULL DEFAULT NULL,
    `status`      VARCHAR(20) NOT NULL DEFAULT 'open',
    `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `resolved_at` TIMESTAMP NULL DEFAULT NULL,
    `resolved_by` INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_reports_status` (`status`, `created_at`),
    KEY `idx_reports_target` (`target_type`, `target_id`),
    CONSTRAINT `fk_reports_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- -----------------------------------------------------------------------------
-- ۱۰) دادهٔ اولیهٔ ابزارها (وایب‌کدینگ)
-- -----------------------------------------------------------------------------
INSERT INTO `tools` (`name`, `slug`, `color`, `sort_order`) VALUES
    ('Claude',   'claude',   '#D97757', 1),
    ('Cursor',   'cursor',   '#000000', 2),
    ('v0',       'v0',       '#000000', 3),
    ('Lovable',  'lovable',  '#FF4D6D', 4),
    ('Bolt',     'bolt',     '#1389FD', 5),
    ('ChatGPT',  'chatgpt',  '#10A37F', 6),
    ('Copilot',  'copilot',  '#6E40C9', 7),
    ('Windsurf', 'windsurf', '#00B4A0', 8),
    ('Replit',   'replit',   '#F26207', 9),
    ('Gemini',   'gemini',   '#1B72E8', 10)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

SET FOREIGN_KEY_CHECKS = 1;
