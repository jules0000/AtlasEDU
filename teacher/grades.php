<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

PlanLimits::requireFeature($dbh, $tenantId, 'grades');

$assigned = TeacherContext::assignedClasses($dbh, $tenantId, $teacherUserId);
$classIds = TeacherContext::assignedClassIds($dbh, $tenantId, $teacherUserId);

if (isset($_POST['save_grade'])) {
    Csrf::validate();
    $studentId = post_int('student_id');
    $subjectId = post_int('subject_id');
    $classId = post_int('class_id');

    TeacherContext::assertClassAccess($dbh, $tenantId, $teacherUserId, $classId);

    $stuCheck = $dbh->prepare('SELECT ID FROM tblstudent WHERE ID = :sid AND tenant_id = :tid AND StudentClass = :cid');
    $stuCheck->execute([':sid' => $studentId, ':tid' => $tenantId, ':cid' => $classId]);
    if (!$stuCheck->fetch()) {
        flash('error', 'Invalid student for this class.');
        redirect('grades.php');
    }

    $marks = (float) $_POST['marks'];
    $max = (float) ($_POST['max_marks'] ?: 100);
    $pct = $max > 0 ? ($marks / $max) * 100 : 0;
    $grade = $pct >= 90 ? 'A' : ($pct >= 80 ? 'B' : ($pct >= 70 ? 'C' : ($pct >= 60 ? 'D' : 'F')));

    $dbh->prepare(
        'INSERT INTO exam_results (tenant_id, student_id, subject_id, exam_term_id, marks_obtained, max_marks, grade)
         VALUES (:tid, :sid, :sub, :term, :m, :max, :g)
         ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), max_marks = VALUES(max_marks), grade = VALUES(grade)'
    )->execute([
        ':tid' => $tenantId,
        ':sid' => $studentId,
        ':sub' => $subjectId,
        ':term' => post_int('exam_term_id'),
        ':m' => $marks,
        ':max' => $max,
        ':g' => $grade,
    ]);
    AuditLog::write($dbh, 'grades.save', 'exam_results', $studentId, ['role' => 'teacher']);
    flash('success', 'Marks saved.');
    redirect('grades.php?class_id=' . $classId);
}

$filterClassId = get_int('class_id');
if ($filterClassId && !TeacherContext::canAccessClass($dbh, $tenantId, $teacherUserId, $filterClassId)) {
    $filterClassId = 0;
}

$terms = $dbh->prepare('SELECT * FROM exam_terms WHERE tenant_id = :tid ORDER BY name');
$terms->execute([':tid' => $tenantId]);
$termList = $terms->fetchAll(PDO::FETCH_ASSOC);

$subjects = $dbh->prepare('SELECT * FROM subjects WHERE tenant_id = :tid ORDER BY name');
$subjects->execute([':tid' => $tenantId]);
$subjectList = $subjects->fetchAll(PDO::FETCH_ASSOC);

$studentList = [];
if ($filterClassId) {
    $stu = $dbh->prepare('SELECT ID, StudentName FROM tblstudent WHERE tenant_id = :tid AND StudentClass = :cid ORDER BY StudentName');
    $stu->execute([':tid' => $tenantId, ':cid' => $filterClassId]);
    $studentList = $stu->fetchAll(PDO::FETCH_ASSOC);
}

$teacherPageTitle = 'Grades';
include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <h3 class="page-title">Enter marks</h3>
      <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
      <?php if (!$classIds): ?>
      <p class="alert alert-warning">No classes assigned. Contact your school admin.</p>
      <?php else: ?>
      <form method="get" class="mb-3">
        <select name="class_id" class="form-control d-inline-block w-auto" onchange="this.form.submit()">
          <option value="">Select class</option>
          <?php foreach ($assigned as $c): ?>
          <option value="<?= (int) $c['ID'] ?>" <?= $filterClassId === (int) $c['ID'] ? 'selected' : '' ?>>
            <?= e($c['ClassName'] . ' — ' . $c['Section']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </form>
      <?php if ($filterClassId && $studentList): ?>
      <form method="post" class="card p-3">
        <?= Csrf::field() ?>
        <input type="hidden" name="class_id" value="<?= $filterClassId ?>">
        <div class="form-row">
          <select name="student_id" class="form-control col-md-3 mb-2" required>
            <?php foreach ($studentList as $s): ?>
            <option value="<?= (int) $s['ID'] ?>"><?= e($s['StudentName']) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="subject_id" class="form-control col-md-2 mb-2" required>
            <?php foreach ($subjectList as $s): ?>
            <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <select name="exam_term_id" class="form-control col-md-2 mb-2" required>
            <?php foreach ($termList as $t): ?>
            <option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <input name="marks" type="number" step="0.01" class="form-control col-md-2 mb-2" placeholder="Marks" required>
          <input name="max_marks" type="number" step="0.01" class="form-control col-md-1 mb-2" value="100">
          <button name="save_grade" class="btn btn-success col-md-2 mb-2">Save</button>
        </div>
      </form>
      <?php elseif ($filterClassId): ?>
      <p class="text-muted">No students in this class.</p>
      <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>
