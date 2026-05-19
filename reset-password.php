<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$error = '';
$success = '';

if (isset($_POST['reset'])) {
    Csrf::validate();
    global $dbh;
    $stmt = $dbh->prepare(
        'SELECT prt.user_id FROM password_reset_tokens prt
         WHERE prt.token = :t AND prt.expires_at > NOW() AND prt.used_at IS NULL'
    );
    $stmt->execute([':t' => $_POST['token']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && $_POST['password'] === $_POST['confirm']) {
        $hash = Auth::hashPassword($_POST['password']);
        $dbh->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute([':h' => $hash, ':id' => $row['user_id']]);
        $dbh->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE token = :t')->execute([':t' => $_POST['token']]);
        $success = 'Password updated. You can sign in now.';
    } else {
        $error = 'Invalid or expired token.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Set new password</title><link rel="stylesheet" href="assets/css/bootstrap.css"><style>.auth-page-footer{margin-top:2rem}</style></head>
<body class="p-5">
<div class="container" style="max-width:420px">
  <h3>Set new password</h3>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?> <a href="login.php">Sign in</a></div><?php else: ?>
  <form method="post">
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <input type="password" name="password" class="form-control mb-2" placeholder="New password" minlength="8" required>
    <input type="password" name="confirm" class="form-control mb-2" placeholder="Confirm" required>
    <button name="reset" class="btn btn-success btn-block">Update password</button>
  </form>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/auth_footer.php'; ?>
</body>
</html>
