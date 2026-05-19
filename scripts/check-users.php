<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
global $dbh;
echo "DB: " . DB_NAME . "\n\n";
try {
    $users = $dbh->query('SELECT id, email, role, tenant_id, is_active, LEFT(password_hash,20) AS hash_prefix FROM users')->fetchAll(PDO::FETCH_ASSOC);
    echo "Users (" . count($users) . "):\n";
    print_r($users);
} catch (Throwable $e) {
    echo "users error: " . $e->getMessage() . "\n";
}
try {
    $tenants = $dbh->query('SELECT id, slug, status FROM tenants')->fetchAll(PDO::FETCH_ASSOC);
    echo "\nTenants:\n";
    print_r($tenants);
} catch (Throwable $e) {
    echo "tenants error: " . $e->getMessage() . "\n";
}
try {
    $admin = $dbh->query('SELECT ID, UserName, Email FROM tbladmin LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
    echo "\nLegacy tbladmin:\n";
    print_r($admin);
} catch (Throwable $e) {
    echo "tbladmin: " . $e->getMessage() . "\n";
}

$tests = [
    ['admin@demo.eduauth.local', 'Admin123!', 1],
    ['admin@demo.AtlasEDU.local', 'Admin123!', 1],
    ['super@eduauth.local', 'ChangeMe123!', null],
];
foreach ($tests as [$email, $pass, $tid]) {
    $u = Auth::attempt($dbh, $email, $pass, $tid);
    echo "\nAttempt $email tenant=$tid: " . ($u ? 'OK role=' . $u['role'] : 'FAIL') . "\n";
}
