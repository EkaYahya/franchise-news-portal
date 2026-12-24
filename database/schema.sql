CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS news_articles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(200) NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    summary VARCHAR(500) NULL,
    category VARCHAR(30) NOT NULL DEFAULT 'waralaba',
    image VARCHAR(255) NULL,
    image_caption VARCHAR(255) NULL,
    content MEDIUMTEXT NOT NULL,
    source_url VARCHAR(700) NULL,
    source_hash CHAR(64) NULL UNIQUE,
    source_name VARCHAR(150) NULL,
    source_title VARCHAR(500) NULL,
    source_published_at DATETIME NULL,
    cta_brand_slug VARCHAR(180) NULL,
    review_note VARCHAR(1000) NULL,
    model VARCHAR(120) NULL,
    origin ENUM('ai','manual') NOT NULL DEFAULT 'manual',
    status ENUM('draft','published','rejected') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    published_at DATETIME NULL,
    INDEX idx_news_status (status, published_at),
    INDEX idx_news_category (status, category, published_at),
    INDEX idx_news_daily (origin, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rate_limits (
    bucket CHAR(64) PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS worker_state (
    id TINYINT UNSIGNED PRIMARY KEY,
    run_id CHAR(32) NOT NULL,
    status ENUM('running','finished','failed') NOT NULL,
    message VARCHAR(1000) NULL,
    started_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    drafts INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
