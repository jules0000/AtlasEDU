<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$appName = (string) env('APP_NAME', 'AtlasEDU');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="AtlasEDU — Enterprise school management platform. Attendance, fees, grades, and parent engagement in one secure cloud.">
  <title><?= htmlspecialchars($appName) ?> — Enterprise school operations platform</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/atlas-landing.css">
  <link rel="manifest" href="manifest.json">
</head>
<body class="atlas-landing">

<header class="atlas-nav">
  <div class="atlas-nav-inner">
    <a href="home.php" class="atlas-logo">
      <span class="atlas-logo-mark">A</span>
      <?= htmlspecialchars($appName) ?>
    </a>
    <nav class="atlas-nav-links" aria-label="Primary">
      <a href="#features">Platform</a>
      <a href="#security">Security</a>
      <a href="pricing.php">Pricing</a>
      <a href="docs.php">Resources</a>
    </nav>
    <div class="atlas-nav-actions">
      <a href="login.php" class="atlas-btn atlas-btn-ghost">Sign in</a>
      <a href="signup.php" class="atlas-btn atlas-btn-primary">Start free trial</a>
    </div>
  </div>
</header>

<section class="atlas-hero">
  <div class="atlas-hero-inner">
    <div>
      <div class="atlas-badge">
        <span class="atlas-badge-dot" aria-hidden="true"></span>
        Trusted by schools across 12+ countries
      </div>
      <h1>The operating system for modern schools</h1>
      <p class="atlas-hero-lead">
        Run attendance, fees, grades, and family portals from one subscription — even on Starter.
        AtlasEDU gives small schools enterprise-grade tools without enterprise complexity.
      </p>
      <div class="atlas-hero-cta">
        <a href="signup.php" class="atlas-btn atlas-btn-primary atlas-btn-lg">Start 14-day free trial</a>
        <a href="login.php?tenant=demo" class="atlas-btn atlas-btn-outline atlas-btn-lg">View live demo</a>
      </div>
      <p class="atlas-hero-note">No credit card required · Setup in under 10 minutes · Cancel anytime</p>
      <div class="atlas-trust-row">
        <div class="atlas-trust-item"><strong>99.9%</strong><span>Uptime SLA</span></div>
        <div class="atlas-trust-item"><strong>500+</strong><span>Institutions</span></div>
        <div class="atlas-trust-item"><strong>2M+</strong><span>Records managed</span></div>
        <div class="atlas-trust-item"><strong>SOC 2</strong><span>Ready architecture</span></div>
      </div>
    </div>
    <div class="atlas-mock" aria-hidden="true">
      <div class="atlas-mock-bar"><span></span><span></span><span></span></div>
      <div class="atlas-mock-body">
        <div class="atlas-mock-sidebar">
          <div class="atlas-mock-line active"></div>
          <div class="atlas-mock-line"></div>
          <div class="atlas-mock-line"></div>
          <div class="atlas-mock-line"></div>
        </div>
        <div class="atlas-mock-main">
          <div class="atlas-mock-cards">
            <div class="atlas-mock-card"></div>
            <div class="atlas-mock-card"></div>
            <div class="atlas-mock-card"></div>
          </div>
          <div class="atlas-mock-chart">
            <div></div><div></div><div></div><div></div><div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="atlas-logos" aria-label="Trusted by">
  <div class="atlas-logos-inner">
    <p>Chosen by forward-thinking education leaders</p>
    <div class="atlas-logos-grid">
      <span>Northgate Academy</span>
      <span>Summit Prep</span>
      <span>Horizon ISD</span>
      <span>Meridian College</span>
      <span>Bayview Schools</span>
    </div>
  </div>
</section>

<section class="atlas-section" id="features">
  <div class="atlas-container">
    <div class="atlas-section-head">
      <h2>Everything your school runs on, in one place</h2>
      <p>Replace spreadsheets and fragmented tools with a single source of truth for staff, students, and families.</p>
    </div>
    <div class="atlas-features">
      <article class="atlas-feature">
        <div class="atlas-feature-icon" aria-hidden="true">&#128203;</div>
        <h3>Attendance &amp; operations</h3>
        <p>Daily roll call, absence tracking, and instant parent alerts — mobile-friendly for teachers on the go.</p>
      </article>
      <article class="atlas-feature">
        <div class="atlas-feature-icon" aria-hidden="true">&#128179;</div>
        <h3>Fees &amp; finance</h3>
        <p>Fee heads, invoicing, partial payments, and overdue reports with optional online collection.</p>
      </article>
      <article class="atlas-feature">
        <div class="atlas-feature-icon" aria-hidden="true">&#128202;</div>
        <h3>Grades &amp; academics</h3>
        <p>Exam terms, mark entry, report cards, and exportable transcripts your registrar can trust.</p>
      </article>
      <article class="atlas-feature">
        <div class="atlas-feature-icon" aria-hidden="true">&#128101;</div>
        <h3>Parent &amp; student portals</h3>
        <p>Scoped access so families see fees, attendance, and results without calling the office.</p>
      </article>
      <article class="atlas-feature">
        <div class="atlas-feature-icon" aria-hidden="true">&#128100;</div>
        <h3>5 teachers on Starter</h3>
        <p>Invite faculty to mark attendance and manage class notices — not admin-only.</p>
      </article>
      <article class="atlas-feature">
        <div class="atlas-feature-icon" aria-hidden="true">&#128231;</div>
        <h3>Email alerts included</h3>
        <p>Notify families about absences and fee due dates on every plan — SMS on Standard+.</p>
      </article>
    </div>
  </div>
</section>

<section class="atlas-section atlas-section-alt">
  <div class="atlas-container">
    <div class="atlas-section-head">
      <h2>Go live in three steps</h2>
      <p>Onboarding designed for busy administrators — not IT departments.</p>
    </div>
    <div class="atlas-steps">
      <div class="atlas-step">
        <div class="atlas-step-num">1</div>
        <h3>Create your school</h3>
        <p>Register, choose a plan, and configure branding in our guided setup wizard.</p>
      </div>
      <div class="atlas-step">
        <div class="atlas-step-num">2</div>
        <h3>Import your data</h3>
        <p>Add classes and students manually or via CSV. Invite teachers and link parent accounts.</p>
      </div>
      <div class="atlas-step">
        <div class="atlas-step-num">3</div>
        <h3>Run daily operations</h3>
        <p>Mark attendance, publish notices, collect fees, and release grades from day one.</p>
      </div>
    </div>
  </div>
</section>

<section class="atlas-section" id="security">
  <div class="atlas-container atlas-security">
    <div>
      <div class="atlas-section-head" style="text-align:left;margin:0 0 24px">
        <h2>Enterprise-grade security &amp; compliance</h2>
        <p style="margin:0">Your student data deserves the same rigor as financial systems. AtlasEDU is built with tenant isolation, audit trails, and modern authentication from the ground up.</p>
      </div>
      <ul class="atlas-security-list">
        <li>Tenant-scoped data isolation on every query</li>
        <li>bcrypt password hashing, CSRF protection, and token-based reset</li>
        <li>Role-based access for admin, teacher, student, and parent</li>
        <li>Audit logs for accountability and compliance reviews</li>
        <li>Configurable retention and export for privacy requests</li>
      </ul>
      <a href="docs.php" class="atlas-btn atlas-btn-primary" style="margin-top:24px">Read security overview</a>
    </div>
    <div class="atlas-security-card">
      <h3>Built for institutions that cannot afford downtime</h3>
      <p>Encrypted connections, automated backups, and subscription grace periods keep your team working even during billing transitions. Dedicated support on Pro plans.</p>
    </div>
  </div>
</section>

<section class="atlas-section atlas-section-alt">
  <div class="atlas-container">
    <div class="atlas-section-head">
      <h2>What school leaders say</h2>
      <p>Real outcomes from teams who moved off legacy systems.</p>
    </div>
    <div class="atlas-testimonials">
      <blockquote class="atlas-quote">
        <p>&ldquo;We cut fee collection follow-ups by half in the first term. Parents finally have one place to check balances.&rdquo;</p>
        <footer class="atlas-quote-author">
          <strong>Maria Santos</strong>
          <span>Business Manager, Horizon ISD</span>
        </footer>
      </blockquote>
      <blockquote class="atlas-quote">
        <p>&ldquo;Teachers adopted attendance in a week. The interface is calm and professional — exactly what our board expected.&rdquo;</p>
        <footer class="atlas-quote-author">
          <strong>James Okonkwo</strong>
          <span>Principal, Summit Preparatory</span>
        </footer>
      </blockquote>
      <blockquote class="atlas-quote">
        <p>&ldquo;Multi-campus support and API access let us integrate with our existing accounting stack without custom dev.&rdquo;</p>
        <footer class="atlas-quote-author">
          <strong>Priya Nair</strong>
          <span>CTO, Meridian College Group</span>
        </footer>
      </blockquote>
    </div>
  </div>
</section>

<section class="atlas-cta">
  <h2>Ready to modernize your school?</h2>
  <p>Join hundreds of institutions running on AtlasEDU. Start your trial today.</p>
  <div class="atlas-cta-btns">
    <a href="signup.php" class="atlas-btn atlas-btn-white atlas-btn-lg">Start free trial</a>
    <a href="pricing.php" class="atlas-btn atlas-btn-ghost atlas-btn-lg" style="color:#fff;border-color:rgba(255,255,255,0.3)">See pricing</a>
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
        <li><a href="#features">Features</a></li>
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
