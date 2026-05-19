<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

$classId = get_int('class_id');
TeacherContext::assertClassAccess($dbh, $tenantId, $teacherUserId, $classId);

$classStmt = $dbh->prepare('SELECT ClassName, Section FROM tblclass WHERE ID = :id AND tenant_id = :tid');
$classStmt->execute([':id' => $classId, ':tid' => $tenantId]);
$classRow = $classStmt->fetch(PDO::FETCH_ASSOC);

$students = $dbh->prepare(
    'SELECT StudentName, StuID, StudentEmail, Gender, ContactNumber
     FROM tblstudent WHERE tenant_id = :tid AND StudentClass = :cid ORDER BY StudentName'
);
$students->execute([':tid' => $tenantId, ':cid' => $classId]);
$studentList = $students->fetchAll(PDO::FETCH_ASSOC);

$teacherPageTitle = 'Class roster';
include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <nav class="mb-3"><a href="classes.php">&larr; My classes</a></nav>
      <h3 class="page-title"><?= e(($classRow['ClassName'] ?? '') . ' — ' . ($classRow['Section'] ?? '')) ?></h3>
      <p class="text-muted">Read-only roster</p>
      <table class="table table-bordered">
        <thead>
          <tr><th>Name</th><th>Student ID</th><th>Email</th><th>Gender</th><th>Contact</th></tr>
        </thead>
        <tbody>
        <?php foreach ($studentList as $s): ?>
          <tr>
            <td><?= e($s['StudentName']) ?></td>
            <td><?= e($s['StuID']) ?></td>
            <td><?= e($s['StudentEmail']) ?></td>
            <td><?= e($s['Gender']) ?></td>
            <td><?= e((string) $s['ContactNumber']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$studentList): ?>
          <tr><td colspan="5" class="text-muted">No students in this class.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>


