<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

$msg = '';
if (isset($_POST['submit'])) {
    Csrf::validate();
    $uid = Auth::userId();
    $stmt = $dbh->prepare('SELECT password_hash FROM users WHERE id = :id');
    $stmt->execute([':id' => $uid]);
    $hash = $stmt->fetchColumn();
    if (!Auth::verifyPassword($_POST['currentpassword'], $hash)) {
        $msg = 'Current password is incorrect.';
    } elseif ($_POST['newpassword'] !== $_POST['confirmpassword']) {
        $msg = 'New passwords do not match.';
    } else {
        $newHash = Auth::hashPassword($_POST['newpassword']);
        $dbh->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute([':h' => $newHash, ':id' => $uid]);
        AuditLog::write($dbh, 'user.password_change', 'users', $uid);
        $msg = 'Password updated successfully.';
    }
}

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3 class="page-title">Change password</h3>
    <?php if ($msg): ?><div class="alert alert-info"><?= e($msg) ?></div><?php endif; ?>
    <form method="post" name="changepassword" onsubmit="return checkpass();" class="card p-4" style="max-width:400px">
      <?= Csrf::field() ?>
      <div class="form-group"><label>Current password</label><input type="password" name="currentpassword" class="form-control" required></div>
      <div class="form-group"><label>New password</label><input type="password" name="newpassword" class="form-control" required minlength="8"></div>
      <div class="form-group"><label>Confirm password</label><input type="password" name="confirmpassword" class="form-control" required></div>
      <button type="submit" name="submit" class="btn btn-success">Update</button>
    </form>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>
