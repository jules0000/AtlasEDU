<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/bootstrap.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$path = trim($_GET['path'] ?? '', '/');
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? ($_GET['api_key'] ?? '');

if ($apiKey === '') {
    http_response_code(401);
    echo json_encode(['error' => 'API key required']);
    exit;
}

$stmt = $dbh->prepare('SELECT * FROM api_keys WHERE api_key = :k AND is_active = 1');
$stmt->execute([':k' => $apiKey]);
$keyRow = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$keyRow) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid API key']);
    exit;
}

$tenantId = (int) $keyRow['tenant_id'];
$dbh->prepare('UPDATE api_keys SET last_used_at = NOW() WHERE id = :id')->execute([':id' => $keyRow['id']]);

if (!PlanLimits::hasFeature($dbh, $tenantId, 'api')) {
    http_response_code(403);
    echo json_encode(['error' => 'API access requires a Pro subscription']);
    exit;
}

if ($path === 'students' && $method === 'GET') {
    $q = $dbh->prepare('SELECT ID, StudentName, StuID, StudentEmail FROM tblstudent WHERE tenant_id = :tid LIMIT 100');
    $q->execute([':tid' => $tenantId]);
    echo json_encode(['data' => $q->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

if ($path === 'attendance' && $method === 'GET') {
    $date = $_GET['date'] ?? date('Y-m-d');
    $q = $dbh->prepare(
        'SELECT ar.*, s.StudentName FROM attendance_records ar
         JOIN tblstudent s ON s.ID = ar.student_id
         WHERE ar.tenant_id = :tid AND ar.attendance_date = :d'
    );
    $q->execute([':tid' => $tenantId, ':d' => $date]);
    echo json_encode(['data' => $q->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

if ($path === 'webhooks' && $method === 'POST') {
    $payload = json_decode(file_get_contents('php://input') ?: '{}', true);
    echo json_encode(['received' => true, 'event' => $payload['event'] ?? null]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Not found', 'endpoints' => ['GET /students', 'GET /attendance?date=', 'POST /webhooks']]);
