<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

$teacherPageTitle = 'My classes';
$assigned = TeacherContext::assignedClasses($dbh, $tenantId, $teacherUserId);

include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <h3 class="page-title">My classes</h3>
      <?php if (!$assigned): ?>
      <div class="teacher-empty">
        <p><strong>No classes assigned</strong></p>
        <p class="small mb-0">Ask your school admin to assign you from Teachers in the admin panel.</p>
      </div>
      <?php else: ?>
      <div class="row">
        <?php foreach ($assigned as $c):
            $cntStmt = $dbh->prepare('SELECT COUNT(*) FROM tblstudent WHERE tenant_id = :tid AND StudentClass = :cid');
            $cntStmt->execute([':tid' => $tenantId, ':cid' => (int) $c['ID']]);
            $studentCount = (int) $cntStmt->fetchColumn();
        ?>
        <div class="col-md-6 col-lg-4 grid-margin">
          <div class="card teacher-class-card">
            <div class="card-body">
              <h5><?= e($c['ClassName']) ?> — <?= e($c['Section']) ?></h5>
              <?php if (!empty($c['subject_name'])): ?>
              <p class="text-muted small mb-2">Subject: <?= e($c['subject_name']) ?></p>
              <?php endif; ?>
              <p class="mb-3"><i class="icon-people"></i> <?= $studentCount ?> student<?= $studentCount === 1 ? '' : 's' ?></p>
              <a href="roster.php?class_id=<?= (int) $c['ID'] ?>" class="btn btn-outline-primary btn-sm mr-1">View roster</a>
              <a href="attendance.php?class_id=<?= (int) $c['ID'] ?>" class="btn btn-success btn-sm">Attendance</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>


