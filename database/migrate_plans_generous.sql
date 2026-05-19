-- Generous plan tiers for AtlasEDU
-- Safe on empty DBs: creates billing tables if missing, then upserts plans.
-- For a full SaaS install (all tables), run database/schema.sql + install.php instead.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS tenants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  logo VARCHAR(255) NULL,
  primary_color VARCHAR(20) DEFAULT '#28a745',
  timezone VARCHAR(64) DEFAULT 'UTC',
  email_from_name VARCHAR(255) NULL,
  status ENUM('active','suspended','pending') DEFAULT 'pending',
  custom_domain VARCHAR(255) NULL,
  campus_parent_id INT UNSIGNED NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subscription_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  price_monthly DECIMAL(10,2) NOT NULL DEFAULT 0,
  max_students INT UNSIGNED NOT NULL DEFAULT 200,
  max_teachers INT UNSIGNED NOT NULL DEFAULT 5,
  features JSON NULL,
  stripe_price_id VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tenant_subscriptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT UNSIGNED NOT NULL,
  plan_id INT UNSIGNED NOT NULL,
  status ENUM('trialing','active','past_due','canceled','unpaid') DEFAULT 'trialing',
  stripe_customer_id VARCHAR(100) NULL,
  stripe_subscription_id VARCHAR(100) NULL,
  trial_ends_at DATETIME NULL,
  current_period_start DATETIME NULL,
  current_period_end DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  FOREIGN KEY (plan_id) REFERENCES subscription_plans(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO subscription_plans (code, name, price_monthly, max_students, max_teachers, features, stripe_price_id) VALUES
('starter', 'Starter', 39.00, 400, 5,
 '["attendance","notices","public_notices","reports","export","fees","grades","student_portal","parent_portal","teachers","email_notifications","cms","audit_log"]',
 NULL),
('standard', 'Standard', 99.00, 1000, 25,
 '["attendance","notices","public_notices","reports","export","fees","grades","student_portal","parent_portal","teachers","email_notifications","cms","audit_log","sms","bulk_import","homework","pdf_reports","priority_support"]',
 NULL),
('pro', 'Pro', 199.00, 2500, 100,
 '["attendance","notices","public_notices","reports","export","fees","grades","student_portal","parent_portal","teachers","email_notifications","cms","audit_log","sms","bulk_import","homework","pdf_reports","priority_support","api","custom_domain","multi_campus","sso"]',
 NULL)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  price_monthly = VALUES(price_monthly),
  max_students = VALUES(max_students),
  max_teachers = VALUES(max_teachers),
  features = VALUES(features);
