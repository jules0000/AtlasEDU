<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

PlanLimits::requireFeature($dbh, $tenantId, 'teachers');

$error = '';
$success = '';

if (isset($_POST['invite_teacher'])) {
    Csrf::validate();
    if (!PlanLimits::canAddTeacher($dbh, $tenantId)) {
        $error = 'Teacher seat limit reached. Upgrade your plan on Billing.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($name === '' || $email === '' || strlen($password) < 8) {
            $error = 'Name, email, and password (8+ chars) are required.';
        } else {
            $check = $dbh->prepare('SELECT id FROM users WHERE tenant_id = :tid AND email = :e');
            $check->execute([':tid' => $tenantId, ':e' => $email]);
            if ($check->fetch()) {
                $error = 'A user with this email already exists.';
            } else {
                $dbh->prepare(
                    'INSERT INTO users (tenant_id, name, email, password_hash, role, is_active, email_verified_at)
                     VALUES (:tid, :n, :e, :p, :r, 1, NOW())'
                )->execute([
                    ':tid' => $tenantId,
                    ':n' => $name,
                    ':e' => $email,
                    ':p' => Auth::hashPassword($password),
                    ':r' => Auth::ROLE_TEACHER,
                ]);
                AuditLog::write($dbh, 'teacher.invite', 'user', (int) $dbh->lastInsertId(), ['email' => $email]);
                $success = 'Teacher account created. They can log in at ' . app_url('login.php');
            }
        }
    }
}

if (isset($_POST['assign_class'])) {
    Csrf::validate();
    $teacherId = post_int('teacher_user_id');
    $classId = post_int('class_id');
    $subjectId = post_int('subject_id') ?: null;
    $validTeacher = $dbh->prepare('SELECT id FROM users WHERE id = :id AND tenant_id = :tid AND role = :r');
    $validTeacher->execute([':id' => $teacherId, ':tid' => $tenantId, ':r' => Auth::ROLE_TEACHER]);
    if ($validTeacher->fetch() && $classId > 0) {
        $exists = $dbh->prepare(
            'SELECT id FROM teacher_classes WHERE tenant_id = :tid AND user_id = :uid AND class_id = :cid'
        );
        $exists->execute([':tid' => $tenantId, ':uid' => $teacherId, ':cid' => $classId]);
        if (!$exists->fetch()) {
            $dbh->prepare(
                'INSERT INTO teacher_classes (tenant_id, user_id, class_id, subject_id) VALUES (:tid, :uid, :cid, :sub)'
            )->execute([':tid' => $tenantId, ':uid' => $teacherId, ':cid' => $classId, ':sub' => $subjectId]);
            $success = 'Class assigned to teacher.';
        } else {
            $error = 'Teacher is already assigned to this class.';
        }
    }
}

if (isset($_POST['remove_assignment'])) {
    Csrf::validate();
    $assignmentId = post_int('assignment_id');
    $dbh->prepare('DELETE FROM teacher_classes WHERE id = :id AND tenant_id = :tid')
        ->execute([':id' => $assignmentId, ':tid' => $tenantId]);
    $success = 'Assignment removed.';
}

$usage = PlanLimits::usageSummary($dbh, $tenantId);
$teachers = $dbh->prepare('SELECT id, name, email FROM users WHERE tenant_id = :tid AND role = :r ORDER BY name');
$teachers->execute([':tid' => $tenantId, ':r' => Auth::ROLE_TEACHER]);
$teacherList = $teachers->fetchAll(PDO::FETCH_ASSOC);

$classList = $dbh->prepare('SELECT ID, ClassName, Section FROM tblclass WHERE tenant_id = :tid ORDER BY ClassName');
$classList->execute([':tid' => $tenantId]);
$classes = $classList->fetchAll(PDO::FETCH_ASSOC);

$subjectList = $dbh->prepare('SELECT id, name FROM subjects WHERE tenant_id = :tid ORDER BY name');
$subjectList->execute([':tid' => $tenantId]);
$subjects = $subjectList->fetchAll(PDO::FETCH_ASSOC);

$assignments = $dbh->prepare(
    'SELECT tc.id, tc.user_id, tc.class_id, tc.subject_id, u.name AS teacher_name, c.ClassName, c.Section, sub.name AS subject_name
     FROM teacher_classes tc
     JOIN users u ON u.id = tc.user_id
     JOIN tblclass c ON c.ID = tc.class_id AND c.tenant_id = tc.tenant_id
     LEFT JOIN subjects sub ON sub.id = tc.subject_id
     WHERE tc.tenant_id = :tid
     ORDER BY u.name, c.ClassName'
);
$assignments->execute([':tid' => $tenantId]);
$assignmentList = $assignments->fetchAll(PDO::FETCH_ASSOC);

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3 class="page-title">Teachers</h3>
    <p class="text-muted">Seats used: <?= (int) $usage['teachers']['used'] ?> / <?= (int) $usage['teachers']['max'] ?></p>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
    <div class="row">
      <div class="col-md-5">
        <form method="post" class="card p-4 mb-4">
          <?= Csrf::field() ?>
          <h5>Invite teacher</h5>
          <div class="form-group"><label>Name</label><input name="name" class="form-control" required></div>
          <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" required></div>
          <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" minlength="8" required></div>
          <button name="invite_teacher" class="btn btn-success" <?= PlanLimits::canAddTeacher($dbh, $tenantId) ? '' : 'disabled' ?>>Create account</button>
        </form>
        <form method="post" class="card p-4">
          <?= Csrf::field() ?>
          <h5>Assign class</h5>
          <div class="form-group">
            <label>Teacher</label>
            <select name="teacher_user_id" class="form-control" required>
              <option value="">Select teacher</option>
              <?php foreach ($teacherList as $t): ?>
              <option value="<?= (int) $t['id'] ?>"><?= e($t['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Class</label>
            <select name="class_id" class="form-control" required>
              <option value="">Select class</option>
              <?php foreach ($classes as $c): ?>
              <option value="<?= (int) $c['ID'] ?>"><?= e($c['ClassName'] . ' — ' . $c['Section']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Subject (optional)</label>
            <select name="subject_id" class="form-control">
              <option value="">— Any / homeroom —</option>
              <?php foreach ($subjects as $s): ?>
              <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <button name="assign_class" class="btn btn-primary" <?= $teacherList && $classes ? '' : 'disabled' ?>>Assign</button>
        </form>
      </div>
      <div class="col-md-7">
        <div class="card p-4 mb-4">
          <h5>Current teachers</h5>
          <table class="table table-sm">
            <thead><tr><th>Name</th><th>Email</th></tr></thead>
            <tbody>
              <?php foreach ($teacherList as $t): ?>
              <tr><td><?= e($t['name']) ?></td><td><?= e($t['email']) ?></td></tr>
              <?php endforeach; ?>
              <?php if (!$teacherList): ?><tr><td colspan="2" class="text-muted">No teachers yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="card p-4">
          <h5>Class assignments</h5>
          <table class="table table-sm">
            <thead><tr><th>Teacher</th><th>Class</th><th>Subject</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($assignmentList as $a): ?>
              <tr>
                <td><?= e($a['teacher_name']) ?></td>
                <td><?= e($a['ClassName'] . ' — ' . $a['Section']) ?></td>
                <td><?= e($a['subject_name'] ?? '—') ?></td>
                <td>
                  <form method="post" class="d-inline">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="assignment_id" value="<?= (int) $a['id'] ?>">
                    <button name="remove_assignment" class="btn btn-sm btn-outline-danger">Remove</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (!$assignmentList): ?><tr><td colspan="4" class="text-muted">No assignments yet.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>
