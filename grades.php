<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

PlanLimits::requireFeature($dbh, $tenantId, 'grades');

if (isset($_POST['add_term'])) {
    Csrf::validate();
    $dbh->prepare('INSERT INTO exam_terms (tenant_id, name, start_date, end_date) VALUES (:tid, :n, :s, :e)')
        ->execute([
            ':tid' => $tenantId,
            ':n' => trim($_POST['term_name']),
            ':s' => $_POST['start_date'] ?: null,
            ':e' => $_POST['end_date'] ?: null,
        ]);
    redirect('grades.php');
}

if (isset($_POST['add_subject'])) {
    Csrf::validate();
    $dbh->prepare('INSERT INTO subjects (tenant_id, name, code) VALUES (:tid, :n, :c)')
        ->execute([':tid' => $tenantId, ':n' => trim($_POST['subject_name']), ':c' => trim($_POST['code'])]);
    redirect('grades.php?tab=subjects');
}

if (isset($_POST['save_grade'])) {
    Csrf::validate();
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
        ':sid' => post_int('student_id'),
        ':sub' => post_int('subject_id'),
        ':term' => post_int('exam_term_id'),
        ':m' => $marks,
        ':max' => $max,
        ':g' => $grade,
    ]);
    redirect('grades.php?tab=entry');
}

$tab = $_GET['tab'] ?? 'entry';
$terms = $dbh->prepare('SELECT * FROM exam_terms WHERE tenant_id = :tid');
$terms->execute([':tid' => $tenantId]);
$termList = $terms->fetchAll(PDO::FETCH_ASSOC);
$subjects = $dbh->prepare('SELECT * FROM subjects WHERE tenant_id = :tid');
$subjects->execute([':tid' => $tenantId]);
$subjectList = $subjects->fetchAll(PDO::FETCH_ASSOC);
$students = $dbh->prepare('SELECT ID, StudentName FROM tblstudent WHERE tenant_id = :tid ORDER BY StudentName');
$students->execute([':tid' => $tenantId]);
$studentList = $students->fetchAll(PDO::FETCH_ASSOC);

$results = $dbh->prepare(
    'SELECT er.*, s.StudentName, sub.name AS subject_name, et.name AS term_name
     FROM exam_results er
     JOIN tblstudent s ON s.ID = er.student_id
     JOIN subjects sub ON sub.id = er.subject_id
     JOIN exam_terms et ON et.id = er.exam_term_id
     WHERE er.tenant_id = :tid ORDER BY er.id DESC LIMIT 100'
);
$results->execute([':tid' => $tenantId]);
$resultList = $results->fetchAll(PDO::FETCH_ASSOC);

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3 class="page-title">Exams &amp; grades</h3>
    <ul class="nav nav-tabs mb-3">
      <li class="nav-item"><a class="nav-link <?= $tab === 'entry' ? 'active' : '' ?>" href="?tab=entry">Enter marks</a></li>
      <li class="nav-item"><a class="nav-link <?= $tab === 'subjects' ? 'active' : '' ?>" href="?tab=subjects">Subjects</a></li>
      <li class="nav-item"><a class="nav-link <?= $tab === 'terms' ? 'active' : '' ?>" href="?tab=terms">Terms</a></li>
      <li class="nav-item"><a class="nav-link <?= $tab === 'report' ? 'active' : '' ?>" href="?tab=report">Report</a></li>
    </ul>
    <?php if ($tab === 'entry'): ?>
    <form method="post" class="card p-3">
      <?= Csrf::field() ?>
      <div class="form-row">
        <select name="student_id" class="form-control col-md-3" required><?php foreach ($studentList as $s): ?><option value="<?= (int)$s['ID'] ?>"><?= e($s['StudentName']) ?></option><?php endforeach; ?></select>
        <select name="subject_id" class="form-control col-md-2" required><?php foreach ($subjectList as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select>
        <select name="exam_term_id" class="form-control col-md-2" required><?php foreach ($termList as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select>
        <input name="marks" type="number" step="0.01" class="form-control col-md-2" placeholder="Marks" required>
        <input name="max_marks" type="number" step="0.01" class="form-control col-md-1" value="100">
        <button name="save_grade" class="btn btn-primary col-md-2">Save</button>
      </div>
    </form>
    <?php elseif ($tab === 'subjects'): ?>
    <form method="post" class="form-inline mb-3"><?= Csrf::field() ?><input name="subject_name" class="form-control mr-2" placeholder="Subject" required><input name="code" class="form-control mr-2" placeholder="Code"><button name="add_subject" class="btn btn-success">Add subject</button></form>
    <ul><?php foreach ($subjectList as $s): ?><li><?= e($s['name']) ?> (<?= e($s['code']) ?>)</li><?php endforeach; ?></ul>
    <?php elseif ($tab === 'terms'): ?>
    <form method="post" class="form-inline mb-3"><?= Csrf::field() ?><input name="term_name" class="form-control mr-2" required><input name="start_date" type="date" class="form-control mr-2"><input name="end_date" type="date" class="form-control mr-2"><button name="add_term" class="btn btn-success">Add term</button></form>
    <ul><?php foreach ($termList as $t): ?><li><?= e($t['name']) ?></li><?php endforeach; ?></ul>
    <?php else: ?>
    <table class="table"><thead><tr><th>Student</th><th>Subject</th><th>Term</th><th>Marks</th><th>Grade</th></tr></thead>
    <tbody><?php foreach ($resultList as $r): ?><tr><td><?= e($r['StudentName']) ?></td><td><?= e($r['subject_name']) ?></td><td><?= e($r['term_name']) ?></td><td><?= e($r['marks_obtained']) ?>/<?= e($r['max_marks']) ?></td><td><?= e($r['grade']) ?></td></tr><?php endforeach; ?></tbody></table>
    <?php endif; ?>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>
