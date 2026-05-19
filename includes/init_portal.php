<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

Auth::requireLogin();
global $dbh;
TenantContext::resolve($dbh);
$tenantId = TenantContext::id();
