-- Portfolio Management System: schema and demo seed
--
-- Import on a fresh MariaDB/MySQL database:
--   mysql -u root -e "CREATE DATABASE portfolio_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
--   mysql -u root portfolio_management < database/portfolio_management.sql
--
-- Seed data is fake and for local demonstration only. All seed accounts
-- use @example.com addresses and the single demo-only password documented
-- in README.md. Do not use this seed in any real deployment.

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `account_status` enum('active','disabled') NOT NULL DEFAULT 'active',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `companies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `symbol` varchar(20) NOT NULL,
  `company_name` varchar(150) NOT NULL,
  `sector` varchar(100) NOT NULL,
  `current_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `symbol` (`symbol`),
  KEY `idx_companies_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `demat_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `account_name` varchar(100) NOT NULL,
  `account_holder` varchar(100) NOT NULL,
  `broker_name` varchar(100) NOT NULL,
  `boid` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `boid` (`boid`),
  KEY `fk_demat_user` (`user_id`),
  KEY `idx_demat_user_created` (`user_id`,`created_at`,`id`),
  CONSTRAINT `fk_demat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `holdings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `demat_id` int(10) unsigned NOT NULL,
  `company_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 0,
  `purchase_price` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_demat_company` (`demat_id`,`company_id`),
  KEY `fk_holding_company` (`company_id`),
  CONSTRAINT `fk_holding_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_holding_demat` FOREIGN KEY (`demat_id`) REFERENCES `demat_accounts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ipo_news` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `created_by` int(10) unsigned NOT NULL,
  `type` enum('ipo','news') NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `publication_date` date NOT NULL,
  `source_url` varchar(500) DEFAULT NULL,
  `rss_feed_url` varchar(500) DEFAULT NULL COMMENT 'RSS feed source URL for attribution and analytics (deduplication by source_url)',
  `status` enum('published','unpublished') NOT NULL DEFAULT 'unpublished',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_ipo_news_source` (`source_url`),
  KEY `fk_ipo_news_user` (`created_by`),
  KEY `idx_ipo_news_date` (`publication_date`),
  KEY `idx_ipo_news_status` (`status`),
  CONSTRAINT `fk_ipo_news_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `idx_password_resets_user` (`user_id`),
  KEY `idx_password_resets_expires` (`expires_at`),
  CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `endpoint` varchar(50) NOT NULL,
  `attempt_count` int(11) DEFAULT 0,
  `window_start` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_attempt` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `locked_until` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ip_endpoint` (`ip_address`,`endpoint`),
  KEY `idx_window_start` (`window_start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Demo seed. Every account below uses the demo-only password documented
-- in README.md (a bcrypt hash is stored, never the plain password).
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`) VALUES
  (1, 'Demo Admin', 'admin@example.com', '$2y$10$6XbPFoT.niWmPI/BVrtpNOYVM7Om/xuips2TOU7pPhkDoG25EAMI2', 'admin'),
  (2, 'Demo User One', 'user1@example.com', '$2y$10$6XbPFoT.niWmPI/BVrtpNOYVM7Om/xuips2TOU7pPhkDoG25EAMI2', 'user'),
  (3, 'Demo User Two', 'user2@example.com', '$2y$10$6XbPFoT.niWmPI/BVrtpNOYVM7Om/xuips2TOU7pPhkDoG25EAMI2', 'user');

INSERT INTO `companies` (`id`, `symbol`, `company_name`, `sector`, `current_price`, `status`) VALUES
  (1, 'DALPHA', 'Demo Alpha Bank Ltd', 'Banking', 450.00, 'active'),
  (2, 'DBETA', 'Demo Beta Hydropower Ltd', 'Hydropower', 320.50, 'active'),
  (3, 'DGAMMA', 'Demo Gamma Insurance Ltd', 'Insurance', 780.25, 'active');

INSERT INTO `demat_accounts` (`id`, `user_id`, `account_name`, `account_holder`, `broker_name`, `boid`) VALUES
  (1, 2, 'Personal Portfolio', 'Demo User One', 'Demo Securities (Broker 1)', '1301000000000001'),
  (2, 2, 'Family Portfolio', 'Demo User Two', 'Demo Securities (Broker 1)', '1301000000000002'),
  (3, 3, 'Personal Portfolio', 'Demo User Two', 'Demo Capital (Broker 2)', '1301000000000003');

INSERT INTO `holdings` (`id`, `demat_id`, `company_id`, `quantity`, `purchase_price`) VALUES
  (1, 1, 1, 100, 400.00),
  (2, 1, 2, 50, 300.00),
  (3, 2, 3, 25, 700.00),
  (4, 3, 1, 40, 420.00);

INSERT INTO `ipo_news` (`created_by`, `type`, `title`, `content`, `publication_date`, `status`) VALUES
  (1, 'ipo', 'Demo Alpha Bank announces dividend', 'Demo Alpha Bank Ltd has announced a demo dividend of Rs. 10 per share for shareholders on record. This entry is sample data for local demonstration only.', '2026-01-05', 'published'),
  (1, 'news', 'Demo Beta Hydropower completes trial run', 'Demo Beta Hydropower Ltd reports a successful trial run at its demo plant. This entry is sample data for local demonstration only.', '2026-01-06', 'published');
