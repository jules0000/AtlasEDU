<?php

declare(strict_types=1);

require_once __DIR__ . '/env.php';
loadEnv(dirname(__DIR__) . '/.env');

if (session_status() === PHP_SESSION_NONE) {
    $sessionName = (string) env('SESSION_NAME', 'AtlasEDU_session');
    session_name($sessionName !== '' ? $sessionName : 'AtlasEDU_session');
    session_start();
}

if (env('APP_DEBUG', 'true') === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

require_once __DIR__ . '/dbconnection.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/FamilyPortal.php';
require_once __DIR__ . '/family_portal_helpers.php';
require_once __DIR__ . '/TenantContext.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/AuditLog.php';
require_once __DIR__ . '/PlanLimits.php';
require_once __DIR__ . '/TenantQuery.php';
require_once __DIR__ . '/TeacherContext.php';
require_once __DIR__ . '/StripeService.php';
require_once __DIR__ . '/NotificationService.php';
require_once __DIR__ . '/helpers.php';
