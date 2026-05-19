<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$message = '';
if (isset($_POST['submit'])) {
    Csrf::validate();
    global $dbh;
    $email = trim($_POST['email'] ?? '');
    $stmt = $dbh->prepare('SELECT id FROM users WHERE email = :e AND is_active = 1 LIMIT 1');
    $stmt->execute([':e' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $dbh->prepare('INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (:uid, :t, :e)')
            ->execute([':uid' => $user['id'], ':t' => $token, ':e' => $expires]);
        $resetUrl = app_url('reset-password.php?token=' . urlencode($token));
        $message = 'If an account exists, a reset link was generated. ' .
            (env('APP_DEBUG') === 'true' ? 'Link: ' . $resetUrl : 'Check your email.');
    } else {
        $message = 'If an account exists, you will receive reset instructions.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Reset password — AtlasEDU</title>
  <link rel="stylesheet" href="assets/css/bootstrap.css">
  <style>.auth-page-footer{margin-top:2rem}</style>
</head>
<body class="p-5">
<div class="container" style="max-width:420px">
  <h3>Reset password</h3>
  <?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?>
  <form method="post">
    <?= Csrf::field() ?>
    <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" required></div>
    <button type="submit" name="submit" class="btn btn-success btn-block">Send reset link</button>
  </form>
  <p class="mt-3"><a href="login.php">Back to sign in</a></p>
</div>
<?php include __DIR__ . '/includes/auth_footer.php'; ?>
</body>
</html>
