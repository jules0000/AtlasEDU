<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

Auth::requireLogin();
Auth::requireRoles([Auth::ROLE_SCHOOL_ADMIN, Auth::ROLE_SUPER_ADMIN]);

global $dbh;
$tenantId = TenantContext::requireTenant($dbh);

function tenant_scope_params(int $tenantId): array
{
    return [':tenant_id' => $tenantId];
}
