<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

$teacherPageTitle = 'Attendance';
$date = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
$classId = get_int('class_id');
$assigned = TeacherContext::assignedClasses($dbh, $tenantId, $teacherUserId);
$classIds = array_map(static fn (array $c): int => (int) $c['ID'], $assigned);

if (isset($_POST['save_attendance'])) {
    Csrf::validate();
    $classId = post_int('class_id');
    TeacherContext::assertClassAccess($dbh, $tenantId, $teacherUserId, $classId);
    $date = $_POST['date'] ?? date('Y-m-d');
    $statuses = $_POST['status'] ?? [];
    $emailAlerts = PlanLimits::hasFeature($dbh, $tenantId, 'email_notifications');
    $tenantRow = TenantContext::get();
    $schoolName = $tenantRow['name'] ?? (string) env('APP_NAME', 'AtlasEDU');

    foreach ($statuses as $studentId => $status) {
        $sid = (int) $studentId;
        $st = in_array($status, ['present', 'absent', 'late', 'excused'], true) ? $status : 'present';
        $dbh->prepare(
            'INSERT INTO attendance_records (tenant_id, student_id, class_id, attendance_date, status, marked_by)
             VALUES (:tid, :sid, :cid, :dt, :st, :uid)
             ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by)'
        )->execute([
            ':tid' => $tenantId,
            ':sid' => $sid,
            ':cid' => $classId,
            ':dt' => $date,
            ':st' => $st,
            ':uid' => $teacherUserId,
        ]);
        if ($emailAlerts && $st === 'absent') {
            $stu = $dbh->prepare('SELECT StudentName, StudentEmail, StuID FROM tblstudent WHERE ID = :id AND tenant_id = :tid');
            $stu->execute([':id' => $sid, ':tid' => $tenantId]);
            $row = $stu->fetch(PDO::FETCH_ASSOC);
            if ($row && !empty($row['StudentEmail']) && filter_var($row['StudentEmail'], FILTER_VALIDATE_EMAIL)) {
                $body = sprintf(
                    "Hello,\n\n%s was marked absent on %s at %s.\n\nStudent ID: %s\n\n— %s",
                    $row['StudentName'],
                    $date,
                    $schoolName,
                    $row['StuID'] ?? '',
                    $schoolName
                );
                NotificationService::queue(
                    $dbh,
                    $tenantId,
                    'email',
                    $row['StudentEmail'],
                    'Absence notice — ' . $row['StudentName'],
                    $body
                );
            }
        }
    }
    AuditLog::write($dbh, 'attendance.save', 'attendance', null, ['date' => $date, 'class_id' => $classId, 'role' => 'teacher']);
    flash('success', 'Attendance saved.');
    redirect('attendance.php?class_id=' . $classId . '&date=' . urlencode($date));
}

if ($classId && !TeacherContext::canAccessClass($dbh, $tenantId, $teacherUserId, $classId)) {
    $classId = 0;
}

$students = [];
if ($classId) {
    $stmt = $dbh->prepare(
        'SELECT s.ID, s.StudentName, s.StuID, ar.status AS att_status
         FROM tblstudent s
         LEFT JOIN attendance_records ar ON ar.student_id = s.ID AND ar.attendance_date = :dt AND ar.tenant_id = :tid
         WHERE s.tenant_id = :tid AND s.StudentClass = :cid
         ORDER BY s.StudentName'
    );
    $stmt->execute([':tid' => $tenantId, ':cid' => $classId, ':dt' => $date]);
    $students = $stmt->fetchAll(PDO::FETCH_OBJ);
}

include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <h3 class="page-title">Take attendance</h3>
      <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($err = flash('error')): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
      <?php if (!$assigned): ?>
      <div class="alert alert-warning">No classes assigned yet. Ask your school admin to assign you to classes.</div>
      <?php else: ?>
      <form method="get" class="form-inline mb-3">
        <select name="class_id" class="form-control mr-2" required onchange="this.form.submit()">
          <option value="">Select class</option>
          <?php foreach ($assigned as $c): ?>
            <option value="<?= (int) $c['ID'] ?>" <?= $classId === (int) $c['ID'] ? 'selected' : '' ?>>
              <?= e($c['ClassName'] . ' — ' . $c['Section']) ?>
              <?php if (!empty($c['subject_name'])): ?> (<?= e($c['subject_name']) ?>)<?php endif; ?>
            </option>
          <?php endforeach; ?>
        </select>
        <input type="date" name="date" class="form-control mr-2" value="<?= e($date) ?>">
        <button class="btn btn-primary">Load</button>
      </form>
      <?php if ($classId && $students): ?>
      <form method="post">
        <?= Csrf::field() ?>
        <input type="hidden" name="class_id" value="<?= $classId ?>">
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <table class="table table-bordered">
          <thead><tr><th>Student</th><th>ID</th><th>Status</th></tr></thead>
          <tbody>
          <?php foreach ($students as $s): ?>
            <tr>
              <td><?= e($s->StudentName) ?></td>
              <td><?= e($s->StuID) ?></td>
              <td>
                <select name="status[<?= (int) $s->ID ?>]" class="form-control">
                  <?php foreach (['present', 'absent', 'late', 'excused'] as $opt): ?>
                    <option value="<?= $opt ?>" <?= ($s->att_status ?? 'present') === $opt ? 'selected' : '' ?>><?= ucfirst($opt) ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <button type="submit" name="save_attendance" class="btn btn-success">Save attendance</button>
      </form>
      <?php elseif ($classId): ?>
      <p class="text-muted">No students in this class.</p>
      <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>


