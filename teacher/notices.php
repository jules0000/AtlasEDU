<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

$teacherPageTitle = 'Notices';
$noticeList = TeacherContext::noticesForTeacher($dbh, $tenantId, $teacherUserId, 50);

$publicStmt = $dbh->prepare(
    'SELECT NoticeTitle, NoticeMessage, CreationDate FROM tblpublicnotice
     WHERE tenant_id = :tid ORDER BY ID DESC LIMIT 10'
);
$publicStmt->execute([':tid' => $tenantId]);
$publicList = $publicStmt->fetchAll(PDO::FETCH_ASSOC);

include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <h3 class="page-title">Notices</h3>
      <div class="row">
        <div class="col-lg-7">
          <h5 class="mb-3">Class notices (your classes)</h5>
          <?php if ($noticeList): ?>
            <?php foreach ($noticeList as $n): ?>
            <div class="card mb-3 teacher-notice-item">
              <div class="card-body">
                <h6 class="card-title"><?= e($n['NoticeTitle']) ?></h6>
                <div class="card-text notice-body"><?= notice_message_html($n['NoticeMsg'] ?? '') ?></div>
                <small class="text-muted"><?= e(date('M j, Y g:i A', strtotime($n['CreationDate']))) ?></small>
              </div>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="text-muted">No class notices for your assigned classes.</p>
          <?php endif; ?>
        </div>
        <div class="col-lg-5">
          <h5 class="mb-3">School-wide announcements</h5>
          <?php if ($publicList): ?>
            <?php foreach ($publicList as $p): ?>
            <div class="card mb-3">
              <div class="card-body">
                <h6><?= e($p['NoticeTitle']) ?></h6>
                <div class="small notice-body"><?= notice_message_html($p['NoticeMessage'] ?? '') ?></div>
                <small class="text-muted"><?= e(date('M j, Y', strtotime($p['CreationDate']))) ?></small>
              </div>
            </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="text-muted">No public notices.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>
