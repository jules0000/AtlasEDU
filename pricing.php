<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$appName = (string) env('APP_NAME', 'AtlasEDU');

$planMeta = [
    'starter' => [
        'desc' => 'Complete school operations for small institutions — everything you need from day one.',
        'featured' => false,
        'features' => [
            'Up to 400 students',
            '5 teacher seats',
            'Attendance, fees & grades',
            'Class & public notices',
            'Parent & student portals',
            'CSV export & email alerts',
            'Reports & CMS pages',
            '14-day free trial',
        ],
        'missing' => ['SMS messaging', 'Bulk CSV import', 'API access'],
    ],
    'standard' => [
        'desc' => 'Scale up with messaging, imports, and homework for growing faculties.',
        'featured' => true,
        'features' => [
            'Up to 1,000 students',
            '25 teacher seats',
            'Everything in Starter',
            'SMS notifications (500/mo)',
            'Bulk CSV import',
            'PDF report cards',
            'Homework module',
            'Priority email support',
        ],
        'missing' => ['API & custom domain'],
    ],
    'pro' => [
        'desc' => 'Integrate, brand, and operate multiple campuses at scale.',
        'featured' => false,
        'features' => [
            'Up to 2,500 students',
            '100 teacher seats',
            'Everything in Standard',
            'REST API & webhooks',
            'Custom domain / white-label',
            'Multi-campus management',
            '2,000 SMS/mo',
            'Dedicated success contact',
        ],
        'missing' => [],
    ],
];

$plans = [];
try {
    global $dbh;
    $plans = $dbh->query('SELECT * FROM subscription_plans ORDER BY price_monthly')->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $plans = [];
}

if (!$plans) {
    $plans = [
        ['code' => 'starter', 'name' => 'Starter', 'price_monthly' => 39, 'max_students' => 400, 'max_teachers' => 5],
        ['code' => 'standard', 'name' => 'Standard', 'price_monthly' => 99, 'max_students' => 1000, 'max_teachers' => 25],
        ['code' => 'pro', 'name' => 'Pro', 'price_monthly' => 199, 'max_students' => 2500, 'max_teachers' => 100],
    ];
}

foreach ($plans as &$plan) {
    $code = $plan['code'] ?? 'starter';
    $meta = $planMeta[$code] ?? $planMeta['starter'];
    $plan['desc'] = $meta['desc'];
    $plan['featured'] = $meta['featured'];
    $plan['feature_list'] = $meta['features'];
    $plan['missing_list'] = $meta['missing'];
}
unset($plan);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="AtlasEDU pricing — transparent plans for schools of every size. Start with a 14-day free trial.">
  <title>Pricing — <?= htmlspecialchars($appName) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/atlas-landing.css">
</head>
<body class="atlas-landing">

<header class="atlas-nav">
  <div class="atlas-nav-inner">
    <a href="home.php" class="atlas-logo">
      <span class="atlas-logo-mark">A</span>
      <?= htmlspecialchars($appName) ?>
    </a>
    <nav class="atlas-nav-links" aria-label="Primary">
      <a href="home.php#features">Platform</a>
      <a href="home.php#security">Security</a>
      <a href="pricing.php">Pricing</a>
      <a href="docs.php">Resources</a>
    </nav>
    <div class="atlas-nav-actions">
      <a href="login.php" class="atlas-btn atlas-btn-ghost">Sign in</a>
      <a href="signup.php" class="atlas-btn atlas-btn-primary">Start free trial</a>
    </div>
  </div>
</header>

<section class="atlas-page-hero">
  <h1>Plans that scale with your school</h1>
  <p>Transparent pricing with no hidden fees. Every plan includes a 14-day trial, tenant isolation, and enterprise security.</p>
  <div class="atlas-billing-toggle" role="group" aria-label="Billing period">
    <span class="active">Monthly</span>
    <span>Annual</span>
    <span class="atlas-billing-save">Save 20% yearly</span>
  </div>
</section>

<section class="atlas-section" style="padding-top:24px">
  <div class="atlas-container">
    <div class="atlas-pricing-grid">
      <?php foreach ($plans as $p):
        $code = e($p['code'] ?? '');
        $featured = !empty($p['featured']);
      ?>
      <article class="atlas-price-card<?= $featured ? ' featured' : '' ?>">
        <?php if ($featured): ?><span class="atlas-price-badge">Most popular</span><?php endif; ?>
        <h3><?= e($p['name']) ?></h3>
        <p class="atlas-price-desc"><?= e($p['desc'] ?? '') ?></p>
        <div class="atlas-price-amount">
          <span class="currency">$</span>
          <span class="value"><?= number_format((float)($p['price_monthly'] ?? 0), 0) ?></span>
        </div>
        <p class="atlas-price-period">per month, billed monthly</p>
        <ul class="atlas-price-features">
          <?php foreach ($p['feature_list'] ?? [] as $f): ?>
            <li><?= e($f) ?></li>
          <?php endforeach; ?>
          <?php foreach ($p['missing_list'] ?? [] as $m): ?>
            <li class="muted"><?= e($m) ?></li>
          <?php endforeach; ?>
        </ul>
        <a href="signup.php?plan=<?= $code ?>" class="atlas-btn <?= $featured ? 'atlas-btn-primary' : 'atlas-btn-outline' ?>">
          <?= $featured ? 'Start free trial' : 'Get started' ?>
        </a>
      </article>
      <?php endforeach; ?>
    </div>
    <p style="text-align:center;margin-top:32px;font-size:0.875rem;color:var(--atlas-muted)">
      All prices in USD. Need a custom quote for 2,000+ students?
      <a href="mailto:sales@atlasedu.com">Contact sales</a>
    </p>
  </div>
</section>

<section class="atlas-section atlas-section-alt">
  <div class="atlas-container">
    <div class="atlas-section-head">
      <h2>Compare plans</h2>
      <p>See what’s included at every tier.</p>
    </div>
    <div class="atlas-compare-wrap">
      <table class="atlas-compare">
        <thead>
          <tr>
            <th>Feature</th>
            <?php foreach ($plans as $p): ?><th><?= e($p['name']) ?></th><?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Students</td>
            <?php foreach ($plans as $p): ?><td><?= (int)($p['max_students'] ?? 0) ?></td><?php endforeach; ?>
          </tr>
          <tr>
            <td>Teacher seats</td>
            <?php foreach ($plans as $p): ?><td><?= (int)($p['max_teachers'] ?? 0) ?></td><?php endforeach; ?>
          </tr>
          <tr>
            <td>Attendance</td>
            <?php foreach ($plans as $p): ?><td class="check">✓</td><?php endforeach; ?>
          </tr>
          <tr>
            <td>Fee management</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
          </tr>
          <tr>
            <td>Grades &amp; exams</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
          </tr>
          <tr>
            <td>Parent / student portals</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
          </tr>
          <tr>
            <td>Email notifications</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
          </tr>
          <tr>
            <td>PDF report cards</td>
            <td>—</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
          </tr>
          <tr>
            <td>Bulk CSV import</td>
            <td>—</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
          </tr>
          <tr>
            <td>SMS notifications</td>
            <td>—</td>
            <td class="check">✓</td>
            <td class="check">✓</td>
          </tr>
          <tr>
            <td>API &amp; webhooks</td>
            <td>—</td>
            <td>—</td>
            <td class="check">✓</td>
          </tr>
          <tr>
            <td>Custom domain</td>
            <td>—</td>
            <td>—</td>
            <td class="check">✓</td>
          </tr>
          <tr>
            <td>Multi-campus</td>
            <td>—</td>
            <td>—</td>
            <td class="check">✓</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="atlas-section">
  <div class="atlas-container">
    <div class="atlas-section-head">
      <h2>Frequently asked questions</h2>
    </div>
    <div class="atlas-faq">
      <details class="atlas-faq-item">
        <summary>Is there really a free trial?</summary>
        <p>Yes. Every plan includes a 14-day trial with full access. No credit card required to start. You can upgrade or cancel anytime from your billing settings.</p>
      </details>
      <details class="atlas-faq-item">
        <summary>Can I change plans later?</summary>
        <p>Absolutely. Upgrade or downgrade from the admin billing page. Changes take effect on your next billing cycle, with prorated adjustments where applicable.</p>
      </details>
      <details class="atlas-faq-item">
        <summary>How is our data isolated?</summary>
        <p>Each school is a separate tenant. All database queries are scoped by tenant ID, with role-based access for staff, teachers, students, and parents.</p>
      </details>
      <details class="atlas-faq-item">
        <summary>Do you offer discounts for nonprofits?</summary>
        <p>We offer reduced pricing for registered nonprofit and public institutions. Contact sales@atlasedu.com with your details for a custom quote.</p>
      </details>
      <details class="atlas-faq-item">
        <summary>What payment methods do you accept?</summary>
        <p>We accept major credit cards via Stripe. Enterprise customers can request invoicing on annual contracts.</p>
      </details>
    </div>
  </div>
</section>

<section class="atlas-cta">
  <h2>Start your 14-day trial today</h2>
  <p>Set up your school in minutes. No commitment until you choose a paid plan.</p>
  <div class="atlas-cta-btns">
    <a href="signup.php" class="atlas-btn atlas-btn-white atlas-btn-lg">Create your school</a>
    <a href="login.php?tenant=demo" class="atlas-btn atlas-btn-ghost atlas-btn-lg" style="color:#fff;border-color:rgba(255,255,255,0.3)">View demo</a>
  </div>
</section>

<footer class="atlas-footer">
  <div class="atlas-footer-inner">
    <div class="atlas-footer-brand">
      <a href="home.php" class="atlas-logo">
        <span class="atlas-logo-mark">A</span>
        <?= htmlspecialchars($appName) ?>
      </a>
      <p>Enterprise school operations platform. Secure, scalable, and designed for the people who run education every day.</p>
    </div>
    <div>
      <h4>Product</h4>
      <ul>
        <li><a href="home.php#features">Features</a></li>
        <li><a href="pricing.php">Pricing</a></li>
        <li><a href="login.php?tenant=demo">Demo</a></li>
      </ul>
    </div>
    <div>
      <h4>Company</h4>
      <ul>
        <li><a href="docs.php">Documentation</a></li>
        <li><a href="terms.php">Terms of Service</a></li>
        <li><a href="privacy.php">Privacy Policy</a></li>
      </ul>
    </div>
    <div>
      <h4>Contact</h4>
      <ul>
        <li><a href="mailto:sales@atlasedu.com">sales@atlasedu.com</a></li>
        <li><a href="mailto:support@atlasedu.com">support@atlasedu.com</a></li>
      </ul>
    </div>
  </div>
  <div class="atlas-footer-bottom">
    <span><?php include __DIR__ . '/includes/copyright_notice.php'; ?></span>
    <span>Made for educators worldwide</span>
  </div>
</footer>

</body>
</html>
