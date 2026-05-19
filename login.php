<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (Auth::check()) {
    redirect(Auth::portalHome());
}

$error = '';
$tenantSlug = $_GET['tenant'] ?? $_POST['tenant'] ?? TenantContext::slugFromHost() ?? '';

if (isset($_POST['login'])) {
    Csrf::validate();
    global $dbh;
    $email = trim($_POST['email'] ?? $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $tenantSlugInput = trim($_POST['tenant'] ?? '');
    $tenantId = null;
    if ($tenantSlugInput !== '') {
        $stmt = $dbh->prepare('SELECT id FROM tenants WHERE slug = :slug AND status IN ("active","pending")');
        $stmt->execute([':slug' => $tenantSlugInput]);
        $t = $stmt->fetch(PDO::FETCH_ASSOC);
        $tenantId = $t ? (int) $t['id'] : null;
        if ($tenantId === null) {
            $error = 'School not found. Check the school slug or leave blank for platform admin.';
        }
    }
    if ($error === '') {
        $user = Auth::attempt($dbh, $email, $password, $tenantSlugInput === '' ? null : $tenantId);
        if ($user) {
            Auth::loginUser($user, $user['tenant_id'] ? (int) $user['tenant_id'] : null);
            if (!empty($_POST['remember'])) {
                setcookie('user_login', $email, time() + 86400 * 30, '/', '', false, true);
            }
            redirect(Auth::portalHome());
        }
        $error = 'Invalid email, username, or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>AtlasEDU — Sign In</title>
  <link rel="stylesheet" href="assets/vendors/css/vendor.bundle.base.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .content-wrapper{background:linear-gradient(135deg,#f0f7f4 0%,#e8f4fc 50%,#f5f0ff 100%)}
    .atlas-brand-logo{display:inline-flex;align-items:center;gap:.5rem;font-weight:700;font-size:1.35rem;color:#1a7f4b;margin-bottom:1rem}
    .atlas-brand-mark{display:inline-flex;align-items:center;justify-content:center;width:2rem;height:2rem;border-radius:8px;background:#38ce3c;color:#fff;font-size:1rem}
    .auth-page-footer{position:fixed;bottom:0;left:0;right:0;background:transparent}
  </style>
</head>
<body>
<div class="container-scroller">
  <div class="container-fluid page-body-wrapper full-page-wrapper">
    <div class="content-wrapper d-flex align-items-center auth">
      <div class="row flex-grow">
        <div class="col-lg-4 mx-auto">
          <div class="auth-form-light text-center p-5">
            <?php include __DIR__ . '/includes/brand_logo.php'; ?>
            <h6 class="font-weight-light mt-2">Sign in to your school portal</h6>
            <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
            <form method="post" class="pt-3">
              <?= Csrf::field() ?>
              <div class="form-group">
                <input type="text" name="tenant" class="form-control form-control-lg" placeholder="School slug (e.g. demo) — leave blank for super admin" value="<?= e($tenantSlug) ?>">
              </div>
              <div class="form-group">
                <input type="text" name="email" class="form-control form-control-lg" placeholder="Email or student username" required autocomplete="username" value="<?= e($_COOKIE['user_login'] ?? '') ?>">
              </div>
              <div class="form-group">
                <input type="password" name="password" class="form-control form-control-lg" placeholder="Password" required>
              </div>
              <button type="submit" name="login" class="btn btn-success btn-block mt-3">Sign In</button>
              <div class="my-2 d-flex justify-content-between">
                <label><input type="checkbox" name="remember"> Keep me signed in</label>
                <a href="forgot-password.php">Forgot password?</a>
              </div>
              <p class="mt-3"><a href="signup.php">Start free trial</a> · <a href="home.php">Home</a></p>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/auth_footer.php'; ?>
</body>
</html>
