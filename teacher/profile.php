<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

$teacherPageTitle = 'Profile';
$msg = '';

if (isset($_POST['submit'])) {
    Csrf::validate();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    if ($name === '' || $email === '') {
        $msg = 'Name and email are required.';
    } else {
        $check = $dbh->prepare('SELECT id FROM users WHERE tenant_id = :tid AND email = :e AND id != :id');
        $check->execute([':tid' => $tenantId, ':e' => $email, ':id' => $teacherUserId]);
        if ($check->fetch()) {
            $msg = 'Email is already in use.';
        } else {
            $dbh->prepare('UPDATE users SET name = :n, email = :e WHERE id = :id AND tenant_id = :tid')
                ->execute([':n' => $name, ':e' => $email, ':id' => $teacherUserId, ':tid' => $tenantId]);
            $_SESSION['user_name'] = $name;
            flash('success', 'Profile updated.');
            redirect('profile.php');
        }
    }
}

$stmt = $dbh->prepare('SELECT name, email, created_at FROM users WHERE id = :id');
$stmt->execute([':id' => $teacherUserId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <h3 class="page-title">My profile</h3>
      <?php if ($msg): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
      <form method="post" class="card p-4" style="max-width:480px">
        <?= Csrf::field() ?>
        <div class="form-group"><label>Name</label><input name="name" class="form-control" value="<?= e($user['name'] ?? '') ?>" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?= e($user['email'] ?? '') ?>" required></div>
        <p class="text-muted small">Member since <?= e(date('M j, Y', strtotime($user['created_at'] ?? 'now'))) ?></p>
        <button name="submit" class="btn btn-success">Save changes</button>
      </form>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>
