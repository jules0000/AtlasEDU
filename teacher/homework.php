<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

PlanLimits::requireFeature($dbh, $tenantId, 'homework');

$assigned = TeacherContext::assignedClasses($dbh, $tenantId, $teacherUserId);

if (isset($_POST['add_homework'])) {
    Csrf::validate();
    $classId = post_int('class_id');
    TeacherContext::assertClassAccess($dbh, $tenantId, $teacherUserId, $classId);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $dueDate = $_POST['due_date'] ?? null;
    if ($title !== '') {
        $dbh->prepare(
            'INSERT INTO homework_assignments (tenant_id, class_id, teacher_user_id, title, description, due_date)
             VALUES (:tid, :cid, :uid, :t, :d, :due)'
        )->execute([
            ':tid' => $tenantId,
            ':cid' => $classId,
            ':uid' => $teacherUserId,
            ':t' => $title,
            ':d' => $description,
            ':due' => $dueDate !== '' ? $dueDate : null,
        ]);
        flash('success', 'Homework assignment created.');
    }
    redirect('homework.php');
}

if (isset($_POST['delete_homework'])) {
    Csrf::validate();
    $hwId = post_int('homework_id');
    $check = $dbh->prepare(
        'SELECT id FROM homework_assignments WHERE id = :id AND tenant_id = :tid AND teacher_user_id = :uid'
    );
    $check->execute([':id' => $hwId, ':tid' => $tenantId, ':uid' => $teacherUserId]);
    if ($check->fetch()) {
        $dbh->prepare('DELETE FROM homework_assignments WHERE id = :id')->execute([':id' => $hwId]);
        flash('success', 'Assignment removed.');
    }
    redirect('homework.php');
}

$classIds = TeacherContext::assignedClassIds($dbh, $tenantId, $teacherUserId);
$homeworkList = [];
if ($classIds !== []) {
    $placeholders = implode(',', array_fill(0, count($classIds), '?'));
    $hw = $dbh->prepare(
        "SELECT h.*, c.ClassName, c.Section FROM homework_assignments h
         JOIN tblclass c ON c.ID = h.class_id AND c.tenant_id = h.tenant_id
         WHERE h.tenant_id = ? AND h.teacher_user_id = ? AND h.class_id IN ($placeholders)
         ORDER BY h.due_date IS NULL, h.due_date ASC, h.id DESC"
    );
    $hw->execute(array_merge([$tenantId, $teacherUserId], $classIds));
    $homeworkList = $hw->fetchAll(PDO::FETCH_ASSOC);
}

$teacherPageTitle = 'Homework';
include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <h3 class="page-title">Homework</h3>
      <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
      <?php if (!$assigned): ?>
      <p class="alert alert-warning">No classes assigned.</p>
      <?php else: ?>
      <form method="post" class="card p-4 mb-4">
        <?= Csrf::field() ?>
        <h5>New assignment</h5>
        <div class="form-group">
          <label>Class</label>
          <select name="class_id" class="form-control" required>
            <?php foreach ($assigned as $c): ?>
            <option value="<?= (int) $c['ID'] ?>"><?= e($c['ClassName'] . ' — ' . $c['Section']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Title</label><input name="title" class="form-control" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
        <div class="form-group"><label>Due date</label><input type="date" name="due_date" class="form-control"></div>
        <button name="add_homework" class="btn btn-success">Create assignment</button>
      </form>
      <h5>Your assignments</h5>
      <table class="table table-bordered">
        <thead><tr><th>Class</th><th>Title</th><th>Due</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($homeworkList as $h): ?>
        <tr>
          <td><?= e($h['ClassName'] . ' — ' . $h['Section']) ?></td>
          <td><strong><?= e($h['title']) ?></strong><br><small><?= nl2br(e($h['description'] ?? '')) ?></small></td>
          <td><?= $h['due_date'] ? e($h['due_date']) : '—' ?></td>
          <td>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete this assignment?');">
              <?= Csrf::field() ?>
              <input type="hidden" name="homework_id" value="<?= (int) $h['id'] ?>">
              <button name="delete_homework" class="btn btn-sm btn-outline-danger">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$homeworkList): ?><tr><td colspan="4" class="text-muted">No homework yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>
