<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

PlanLimits::requireFeature($dbh, $tenantId, 'pdf_reports');

$studentId = get_int('student_id');
$termId = get_int('term_id');
$tenant = TenantContext::get();
$schoolName = $tenant['name'] ?? (string) env('APP_NAME', 'AtlasEDU');

$students = $dbh->prepare('SELECT ID, StudentName, StuID, StudentClass FROM tblstudent WHERE tenant_id = :tid ORDER BY StudentName');
$students->execute([':tid' => $tenantId]);
$studentList = $students->fetchAll(PDO::FETCH_ASSOC);

$terms = $dbh->prepare('SELECT id, name FROM exam_terms WHERE tenant_id = :tid ORDER BY name');
$terms->execute([':tid' => $tenantId]);
$termList = $terms->fetchAll(PDO::FETCH_ASSOC);

$student = null;
$marks = [];
$className = '';
$termName = '';

if ($studentId && $termId) {
    $stu = $dbh->prepare('SELECT * FROM tblstudent WHERE ID = :id AND tenant_id = :tid');
    $stu->execute([':id' => $studentId, ':tid' => $tenantId]);
    $student = $stu->fetch(PDO::FETCH_ASSOC);
    if ($student && !empty($student['StudentClass'])) {
        $cls = $dbh->prepare('SELECT ClassName, Section FROM tblclass WHERE ID = :id AND tenant_id = :tid');
        $cls->execute([':id' => $student['StudentClass'], ':tid' => $tenantId]);
        $c = $cls->fetch(PDO::FETCH_ASSOC);
        $className = $c ? trim($c['ClassName'] . ' ' . $c['Section']) : '';
    }
    $stmt = $dbh->prepare(
        'SELECT sub.name AS subject_name, er.marks_obtained, er.max_marks, er.grade
         FROM exam_results er
         JOIN subjects sub ON sub.id = er.subject_id
         WHERE er.tenant_id = :tid AND er.student_id = :sid AND er.exam_term_id = :term
         ORDER BY sub.name'
    );
    $stmt->execute([':tid' => $tenantId, ':sid' => $studentId, ':term' => $termId]);
    $marks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $termName = '';
    foreach ($termList as $t) {
        if ((int) $t['id'] === $termId) {
            $termName = $t['name'];
            break;
        }
    }
}

$printMode = isset($_GET['print']) && $student && $marks;

if ($printMode) {
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Report card — <?= e($student['StudentName']) ?></title>
  <style>
    body { font-family: Georgia, serif; max-width: 720px; margin: 2rem auto; color: #111; }
    h1 { font-size: 1.4rem; margin: 0 0 0.25rem; }
    .meta { color: #444; margin-bottom: 1.5rem; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ccc; padding: 0.5rem 0.75rem; text-align: left; }
    th { background: #f5f5f5; }
    @media print { .no-print { display: none; } }
  </style>
</head>
<body>
  <p class="no-print"><a href="report-card.php?student_id=<?= $studentId ?>&term_id=<?= $termId ?>">← Back</a>
    <button onclick="window.print()">Print / Save PDF</button></p>
  <h1><?= e($schoolName) ?></h1>
  <p class="meta">Report card · <?= e($termName ?? '') ?></p>
  <p><strong><?= e($student['StudentName']) ?></strong><br>
    ID: <?= e($student['StuID'] ?? '') ?> · Class: <?= e($className) ?></p>
  <table>
    <thead><tr><th>Subject</th><th>Marks</th><th>Grade</th></tr></thead>
    <tbody>
      <?php foreach ($marks as $m): ?>
      <tr>
        <td><?= e($m['subject_name']) ?></td>
        <td><?= e((string) $m['marks_obtained']) ?> / <?= e((string) $m['max_marks']) ?></td>
        <td><?= e($m['grade'] ?? '—') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <p class="meta" style="margin-top:2rem">Generated <?= date('F j, Y') ?> · AtlasEDU</p>
</body>
</html>
    <?php
    exit;
}

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3 class="page-title">Report card</h3>
    <p class="text-muted">Print-friendly grade summary for a student. Use Print → Save as PDF in your browser.</p>
    <form method="get" class="card p-4 mb-4" style="max-width:560px">
      <div class="form-group">
        <label>Student</label>
        <select name="student_id" class="form-control" required>
          <option value="">Select student</option>
          <?php foreach ($studentList as $s): ?>
          <option value="<?= (int) $s['ID'] ?>" <?= $studentId === (int) $s['ID'] ? 'selected' : '' ?>><?= e($s['StudentName']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Term</label>
        <select name="term_id" class="form-control" required>
          <option value="">Select term</option>
          <?php foreach ($termList as $t): ?>
          <option value="<?= (int) $t['id'] ?>" <?= $termId === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-primary">Preview</button>
      <?php if ($studentId && $termId): ?>
      <a href="report-card.php?student_id=<?= $studentId ?>&term_id=<?= $termId ?>&print=1" class="btn btn-outline-secondary ml-2" target="_blank">Open print view</a>
      <?php endif; ?>
    </form>
    <?php if ($student && $marks): ?>
    <div class="card p-4">
      <h5><?= e($student['StudentName']) ?> — <?= e($termName ?? '') ?></h5>
      <table class="table table-bordered">
        <thead><tr><th>Subject</th><th>Marks</th><th>Grade</th></tr></thead>
        <tbody>
          <?php foreach ($marks as $m): ?>
          <tr>
            <td><?= e($m['subject_name']) ?></td>
            <td><?= e((string) $m['marks_obtained']) ?> / <?= e((string) $m['max_marks']) ?></td>
            <td><?= e($m['grade'] ?? '—') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php elseif ($studentId && $termId): ?>
    <div class="alert alert-info">No marks recorded for this student and term yet.</div>
    <?php endif; ?>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>

