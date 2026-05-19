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
