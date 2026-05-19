<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

PlanLimits::requireFeature($dbh, $tenantId, 'export');

$type = $_GET['type'] ?? 'students';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $type . '-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');

if ($type === 'students') {
    fputcsv($out, ['ID', 'Name', 'Email', 'StudentID', 'Class', 'Admission']);
    $stmt = $dbh->prepare(
        'SELECT s.ID, s.StudentName, s.StudentEmail, s.StuID, c.ClassName, s.DateofAdmission
         FROM tblstudent s LEFT JOIN tblclass c ON c.ID = s.StudentClass
         WHERE s.tenant_id = :tid ORDER BY s.StudentName'
    );
    $stmt->execute([':tid' => $tenantId]);
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        fputcsv($out, $row);
    }
} elseif ($type === 'attendance') {
    fputcsv($out, ['Date', 'Student', 'Class', 'Status']);
    $stmt = $dbh->prepare(
        'SELECT ar.attendance_date, s.StudentName, c.ClassName, ar.status
         FROM attendance_records ar
         JOIN tblstudent s ON s.ID = ar.student_id
         JOIN tblclass c ON c.ID = ar.class_id
         WHERE ar.tenant_id = :tid ORDER BY ar.attendance_date DESC LIMIT 5000'
    );
    $stmt->execute([':tid' => $tenantId]);
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        fputcsv($out, $row);
    }
} elseif ($type === 'fees') {
    fputcsv($out, ['Student', 'Fee', 'Amount', 'Due', 'Status']);
    $stmt = $dbh->prepare(
        'SELECT s.StudentName, fh.name, fi.amount, fi.due_date, fi.status
         FROM fee_invoices fi
         JOIN tblstudent s ON s.ID = fi.student_id
         JOIN fee_heads fh ON fh.id = fi.fee_head_id
         WHERE fi.tenant_id = :tid'
    );
    $stmt->execute([':tid' => $tenantId]);
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        fputcsv($out, $row);
    }
}

fclose($out);
exit;
