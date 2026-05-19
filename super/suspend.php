<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
Auth::requireRoles([Auth::ROLE_SUPER_ADMIN]);

$id = get_int('id');
if ($id) {
    $dbh->prepare('UPDATE tenants SET status = :st WHERE id = :id')->execute([':st' => 'suspended', ':id' => $id]);
    AuditLog::write($dbh, 'super.suspend', 'tenant', $id);
}
redirect(app_url('super/index.php'));
