<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
Auth::requireFamilyPortal();
global $dbh;
$tenantId = TenantContext::requireTenant($dbh);
$userId = (int) Auth::userId();
$role = Auth::role();

$linked = FamilyPortal::linkedStudents($dbh, $tenantId, $role, $userId, Auth::studentId());
$selectedId = FamilyPortal::resolveSelectedStudentId($linked, get_int('student_id'));

$stu = null;
$noticeList = [];
$publicList = [];
$feeList = [];
$gradeList = [];
$attendance = [];

if ($selectedId > 0) {
    $student = $dbh->prepare('SELECT * FROM tblstudent WHERE ID = :id AND tenant_id = :tid');
    $student->execute([':id' => $selectedId, ':tid' => $tenantId]);
    $stu = $student->fetch(PDO::FETCH_ASSOC);

    $notices = $dbh->prepare(
        'SELECT NoticeTitle, NoticeMsg, CreationDate FROM tblnotice
         WHERE tenant_id = :tid AND ClassId = :cid ORDER BY ID DESC LIMIT 10'
    );
    $notices->execute([':tid' => $tenantId, ':cid' => $stu['StudentClass'] ?? 0]);
    $noticeList = $notices->fetchAll(PDO::FETCH_ASSOC);

    $public = $dbh->prepare(
        'SELECT NoticeTitle, NoticeMessage, CreationDate FROM tblpublicnotice
         WHERE tenant_id = :tid ORDER BY ID DESC LIMIT 5'
    );
    $public->execute([':tid' => $tenantId]);
    $publicList = $public->fetchAll(PDO::FETCH_ASSOC);

    $fees = $dbh->prepare(
        'SELECT fi.amount, fi.due_date, fi.status, fh.name FROM fee_invoices fi
         JOIN fee_heads fh ON fh.id = fi.fee_head_id
         WHERE fi.student_id = :sid AND fi.tenant_id = :tid'
    );
    $fees->execute([':sid' => $selectedId, ':tid' => $tenantId]);
    $feeList = $fees->fetchAll(PDO::FETCH_ASSOC);

    $grades = $dbh->prepare(
        'SELECT sub.name, er.marks_obtained, er.max_marks, er.grade, et.name AS term
         FROM exam_results er
         JOIN subjects sub ON sub.id = er.subject_id
         JOIN exam_terms et ON et.id = er.exam_term_id
         WHERE er.student_id = :sid AND er.tenant_id = :tid'
    );
    $grades->execute([':sid' => $selectedId, ':tid' => $tenantId]);
    $gradeList = $grades->fetchAll(PDO::FETCH_ASSOC);

    $att = $dbh->prepare(
        'SELECT attendance_date, status FROM attendance_records
         WHERE student_id = :sid AND tenant_id = :tid ORDER BY attendance_date DESC LIMIT 14'
    );
    $att->execute([':sid' => $selectedId, ':tid' => $tenantId]);
    $attendance = $att->fetchAll(PDO::FETCH_ASSOC);
}

$studentName = $stu['StudentName'] ?? 'Student';
$studentIdLabel = $stu['StuID'] ?? '';
$greeting = (int) date('H') < 12 ? 'Good morning' : ((int) date('H') < 17 ? 'Good afternoon' : 'Good evening');
$isFamilyAccount = count($linked) > 1 || $role === Auth::ROLE_PARENT;

$noticeCount = count($noticeList) + count($publicList);
$presentCount = 0;
foreach ($attendance as $a) {
    if (strtolower((string) $a['status']) === 'present') {
        $presentCount++;
    }
}
$feesOpen = 0;
foreach ($feeList as $f) {
    if (strtolower((string) ($f['status'] ?? '')) !== 'paid') {
        $feesOpen++;
    }
}
$appName = (string) env('APP_NAME', 'AtlasEDU');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($studentName) ?> — <?= e($appName) ?></title>
  <link rel="stylesheet" href="../assets/css/bootstrap.css">
  <link rel="stylesheet" href="../assets/css/family-portal.css">
  <link rel="manifest" href="../manifest.json">
</head>
<body class="family-portal">
<header class="fp-navbar">
  <div class="container">
    <a href="dashboard.php" class="fp-brand">
      <span class="fp-brand-mark" aria-hidden="true">A</span>
      <span><?= e($appName) ?></span>
    </a>
    <div class="fp-nav-actions">
      <span class="d-none d-sm-inline text-muted small"><?= e($studentName) ?></span>
      <a href="../logout.php" class="fp-btn-logout">Sign out</a>
    </div>
  </div>
</header>

<main class="fp-main container">
<?php if (!$linked): ?>
  <div class="fp-alert-unlinked">
    <strong>No student linked</strong><br>
    This account is not connected to a student profile. Please contact your school administrator.
  </div>
<?php else: ?>

  <section class="fp-welcome">
    <h1><?= e($greeting) ?>, <?= e($studentName) ?></h1>
    <p class="fp-meta">
      <?php if ($isFamilyAccount): ?>
        Family portal<?= $studentIdLabel !== '' ? ' · ID ' . e($studentIdLabel) : '' ?>
      <?php else: ?>
        Your school dashboard<?= $studentIdLabel !== '' ? ' · Student ID ' . e($studentIdLabel) : '' ?>
      <?php endif; ?>
    </p>
    <?php if (count($linked) > 1): ?>
    <form method="get" class="fp-student-picker">
      <label for="student_id">Switch student</label>
      <select id="student_id" name="student_id" onchange="this.form.submit()">
        <?php foreach ($linked as $c): ?>
        <option value="<?= (int) $c['ID'] ?>" <?= $selectedId === (int) $c['ID'] ? 'selected' : '' ?>>
          <?= e($c['StudentName']) ?> (<?= e($c['StuID'] ?? '') ?>)
        </option>
        <?php endforeach; ?>
      </select>
    </form>
    <?php endif; ?>
  </section>

  <div class="fp-stats">
    <div class="fp-stat">
      <div class="fp-stat-icon notices" aria-hidden="true">📋</div>
      <div>
        <div class="fp-stat-value"><?= (int) $noticeCount ?></div>
        <div class="fp-stat-label">Notices</div>
      </div>
    </div>
    <div class="fp-stat">
      <div class="fp-stat-icon attendance" aria-hidden="true">✓</div>
      <div>
        <div class="fp-stat-value"><?= $attendance ? (int) $presentCount . '/' . count($attendance) : '—' ?></div>
        <div class="fp-stat-label">Present (14d)</div>
      </div>
    </div>
    <div class="fp-stat">
      <div class="fp-stat-icon fees" aria-hidden="true">💳</div>
      <div>
        <div class="fp-stat-value"><?= $feeList ? (int) $feesOpen : '0' ?></div>
        <div class="fp-stat-label">Open fees</div>
      </div>
    </div>
    <div class="fp-stat">
      <div class="fp-stat-icon grades" aria-hidden="true">📊</div>
      <div>
        <div class="fp-stat-value"><?= (int) count($gradeList) ?></div>
        <div class="fp-stat-label">Grade entries</div>
      </div>
    </div>
  </div>

  <div class="fp-grid">
    <article class="fp-card">
      <header class="fp-card-header">
        <span class="fp-icon" aria-hidden="true">📌</span>
        <h2>Class notices</h2>
      </header>
      <div class="fp-card-body">
        <?php if ($noticeList): ?>
          <?php foreach ($noticeList as $n): ?>
          <div class="fp-notice">
            <div class="fp-notice-title"><?= e($n['NoticeTitle']) ?></div>
            <div class="fp-notice-body notice-body"><?= notice_message_html($n['NoticeMsg'] ?? '') ?></div>
            <time class="fp-notice-date"><?= e(date('M j, Y', strtotime($n['CreationDate']))) ?></time>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="fp-empty">
            <div class="fp-empty-icon" aria-hidden="true">📭</div>
            <p>No class notices right now.</p>
          </div>
        <?php endif; ?>
      </div>
    </article>

    <article class="fp-card">
      <header class="fp-card-header">
        <span class="fp-icon" aria-hidden="true">📢</span>
        <h2>School announcements</h2>
      </header>
      <div class="fp-card-body">
        <?php if ($publicList): ?>
          <?php foreach ($publicList as $n): ?>
          <div class="fp-notice">
            <div class="fp-notice-title"><?= e($n['NoticeTitle']) ?></div>
            <div class="fp-notice-body notice-body"><?= notice_message_html($n['NoticeMessage'] ?? '') ?></div>
            <time class="fp-notice-date"><?= e(date('M j, Y', strtotime($n['CreationDate']))) ?></time>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="fp-empty">
            <div class="fp-empty-icon" aria-hidden="true">📭</div>
            <p>No school-wide announcements.</p>
          </div>
        <?php endif; ?>
      </div>
    </article>

    <article class="fp-card">
      <header class="fp-card-header">
        <span class="fp-icon" aria-hidden="true">📅</span>
        <h2>Attendance <small class="text-muted font-weight-normal">(last 14 days)</small></h2>
      </header>
      <div class="fp-card-body">
        <?php if ($attendance): ?>
        <ul class="fp-attendance-list">
          <?php foreach ($attendance as $a): ?>
          <li>
            <span><?= e(date('D, M j', strtotime($a['attendance_date']))) ?></span>
            <?= family_portal_status_badge((string) $a['status']) ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php else: ?>
          <div class="fp-empty">
            <div class="fp-empty-icon" aria-hidden="true">📅</div>
            <p>No attendance recorded yet.</p>
          </div>
        <?php endif; ?>
      </div>
    </article>

    <article class="fp-card">
      <header class="fp-card-header">
        <span class="fp-icon" aria-hidden="true">💰</span>
        <h2>Fee balance</h2>
      </header>
      <div class="fp-card-body">
        <?php if ($feeList): ?>
        <div class="table-responsive">
          <table class="fp-table">
            <thead>
              <tr><th>Fee</th><th>Due</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php foreach ($feeList as $f): ?>
              <tr>
                <td><?= e($f['name']) ?></td>
                <td><?= e($f['due_date']) ?></td>
                <td><?= family_portal_status_badge((string) ($f['status'] ?? 'pending')) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="fp-empty">
            <div class="fp-empty-icon" aria-hidden="true">✓</div>
            <p>No fee records on file.</p>
          </div>
        <?php endif; ?>
      </div>
    </article>

    <article class="fp-card fp-span-2">
      <header class="fp-card-header">
        <span class="fp-icon" aria-hidden="true">🎓</span>
        <h2>Grades</h2>
      </header>
      <div class="fp-card-body">
        <?php if ($gradeList): ?>
        <div class="table-responsive">
          <table class="fp-table">
            <thead>
              <tr><th>Subject</th><th>Term</th><th>Marks</th><th>Grade</th></tr>
            </thead>
            <tbody>
              <?php foreach ($gradeList as $g): ?>
              <tr>
                <td><strong><?= e($g['name']) ?></strong></td>
                <td><?= e($g['term']) ?></td>
                <td><?= e($g['marks_obtained']) ?> / <?= e($g['max_marks']) ?></td>
                <td><span class="fp-badge present"><?= e($g['grade']) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php else: ?>
          <div class="fp-empty">
            <div class="fp-empty-icon" aria-hidden="true">📊</div>
            <p>No grades posted yet.</p>
          </div>
        <?php endif; ?>
      </div>
    </article>
  </div>

<?php endif; ?>
</main>
<script>if ('serviceWorker' in navigator) { navigator.serviceWorker.register('../sw.js'); }</script>
</body>
</html>
