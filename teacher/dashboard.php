<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

$teacherPageTitle = 'Dashboard';
$userId = $teacherUserId;

$classList = TeacherContext::assignedClasses($dbh, $tenantId, $userId);
$stats = TeacherContext::dashboardStats($dbh, $tenantId, $userId);
$noticeList = TeacherContext::noticesForTeacher($dbh, $tenantId, $userId, 6);

$classCount = $stats['class_count'];
$studentCount = $stats['student_count'];
$markedToday = $stats['marked_today'];
$attendancePct = $stats['attendance_pct'];
$unmarkedClasses = $stats['unmarked_class_count'];

$teacherName = $_SESSION['user_name'] ?? 'Teacher';
$greeting = (int) date('H') < 12 ? 'Good morning' : ((int) date('H') < 17 ? 'Good afternoon' : 'Good evening');

include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <div class="teacher-welcome">
        <h3><?= e($greeting) ?>, <?= e($teacherName) ?></h3>
        <p>Mark attendance, view rosters, enter grades, and stay updated on school notices.</p>
        <?php if ($unmarkedClasses > 0): ?>
        <p class="text-warning mb-0"><strong><?= (int) $unmarkedClasses ?></strong> class<?= $unmarkedClasses === 1 ? '' : 'es' ?> still need attendance today.</p>
        <?php endif; ?>
      </div>
      <div class="row">
        <div class="col-sm-6 col-lg-3 grid-margin stretch-card">
          <div class="card teacher-stat-card">
            <div class="card-body d-flex align-items-center">
              <div class="stat-icon bg-classes mr-3"><i class="icon-grid"></i></div>
              <div>
                <div class="stat-label">My classes</div>
                <h4><?= $classCount ?></h4>
              </div>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3 grid-margin stretch-card">
          <div class="card teacher-stat-card">
            <div class="card-body d-flex align-items-center">
              <div class="stat-icon bg-students mr-3"><i class="icon-people"></i></div>
              <div>
                <div class="stat-label">Students</div>
                <h4><?= (int) $studentCount ?></h4>
              </div>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3 grid-margin stretch-card">
          <div class="card teacher-stat-card">
            <div class="card-body d-flex align-items-center">
              <div class="stat-icon bg-attendance mr-3"><i class="icon-calendar"></i></div>
              <div>
                <div class="stat-label">Marked today</div>
                <h4><?= (int) $markedToday ?> <small class="text-muted">(<?= (int) $attendancePct ?>%)</small></h4>
              </div>
            </div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3 grid-margin stretch-card">
          <div class="card teacher-stat-card">
            <div class="card-body d-flex align-items-center">
              <div class="stat-icon bg-notices mr-3"><i class="icon-doc"></i></div>
              <div>
                <div class="stat-label">Notices</div>
                <h4><?= count($noticeList) ?></h4>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-12">
          <a href="attendance.php" class="btn btn-success btn-sm mr-2">Take attendance</a>
          <a href="classes.php" class="btn btn-outline-primary btn-sm mr-2">My classes</a>
          <?php if (PlanLimits::hasFeature($dbh, $tenantId, 'grades')): ?>
          <a href="grades.php" class="btn btn-outline-secondary btn-sm mr-2">Grades</a>
          <?php endif; ?>
          <a href="notices.php" class="btn btn-outline-secondary btn-sm">All notices</a>
        </div>
      </div>

      <div class="row">
        <div class="col-lg-7 grid-margin stretch-card">
          <div class="card">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="card-title mb-0">My classes</h4>
                <a href="attendance.php" class="btn btn-sm btn-success">Take attendance</a>
              </div>
              <?php if ($classList): ?>
              <div class="row">
                <?php foreach ($classList as $c):
                    $cntStmt = $dbh->prepare('SELECT COUNT(*) FROM tblstudent WHERE tenant_id = :tid AND StudentClass = :cid');
                    $cntStmt->execute([':tid' => $tenantId, ':cid' => (int) $c['ID']]);
                    $sc = (int) $cntStmt->fetchColumn();
                ?>
                <div class="col-md-6 mb-3">
                  <div class="teacher-class-card">
                    <h5 class="mb-1"><?= e($c['ClassName']) ?> — <?= e($c['Section']) ?></h5>
                    <?php if (!empty($c['subject_name'])): ?>
                    <p class="text-muted small mb-1"><?= e($c['subject_name']) ?></p>
                    <?php endif; ?>
                    <p class="class-meta mb-3">
                      <i class="icon-people"></i> <?= $sc ?> student<?= $sc === 1 ? '' : 's' ?>
                    </p>
                    <a href="roster.php?class_id=<?= (int) $c['ID'] ?>" class="btn btn-outline-primary btn-sm mr-1">Roster</a>
                    <a href="attendance.php?class_id=<?= (int) $c['ID'] ?>" class="btn btn-outline-success btn-sm">Attendance</a>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
              <?php else: ?>
              <div class="teacher-empty">
                <i class="icon-grid"></i>
                <p class="mb-2"><strong>No classes assigned yet</strong></p>
                <p class="small mb-0">Ask your school admin to assign you to classes from the Teachers page.</p>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="col-lg-5 grid-margin stretch-card">
          <div class="card">
            <div class="card-body">
              <h4 class="card-title mb-4">Recent notices</h4>
              <?php if ($noticeList): ?>
                <?php foreach ($noticeList as $n): ?>
                <div class="teacher-notice-item mb-3">
                  <strong><?= e($n['NoticeTitle']) ?></strong>
                  <p class="small mb-1"><?= e(notice_message_preview($n['NoticeMsg'] ?? '')) ?></p>
                  <div class="text-muted small">
                    <i class="icon-clock"></i> <?= e(date('M j, Y g:i A', strtotime($n['CreationDate']))) ?>
                  </div>
                </div>
                <?php endforeach; ?>
                <a href="notices.php" class="btn btn-sm btn-link">View all notices</a>
              <?php else: ?>
              <div class="teacher-empty py-4">
                <i class="icon-doc"></i>
                <p class="mb-0">No notices for your classes yet.</p>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>
