<?php require_once __DIR__ . '/includes/bootstrap.php'; ?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Documentation</title><link rel="stylesheet" href="assets/css/bootstrap.css"></head>
<body class="p-5 container">
<h1>AtlasEDU Documentation</h1>
<h3>Quick start</h3>
<ol>
  <li>Copy <code>.env.example</code> to <code>.env</code> and configure database credentials.</li>
  <li>Run <a href="install.php">install.php</a> to create schema and demo accounts.</li>
  <li>Sign in at <a href="login.php?tenant=demo">login</a> with school slug <code>demo</code></li>
</ol>
<h3>Demo logins (after install)</h3>
<ul>
  <li><strong>School admin</strong> — <code>admin@demo.eduauth.local</code> / <code>Admin123!</code></li>
  <li><strong>Family portal</strong> (student &amp; parent) — <code>family@demo.eduauth.local</code> or username <code>demostudent</code> / <code>Family123!</code></li>
</ul>
<h3>Roles</h3>
<ul>
  <li><strong>School admin</strong> — full school management at /dashboard.php</li>
  <li><strong>Teacher</strong> — /teacher/dashboard.php</li>
  <li><strong>Student &amp; parent</strong> — unified family portal at /student/dashboard.php (one login per student; parents use the same credentials from Add Students)</li>
  <li><strong>Super admin</strong> — /super/index.php</li>
</ul>
<h3>API</h3>
<p>Send header <code>X-API-Key</code> to <code>/api/v1/index.php?path=students</code></p>
<h3>CSV import &amp; export</h3>
<p>Export: <code>export.php</code> (requires Export on your plan — included on Starter+).</p>
<p>Import: <code>import-students.php</code> — Starter allows up to <strong>25 rows per file</strong>; Standard and Pro allow unlimited bulk import. See <a href="docs/plan-tiers.md">plan tiers</a>.</p>
<p><a href="home.php">Back</a></p>
<footer class="text-center text-muted mt-4"><small><?php include __DIR__ . '/includes/copyright_notice.php'; ?></small></footer>
</body></html>
