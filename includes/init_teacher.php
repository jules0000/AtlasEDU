<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

Auth::requireRoles([Auth::ROLE_TEACHER]);

global $dbh;
$tenantId = TenantContext::requireTenant($dbh);
$teacherUserId = (int) Auth::userId();
$teacherBase = '..';
