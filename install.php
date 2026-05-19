<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/env.php';
loadEnv(__DIR__ . '/.env');

$host = (string) env('DB_HOST', 'localhost');
$user = (string) env('DB_USER', 'root');
$pass = (string) env('DB_PASS', '');
$dbName = (string) env('DB_NAME', 'AtlasEDU');

$messages = [];

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbName`");

    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Cannot read schema.sql');
    }
    foreach (array_filter(array_map('trim', explode(';', $schema))) as $stmt) {
        if ($stmt !== '' && !str_starts_with($stmt, '--')) {
            $pdo->exec($stmt);
        }
    }
    $messages[] = 'Schema applied.';

    $seed = file_get_contents(__DIR__ . '/database/seed.sql');
    if ($seed) {
        foreach (array_filter(array_map('trim', explode(';', $seed))) as $stmt) {
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }
    }
    $messages[] = 'Seed data applied.';

    $migratePlans = __DIR__ . '/database/migrate_plans_generous.sql';
    if (is_file($migratePlans)) {
        $sql = file_get_contents($migratePlans);
        if ($sql) {
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                if ($stmt !== '' && !str_starts_with($stmt, '--')) {
                    $pdo->exec($stmt);
                }
            }
            $messages[] = 'Generous plan tiers applied.';
        }
    }

    // Migrate legacy tbladmin if present
    $cols = $pdo->query("SHOW COLUMNS FROM tbladmin LIKE 'tenant_id'")->fetch();
    if (!$cols) {
        $pdo->exec('ALTER TABLE tbladmin ADD COLUMN tenant_id INT UNSIGNED NULL, ADD COLUMN user_id INT UNSIGNED NULL');
    }

    $demoTenant = $pdo->query("SELECT id FROM tenants WHERE slug = 'demo'")->fetch();
    if (!$demoTenant) {
        $pdo->exec("INSERT INTO tenants (name, slug, status) VALUES ('Demo School', 'demo', 'active')");
        $tenantId = (int) $pdo->lastInsertId();
        $plan = $pdo->query("SELECT id FROM subscription_plans WHERE code = 'standard'")->fetch();
        if ($plan) {
            $trialEnd = date('Y-m-d H:i:s', strtotime('+' . (int) env('TRIAL_DAYS', 14) . ' days'));
            $stmt = $pdo->prepare(
                'INSERT INTO tenant_subscriptions (tenant_id, plan_id, status, trial_ends_at, current_period_end)
                 VALUES (:tid, :pid, :status, :trial, :end)'
            );
            $stmt->execute([
                ':tid' => $tenantId,
                ':pid' => $plan['id'],
                ':status' => 'trialing',
                ':trial' => $trialEnd,
                ':end' => $trialEnd,
            ]);
        }
    } else {
        $tenantId = (int) $demoTenant['id'];
    }

  // Super admin
    $superEmail = (string) env('SUPER_ADMIN_EMAIL', 'super@AtlasEDU.local');
    $exists = $pdo->prepare('SELECT id FROM users WHERE email = :e AND role = :r');
    $exists->execute([':e' => $superEmail, ':r' => 'super_admin']);
    if (!$exists->fetch()) {
        $hash = password_hash((string) env('SUPER_ADMIN_PASSWORD', 'ChangeMe123!'), PASSWORD_DEFAULT);
        $pdo->prepare(
            'INSERT INTO users (tenant_id, email, password_hash, name, role, is_active, email_verified_at)
             VALUES (NULL, :email, :hash, :name, :role, 1, NOW())'
        )->execute([
            ':email' => $superEmail,
            ':hash' => $hash,
            ':name' => 'Super Admin',
            ':role' => 'super_admin',
        ]);
        $messages[] = 'Super admin created: ' . $superEmail;
    }

    // Demo school admin from legacy or new
    $adminEmail = 'admin@demo.eduauth.local';
    $existsAdmin = $pdo->prepare('SELECT id FROM users WHERE email = :e AND tenant_id = :t');
    $existsAdmin->execute([':e' => $adminEmail, ':t' => $tenantId]);
    if (!$existsAdmin->fetch()) {
        $hash = password_hash('Admin123!', PASSWORD_DEFAULT);
        $pdo->prepare(
            'INSERT INTO users (tenant_id, email, password_hash, name, role, is_active, email_verified_at)
             VALUES (:tid, :email, :hash, :name, :role, 1, NOW())'
        )->execute([
            ':tid' => $tenantId,
            ':email' => $adminEmail,
            ':hash' => $hash,
            ':name' => 'Demo Admin',
            ':role' => 'school_admin',
        ]);
        $messages[] = 'Demo school admin: ' . $adminEmail . ' / Admin123!';
    }

    // Legacy column migrations (existing DBs created before schema updates)
    foreach (['tblclass', 'tblstudent', 'tblnotice', 'tblpublicnotice', 'tblpage'] as $table) {
        $check = $pdo->query("SHOW TABLES LIKE '$table'")->fetch();
        if (!$check) {
            continue;
        }
        $col = $pdo->query("SHOW COLUMNS FROM `$table` LIKE 'tenant_id'")->fetch();
        if (!$col) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN tenant_id INT UNSIGNED NULL");
            $pdo->exec("UPDATE `$table` SET tenant_id = $tenantId WHERE tenant_id IS NULL");
        }
    }
    $studentUserCol = $pdo->query("SHOW COLUMNS FROM tblstudent LIKE 'user_id'")->fetch();
    if (!$studentUserCol) {
        $pdo->exec('ALTER TABLE tblstudent ADD COLUMN user_id INT UNSIGNED NULL');
        $messages[] = 'Added tblstudent.user_id column.';
    }
    $usersStudentCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'student_id'")->fetch();
    if (!$usersStudentCol) {
        $pdo->exec('ALTER TABLE users ADD COLUMN student_id INT UNSIGNED NULL');
        $messages[] = 'Added users.student_id column.';
    }

    $familyEmail = 'family@demo.eduauth.local';
    $familyPass = 'Family123!';
    $existsFamily = $pdo->prepare('SELECT id FROM users WHERE email = :e AND tenant_id = :t');
    $existsFamily->execute([':e' => $familyEmail, ':t' => $tenantId]);
    if (!$existsFamily->fetch()) {
        $clsStmt = $pdo->prepare('SELECT ID FROM tblclass WHERE tenant_id = :tid LIMIT 1');
        $clsStmt->execute([':tid' => $tenantId]);
        $classRow = $clsStmt->fetch();
        if (!$classRow) {
            $pdo->prepare('INSERT INTO tblclass (tenant_id, ClassName, Section) VALUES (:tid, :cn, :sec)')
                ->execute([':tid' => $tenantId, ':cn' => 'Grade 5', ':sec' => 'A']);
            $classId = (int) $pdo->lastInsertId();
        } else {
            $classId = (int) $classRow['ID'];
        }
        $familyHash = password_hash($familyPass, PASSWORD_DEFAULT);
        $demoUsername = 'demostudent';
        $pdo->prepare(
            'INSERT INTO tblstudent (tenant_id, StudentName, StuID, StudentClass, StudentEmail, UserName, Password)
             VALUES (:tid, :name, :stuid, :cls, :em, :un, :pw)'
        )->execute([
            ':tid' => $tenantId,
            ':name' => 'Demo Student',
            ':stuid' => 'DEMO001',
            ':cls' => $classId,
            ':em' => $familyEmail,
            ':un' => $demoUsername,
            ':pw' => $familyHash,
        ]);
        $demoStudentId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            'INSERT INTO users (tenant_id, email, password_hash, name, role, student_id, is_active, email_verified_at)
             VALUES (:tid, :email, :hash, :name, :role, :sid, 1, NOW())'
        )->execute([
            ':tid' => $tenantId,
            ':email' => $familyEmail,
            ':hash' => $familyHash,
            ':name' => 'Demo Student',
            ':role' => 'student',
            ':sid' => $demoStudentId,
        ]);
        $demoUserId = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE tblstudent SET user_id = :uid WHERE ID = :sid')
            ->execute([':uid' => $demoUserId, ':sid' => $demoStudentId]);
        $messages[] = 'Demo family portal (student & parent): ' . $familyEmail . ' / ' . $familyPass
            . ' — or username "' . $demoUsername . '" (school slug: demo)';
    }

    $pdo->exec("INSERT IGNORE INTO schema_migrations (version) VALUES ('1.0.0')");
    $messages[] = 'Installation complete.';
} catch (Throwable $e) {
    $messages[] = 'Error: ' . $e->getMessage();
}

?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>AtlasEDU — Install</title>
  <link rel="stylesheet" href="assets/css/bootstrap.css">
</head>
<body class="p-5">
  <h1>AtlasEDU Installer</h1>
  <ul><?php foreach ($messages as $m): ?><li><?= htmlspecialchars($m) ?></li><?php endforeach; ?></ul>
  <p><a href="home.php">Go to marketing site</a> | <a href="login.php">Login</a></p>
</body>
</html>
