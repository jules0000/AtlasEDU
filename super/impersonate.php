<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
Auth::requireRoles([Auth::ROLE_SUPER_ADMIN]);

$slug = $_GET['tenant'] ?? '';
$stmt = $dbh->prepare(
    'SELECT u.* FROM users u JOIN tenants t ON t.id = u.tenant_id
     WHERE t.slug = :slug AND u.role = :role LIMIT 1'
);
$stmt->execute([':slug' => $slug, ':role' => Auth::ROLE_SCHOOL_ADMIN]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if ($user) {
    Auth::loginUser($user, (int) $user['tenant_id']);
    AuditLog::write($dbh, 'super.impersonate', 'tenant', (int) $user['tenant_id']);
    redirect(app_url('dashboard.php'));
}
redirect(app_url('super/index.php'));
