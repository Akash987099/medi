CREATE TABLE IF NOT EXISTS user_enquiries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    source_domain VARCHAR(253) DEFAULT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new',
    name VARCHAR(120) NOT NULL,
    email VARCHAR(191) NOT NULL,
    subject VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    INDEX idx_user_enquiries_user_id (user_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
