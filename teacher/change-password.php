<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init_teacher.php';

$teacherPageTitle = 'Change password';
$msg = '';

if (isset($_POST['submit'])) {
    Csrf::validate();
    $stmt = $dbh->prepare('SELECT password_hash FROM users WHERE id = :id');
    $stmt->execute([':id' => $teacherUserId]);
    $hash = $stmt->fetchColumn();
    if (!Auth::verifyPassword($_POST['currentpassword'] ?? '', $hash)) {
        $msg = 'Current password is incorrect.';
    } elseif (($_POST['newpassword'] ?? '') !== ($_POST['confirmpassword'] ?? '')) {
        $msg = 'New passwords do not match.';
    } elseif (strlen($_POST['newpassword'] ?? '') < 8) {
        $msg = 'Password must be at least 8 characters.';
    } else {
        $newHash = Auth::hashPassword($_POST['newpassword']);
        $dbh->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute([':h' => $newHash, ':id' => $teacherUserId]);
        AuditLog::write($dbh, 'user.password_change', 'users', $teacherUserId);
        flash('success', 'Password updated successfully.');
        redirect('change-password.php');
    }
}

include dirname(__DIR__) . '/includes/teacher_header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include dirname(__DIR__) . '/includes/teacher_sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <h3 class="page-title">Change password</h3>
      <?php if ($msg): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
      <?php if ($ok = flash('success')): ?><div class="alert alert-success"><?= e($ok) ?></div><?php endif; ?>
      <form method="post" class="card p-4" style="max-width:400px">
        <?= Csrf::field() ?>
        <div class="form-group"><label>Current password</label><input type="password" name="currentpassword" class="form-control" required></div>
        <div class="form-group"><label>New password</label><input type="password" name="newpassword" class="form-control" required minlength="8"></div>
        <div class="form-group"><label>Confirm password</label><input type="password" name="confirmpassword" class="form-control" required></div>
        <button type="submit" name="submit" class="btn btn-success">Update password</button>
      </form>
    </div>
    <?php include dirname(__DIR__) . '/includes/teacher_footer.php'; ?>
  </div>
</div>
