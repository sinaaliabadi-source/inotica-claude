-- جدول شوکیس‌ها — این ریپازیتوری migration ندارد؛ این کوئری را یک‌بار روی دیتابیس پروژه اجرا کنید.
-- شوکیس نیازی به تأیید ادمین ندارد؛ بلافاصله پس از ثبت منتشر می‌شود.

-- حالت ۱: اگر جدول showcases را قبلاً نساخته‌اید
CREATE TABLE IF NOT EXISTS showcases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(190) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    tagline VARCHAR(240) NULL,
    description TEXT NULL,
    demo_url VARCHAR(255) NULL,
    screenshot VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_showcases_user (user_id),
    CONSTRAINT fk_showcases_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- حالت ۲: اگر قبلاً نسخهٔ اول (با ستون status/published_at) را ساخته‌اید، این‌ها را اجرا کنید:
-- ALTER TABLE showcases ADD COLUMN screenshot VARCHAR(255) NULL AFTER demo_url;
-- ALTER TABLE showcases DROP COLUMN status;
-- ALTER TABLE showcases DROP COLUMN published_at;
