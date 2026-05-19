<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

$classId = get_int('class_id');
$assigned = TeacherContext::assignedClasses($dbh, $tenantId, $teacherUserId);

if ($classId && !TeacherContext::canAccessClass($dbh, $tenantId, $teacherUserId, $classId)) {
    $classId = 0;
}
if (!$classId && $assigned !== []) {
    $classId = (int) $assigned[0]['ID'];
}

$classRow = null;
$history = [];
if ($classId) {
    $cStmt = $dbh->prepare('SELECT ClassName, Section FROM tblclass WHERE ID = :id AND tenant_id = :tid');
    $cStmt->execute([':id' => $classId, ':tid' => $tenantId]);
    $classRow = $cStmt->fetch(PDO::FETCH_ASSOC);

    $fromDate = date('Y-m-d', strtotime('-30 days'));
    $hist = $dbh->prepare(
        'SELECT ar.attendance_date, ar.status, s.StudentName, s.StuID
         FROM attendance_records ar
         JOIN tblstudent s ON s.ID = ar.student_id AND s.tenant_id = ar.tenant_id
         WHERE ar.tenant_id = :tid AND ar.class_id = :cid AND ar.attendance_date >= :from
         ORDER BY ar.attendance_date DESC, s.StudentName'
    );
    $hist->execute([':tid' => $tenantId, ':cid' => $classId, ':from' => $fromDate]);
    $history = $hist->fetchAll(PDO::FETCH_ASSOC);
}

$teacherPageTitle = 'Attendance history';
include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <h3 class="page-title">Attendance history (30 days)</h3>
      <?php if (!$assigned): ?>
      <p class="alert alert-warning">No classes assigned.</p>
      <?php else: ?>
      <form method="get" class="mb-3">
        <select name="class_id" class="form-control d-inline-block w-auto" onchange="this.form.submit()">
          <?php foreach ($assigned as $c): ?>
          <option value="<?= (int) $c['ID'] ?>" <?= $classId === (int) $c['ID'] ? 'selected' : '' ?>>
            <?= e($c['ClassName'] . ' — ' . $c['Section']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </form>
      <?php if ($classRow): ?>
      <p class="text-muted"><?= e($classRow['ClassName'] . ' — ' . $classRow['Section']) ?></p>
      <table class="table table-sm table-bordered">
        <thead><tr><th>Date</th><th>Student</th><th>ID</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($history as $row): ?>
        <tr>
          <td><?= e($row['attendance_date']) ?></td>
          <td><?= e($row['StudentName']) ?></td>
          <td><?= e($row['StuID']) ?></td>
          <td><?= e(ucfirst($row['status'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$history): ?><tr><td colspan="4" class="text-muted">No records in the last 30 days.</td></tr><?php endif; ?>
        </tbody>
      </table>
      <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>
