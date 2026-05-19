<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

$step = (int) ($_GET['step'] ?? 1);

if (isset($_POST['save_branding'])) {
    Csrf::validate();
    $dbh->prepare('UPDATE tenants SET name = :n, primary_color = :c, email_from_name = :e WHERE id = :id')
        ->execute([
            ':n' => trim($_POST['school_name']),
            ':c' => trim($_POST['primary_color']),
            ':e' => trim($_POST['email_from']),
            ':id' => $tenantId,
        ]);
    redirect('onboarding.php?step=2');
}

if (isset($_POST['add_first_class'])) {
    Csrf::validate();
    $dbh->prepare('INSERT INTO tblclass (tenant_id, ClassName, Section) VALUES (:tid, :n, :s)')
        ->execute([':tid' => $tenantId, ':n' => trim($_POST['class_name']), ':s' => trim($_POST['section'])]);
    redirect('onboarding.php?step=3');
}

if (isset($_POST['invite_teacher'])) {
    Csrf::validate();
    if (PlanLimits::canAddTeacher($dbh, $tenantId)) {
        $name = trim($_POST['teacher_name'] ?? '');
        $email = trim($_POST['teacher_email'] ?? '');
        $password = $_POST['teacher_password'] ?? '';
        if ($name !== '' && $email !== '' && strlen($password) >= 8) {
            $check = $dbh->prepare('SELECT id FROM users WHERE tenant_id = :tid AND email = :e');
            $check->execute([':tid' => $tenantId, ':e' => $email]);
            if (!$check->fetch()) {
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
                flash('success', 'Teacher invited successfully.');
            }
        }
    }
    redirect('onboarding.php?step=3');
}

if (isset($_POST['finish'])) {
    Csrf::validate();
    redirect('dashboard.php');
}

$tenant = TenantContext::get();

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3>Setup wizard — Step <?= $step ?> of 3</h3>
    <?php if ($step === 1): ?>
    <form method="post" class="card p-4" style="max-width:480px">
      <?= Csrf::field() ?>
      <h5>School branding</h5>
      <div class="form-group"><label>School name</label><input name="school_name" class="form-control" value="<?= e($tenant['name'] ?? '') ?>" required></div>
      <div class="form-group"><label>Brand color</label><input name="primary_color" type="color" class="form-control" value="<?= e($tenant['primary_color'] ?? '#28a745') ?>"></div>
      <div class="form-group"><label>Email from name</label><input name="email_from" class="form-control" value="<?= e($tenant['email_from_name'] ?? $tenant['name'] ?? '') ?>"></div>
      <button name="save_branding" class="btn btn-success">Continue</button>
    </form>
    <?php elseif ($step === 2): ?>
    <form method="post" class="card p-4" style="max-width:480px">
      <?= Csrf::field() ?>
      <h5>First class</h5>
      <input name="class_name" class="form-control mb-2" placeholder="Grade 10" required>
      <input name="section" class="form-control mb-2" placeholder="A" required>
      <button name="add_first_class" class="btn btn-success">Continue</button>
    </form>
    <?php else: ?>
    <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <div class="card p-4 mb-4" style="max-width:520px">
      <h5>Invite a teacher (optional)</h5>
      <p class="text-muted small">Starter includes up to <?= (int) PlanLimits::getLimit($dbh, $tenantId, 'teachers') ?> teacher seats.</p>
      <form method="post">
        <?= Csrf::field() ?>
        <input name="teacher_name" class="form-control mb-2" placeholder="Teacher name">
        <input name="teacher_email" type="email" class="form-control mb-2" placeholder="Email">
        <input name="teacher_password" type="password" class="form-control mb-2" placeholder="Password (8+ chars)" minlength="8">
        <button name="invite_teacher" class="btn btn-outline-primary">Invite teacher</button>
      </form>
    </div>
    <div class="card p-4">
      <p>You're ready to go. Add students, mark attendance, and manage fees &amp; grades.</p>
      <a href="add-students.php" class="btn btn-outline-primary">Add students</a>
      <a href="invite-teachers.php" class="btn btn-outline-secondary">Manage teachers</a>
      <form method="post" class="d-inline"><?= Csrf::field() ?><button name="finish" class="btn btn-success">Go to dashboard</button></form>
    </div>
    <?php endif; ?>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>
