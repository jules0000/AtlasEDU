<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
Auth::requireRoles([Auth::ROLE_SUPER_ADMIN]);

$stats = [
    'tenants' => (int) $dbh->query('SELECT COUNT(*) FROM tenants')->fetchColumn(),
    'active' => (int) $dbh->query("SELECT COUNT(*) FROM tenant_subscriptions WHERE status IN ('active','trialing')")->fetchColumn(),
    'students' => (int) $dbh->query('SELECT COUNT(*) FROM tblstudent')->fetchColumn(),
];
$tenants = $dbh->query(
    'SELECT t.*, ts.status AS sub_status, sp.name AS plan_name
     FROM tenants t
     LEFT JOIN tenant_subscriptions ts ON ts.tenant_id = t.id
     LEFT JOIN subscription_plans sp ON sp.id = ts.plan_id
     ORDER BY t.id DESC LIMIT 50'
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Super Admin — AtlasEDU</title>
  <link rel="stylesheet" href="../assets/css/bootstrap.css">
</head>
<body class="p-4">
<nav class="mb-4">
  <strong>AtlasEDU Super Admin</strong>
  <a href="tenants.php" class="ml-3">Tenants</a>
  <a href="../logout.php" class="float-right">Logout</a>
</nav>
<div class="row mb-4">
  <div class="col-md-4"><div class="card p-3"><h5>Tenants</h5><p><?= $stats['tenants'] ?></p></div></div>
  <div class="col-md-4"><div class="card p-3"><h5>Active subs</h5><p><?= $stats['active'] ?></p></div></div>
  <div class="col-md-4"><div class="card p-3"><h5>Total students</h5><p><?= $stats['students'] ?></p></div></div>
</div>
<table class="table table-bordered">
  <thead><tr><th>School</th><th>Slug</th><th>Status</th><th>Plan</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($tenants as $t): ?>
    <tr>
      <td><?= e($t['name']) ?></td>
      <td><?= e($t['slug']) ?></td>
      <td><?= e($t['status']) ?> / <?= e($t['sub_status'] ?? '—') ?></td>
      <td><?= e($t['plan_name'] ?? '—') ?></td>
      <td>
        <a href="impersonate.php?tenant=<?= urlencode($t['slug']) ?>">Impersonate</a>
        <?php if ($t['status'] === 'active'): ?>
        | <a href="suspend.php?id=<?= (int)$t['id'] ?>" onclick="return confirm('Suspend?')">Suspend</a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</body>
</html>
