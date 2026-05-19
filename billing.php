<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

$sub = PlanLimits::getSubscription($dbh, $tenantId);
$usage = PlanLimits::usageSummary($dbh, $tenantId);
$plans = $dbh->query('SELECT * FROM subscription_plans ORDER BY price_monthly')->fetchAll(PDO::FETCH_ASSOC);

$upgradeFeature = $_GET['upgrade'] ?? '';
$upgradeLabels = [
    'api' => 'REST API & webhooks',
    'multi_campus' => 'Multi-campus',
    'sms' => 'SMS notifications',
    'bulk_import' => 'Bulk CSV import',
    'pdf_reports' => 'PDF report cards',
    'homework' => 'Homework module',
];

if (isset($_GET['checkout']) && $_GET['checkout']) {
    $planCode = $_GET['checkout'];
    $planStmt = $dbh->prepare('SELECT * FROM subscription_plans WHERE code = :c');
    $planStmt->execute([':c' => $planCode]);
    $plan = $planStmt->fetch(PDO::FETCH_ASSOC);
    $priceId = $plan['stripe_price_id'] ?? env('STRIPE_PRICE_' . strtoupper($planCode), '');
    if ($priceId) {
        $url = StripeService::createCheckoutSession(
            $dbh,
            $tenantId,
            $priceId,
            app_url('billing.php?success=1'),
            app_url('billing.php?canceled=1'),
            $planCode
        );
        if ($url) {
            redirect($url);
        }
    }
    flash('error', 'Stripe is not configured. Set STRIPE_PRICE_* in .env');
}

function billing_pct(int $used, int $max): int
{
    if ($max <= 0) {
        return 0;
    }
    return min(100, (int) round(($used / $max) * 100));
}

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3 class="page-title">Billing &amp; subscription</h3>
    <?php if (!empty($_GET['expired'])): ?><div class="alert alert-warning">Your subscription has expired. Renew to restore full access.</div><?php endif; ?>
    <?php if (!empty($_GET['success'])): ?><div class="alert alert-success">Subscription updated. Thank you!</div><?php endif; ?>
    <?php if ($msg = flash('error')): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($msg = flash('upgrade')): ?><div class="alert alert-info"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($upgradeFeature && isset($upgradeLabels[$upgradeFeature])): ?>
    <div class="alert alert-info">
      <strong><?= e($upgradeLabels[$upgradeFeature]) ?></strong> is not on your current plan.
      Upgrade to Standard or Pro below.
    </div>
    <?php endif; ?>

    <?php if ($sub): ?>
    <div class="card p-4 mb-4">
      <div class="d-flex justify-content-between align-items-start flex-wrap">
        <div>
          <h5 class="mb-1"><?= e($sub['name']) ?> plan</h5>
          <p class="text-muted mb-0">Status: <strong><?= e($sub['status']) ?></strong>
            · Renews: <?= e($sub['current_period_end'] ?? $sub['trial_ends_at'] ?? '—') ?></p>
        </div>
        <?php if (!empty($usage['code'])): ?>
        <span class="badge badge-success"><?= e(strtoupper((string) $usage['code'])) ?></span>
        <?php endif; ?>
      </div>
      <hr>
      <h6 class="text-muted mb-3">Usage</h6>
      <div class="row">
        <div class="col-md-6 mb-3">
          <div class="d-flex justify-content-between small mb-1">
            <span>Students</span>
            <span><?= (int) $usage['students']['used'] ?> / <?= (int) $usage['students']['max'] ?></span>
          </div>
          <div class="progress" style="height:8px">
            <div class="progress-bar <?= billing_pct($usage['students']['used'], $usage['students']['max']) >= 90 ? 'bg-warning' : 'bg-success' ?>"
                 style="width:<?= billing_pct($usage['students']['used'], $usage['students']['max']) ?>%"></div>
          </div>
        </div>
        <div class="col-md-6 mb-3">
          <div class="d-flex justify-content-between small mb-1">
            <span>Teachers</span>
            <span><?= (int) $usage['teachers']['used'] ?> / <?= (int) $usage['teachers']['max'] ?></span>
          </div>
          <div class="progress" style="height:8px">
            <div class="progress-bar <?= billing_pct($usage['teachers']['used'], $usage['teachers']['max']) >= 90 ? 'bg-warning' : 'bg-info' ?>"
                 style="width:<?= billing_pct($usage['teachers']['used'], $usage['teachers']['max']) ?>%"></div>
          </div>
        </div>
      </div>
      <?php
      $smsCap = PlanLimits::getLimit($dbh, $tenantId, 'sms_monthly');
      if ($smsCap > 0):
      ?>
      <p class="small text-muted mb-0">SMS allowance: <?= (int) $smsCap ?> messages/month (Standard+)</p>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <h5>Plans</h5>
    <div class="row">
      <?php foreach ($plans as $p): ?>
      <div class="col-md-4 mb-3">
        <div class="card p-3 h-100 <?= ($sub['code'] ?? '') === $p['code'] ? 'border-success' : '' ?>">
          <h5><?= e($p['name']) ?></h5>
          <p class="h4">$<?= number_format((float) $p['price_monthly'], 0) ?><small class="text-muted">/mo</small></p>
          <p class="small"><?= (int) $p['max_students'] ?> students · <?= (int) $p['max_teachers'] ?> teachers</p>
          <?php if (($sub['code'] ?? '') === $p['code']): ?>
          <span class="btn btn-outline-secondary btn-sm disabled">Current plan</span>
          <?php else: ?>
          <a href="billing.php?checkout=<?= e($p['code']) ?>" class="btn btn-success btn-sm">Subscribe</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <p class="mt-3"><a href="pricing.php" target="_blank">Compare all features</a></p>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>
