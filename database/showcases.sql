-- جدول شوکیس‌ها — این ریپازیتوری migration ندارد؛ این کوئری را یک‌بار روی دیتابیس پروژه اجرا کنید.
CREATE TABLE IF NOT EXISTS showcases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(190) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    tagline VARCHAR(240) NULL,
    description TEXT NULL,
    demo_url VARCHAR(255) NULL,
    status ENUM('pending','published','rejected') NOT NULL DEFAULT 'pending',
    published_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_showcases_user (user_id),
    KEY idx_showcases_status (status),
    CONSTRAINT fk_showcases_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
