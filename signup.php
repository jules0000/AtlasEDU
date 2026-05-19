<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (Auth::check()) {
    redirect(Auth::portalHome());
}

$appName = (string) env('APP_NAME', 'AtlasEDU');
$error = '';

$selectedPlan = preg_replace('/[^a-z0-9_-]/', '', strtolower($_GET['plan'] ?? $_POST['plan'] ?? 'starter'));
if ($selectedPlan === '') {
    $selectedPlan = 'starter';
}

$planInfo = null;
try {
    global $dbh;
    $stmt = $dbh->prepare('SELECT * FROM subscription_plans WHERE code = :code LIMIT 1');
    $stmt->execute([':code' => $selectedPlan]);
    $planInfo = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $planInfo = null;
}

if (!$planInfo) {
    $fallbackPlans = [
        'starter' => ['code' => 'starter', 'name' => 'Starter', 'price_monthly' => 39, 'max_students' => 400],
        'standard' => ['code' => 'standard', 'name' => 'Standard', 'price_monthly' => 99, 'max_students' => 1000],
        'pro' => ['code' => 'pro', 'name' => 'Pro', 'price_monthly' => 199, 'max_students' => 2500],
    ];
    $planInfo = $fallbackPlans[$selectedPlan] ?? $fallbackPlans['starter'];
    $selectedPlan = $planInfo['code'];
}

if (isset($_POST['signup'])) {
    Csrf::validate();
    global $dbh;
    $school = trim($_POST['school_name'] ?? '');
    $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', trim($_POST['slug'] ?? '')));
    $slug = trim($slug, '-');
    $name = trim($_POST['admin_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $planCode = preg_replace('/[^a-z0-9_-]/', '', strtolower($_POST['plan'] ?? 'starter')) ?: 'starter';

    if ($school === '' || $slug === '' || $email === '' || strlen($password) < 8) {
        $error = 'Please fill all fields. Password must be at least 8 characters.';
    } else {
        try {
            $dbh->beginTransaction();
            $check = $dbh->prepare('SELECT id FROM tenants WHERE slug = :slug');
            $check->execute([':slug' => $slug]);
            if ($check->fetch()) {
                throw new RuntimeException('This school URL is already taken. Try a different slug.');
            }
            $dbh->prepare('INSERT INTO tenants (name, slug, status) VALUES (:n, :s, :st)')
                ->execute([':n' => $school, ':s' => $slug, ':st' => 'active']);
            $tenantId = (int) $dbh->lastInsertId();

            $planStmt = $dbh->prepare('SELECT id FROM subscription_plans WHERE code = :code LIMIT 1');
            $planStmt->execute([':code' => $planCode]);
            $plan = $planStmt->fetch(PDO::FETCH_ASSOC);
            if (!$plan) {
                $plan = $dbh->query("SELECT id FROM subscription_plans WHERE code = 'starter'")->fetch(PDO::FETCH_ASSOC);
            }
            $trialEnd = date('Y-m-d H:i:s', strtotime('+' . (int) env('TRIAL_DAYS', 14) . ' days'));
            $dbh->prepare(
                'INSERT INTO tenant_subscriptions (tenant_id, plan_id, status, trial_ends_at, current_period_end)
                 VALUES (:tid, :pid, :status, :trial, :end)'
            )->execute([
                ':tid' => $tenantId,
                ':pid' => $plan['id'],
                ':status' => 'trialing',
                ':trial' => $trialEnd,
                ':end' => $trialEnd,
            ]);

            $hash = Auth::hashPassword($password);
            $dbh->prepare(
                'INSERT INTO users (tenant_id, email, password_hash, name, role, is_active, email_verified_at)
                 VALUES (:tid, :email, :hash, :name, :role, 1, NOW())'
            )->execute([
                ':tid' => $tenantId,
                ':email' => $email,
                ':hash' => $hash,
                ':name' => $name,
                ':role' => Auth::ROLE_SCHOOL_ADMIN,
            ]);

            $year = date('Y') . '-' . (date('Y') + 1);
            $dbh->prepare(
                'INSERT INTO academic_years (tenant_id, name, start_date, end_date, is_current)
                 VALUES (:tid, :name, :start, :end, 1)'
            )->execute([
                ':tid' => $tenantId,
                ':name' => $year,
                ':start' => date('Y') . '-06-01',
                ':end' => (date('Y') + 1) . '-05-31',
            ]);

            $userStmt = $dbh->prepare('SELECT * FROM users WHERE email = :e AND tenant_id = :tid');
            $userStmt->execute([':e' => $email, ':tid' => $tenantId]);
            $newUser = $userStmt->fetch(PDO::FETCH_ASSOC);
            $dbh->commit();
            if ($newUser) {
                Auth::loginUser($newUser, $tenantId);
            }
            AuditLog::write($dbh, 'tenant.signup', 'tenant', $tenantId, ['plan' => $planCode]);
            redirect(app_url('onboarding.php?step=1'));
        } catch (Throwable $e) {
            if ($dbh->inTransaction()) {
                $dbh->rollBack();
            }
            $error = $e->getMessage();
        }
    }
    $selectedPlan = $planCode;
}

$trialDays = (int) env('TRIAL_DAYS', 14);
$planName = e($planInfo['name'] ?? 'Starter');
$planPrice = number_format((float) ($planInfo['price_monthly'] ?? 0), 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Create your AtlasEDU school account — 14-day free trial, no credit card required.">
  <title>Start free trial — <?= htmlspecialchars($appName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/atlas-landing.css">
</head>
<body class="atlas-landing">

<div class="atlas-auth-page">
  <aside class="atlas-auth-panel atlas-auth-panel-brand">
    <a href="home.php" class="atlas-auth-back">&larr; Back to home</a>
    <a href="home.php" class="atlas-logo" style="color:#fff;margin-bottom:32px">
      <span class="atlas-logo-mark">A</span>
      <?= htmlspecialchars($appName) ?>
    </a>
    <h1>Launch your school portal in minutes</h1>
    <p>Join institutions that run attendance, fees, grades, and family communication on one secure platform.</p>
    <ul class="atlas-auth-benefits">
      <li>
        <span class="atlas-auth-benefit-icon" aria-hidden="true">&#128274;</span>
        <span>Enterprise security with tenant isolation and audit logs</span>
      </li>
      <li>
        <span class="atlas-auth-benefit-icon" aria-hidden="true">&#9889;</span>
        <span><?= $trialDays ?>-day full-access trial — no credit card required</span>
      </li>
      <li>
        <span class="atlas-auth-benefit-icon" aria-hidden="true">&#127979;</span>
        <span>Onboarding wizard to configure classes and invite your team</span>
      </li>
      <li>
        <span class="atlas-auth-benefit-icon" aria-hidden="true">&#128101;</span>
        <span>Attendance, fees, grades &amp; family portals on every paid plan</span>
      </li>
    </ul>
  </aside>

  <main class="atlas-auth-panel atlas-auth-panel-form">
    <a href="pricing.php" class="atlas-auth-back">Change plan</a>

    <div class="atlas-auth-form-head">
      <h2>Create your school</h2>
      <p>Set up your administrator account to start the free trial.</p>
    </div>

    <div class="atlas-plan-pill">
      <span>Plan: <strong><?= $planName ?></strong> &middot; $<?= $planPrice ?>/mo after trial</span>
      <a href="pricing.php">Change</a>
    </div>

    <?php if ($error): ?>
      <div class="atlas-alert atlas-alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" id="signup-form" novalidate>
      <?= Csrf::field() ?>
      <input type="hidden" name="plan" value="<?= e($selectedPlan) ?>">

      <div class="atlas-field">
        <label for="school_name">School name</label>
        <input type="text" id="school_name" name="school_name" required
               placeholder="e.g. Northgate Academy"
               value="<?= e($_POST['school_name'] ?? '') ?>">
      </div>

      <div class="atlas-field">
        <label for="slug">School URL</label>
        <div class="atlas-slug-preview">
          <span>atlasedu.app/</span>
          <input type="text" id="slug" name="slug" required
                 placeholder="northgate-academy"
                 pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                 title="Lowercase letters, numbers, and hyphens only"
                 value="<?= e($_POST['slug'] ?? '') ?>"
                 autocomplete="off">
        </div>
        <p class="atlas-field-hint">This is how staff and families will sign in.</p>
      </div>

      <div class="atlas-field">
        <label for="admin_name">Your full name</label>
        <input type="text" id="admin_name" name="admin_name" required
               placeholder="Jane Smith"
               value="<?= e($_POST['admin_name'] ?? '') ?>">
      </div>

      <div class="atlas-field">
        <label for="email">Work email</label>
        <input type="email" id="email" name="email" required
               placeholder="you@school.edu"
               value="<?= e($_POST['email'] ?? '') ?>">
      </div>

      <div class="atlas-field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" required minlength="8"
               placeholder="At least 8 characters" autocomplete="new-password">
        <p class="atlas-field-hint">Use 8+ characters with letters and numbers.</p>
      </div>

      <button type="submit" name="signup" class="atlas-btn atlas-btn-primary atlas-btn-lg" style="width:100%">
        Start <?= $trialDays ?>-day free trial
      </button>

      <p class="atlas-auth-legal">
        By creating an account you agree to our
        <a href="terms.php">Terms of Service</a> and
        <a href="privacy.php">Privacy Policy</a>.
      </p>
    </form>

    <p class="atlas-auth-footer-link">
      Already have an account? <a href="login.php">Sign in</a>
    </p>
  </main>
</div>

<script>
(function () {
  var school = document.getElementById('school_name');
  var slug = document.getElementById('slug');
  if (!school || !slug) return;
  school.addEventListener('input', function () {
    if (slug.dataset.touched) return;
    slug.value = school.value
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '');
  });
  slug.addEventListener('input', function () {
    slug.dataset.touched = '1';
  });
})();
</script>
<footer class="atlas-auth-footer-bottom" style="text-align:center;padding:1.25rem 1rem;color:#64748b;font-size:.875rem">
  <?php include __DIR__ . '/includes/copyright_notice.php'; ?>
</footer>
</body>
</html>
