<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

PlanLimits::requireFeature($dbh, $tenantId, 'api');

if (isset($_POST['create_key'])) {
    Csrf::validate();
    $key = bin2hex(random_bytes(24));
    $secret = bin2hex(random_bytes(16));
    $dbh->prepare(
        'INSERT INTO api_keys (tenant_id, name, api_key, api_secret_hash) VALUES (:tid, :n, :k, :s)'
    )->execute([
        ':tid' => $tenantId,
        ':n' => trim($_POST['name'] ?? 'Default'),
        ':k' => $key,
        ':s' => password_hash($secret, PASSWORD_DEFAULT),
    ]);
    flash('success', 'API key created. Secret (save now): ' . $secret);
    redirect('api-keys.php');
}

$keys = $dbh->prepare('SELECT id, name, api_key, last_used_at, created_at FROM api_keys WHERE tenant_id = :tid');
$keys->execute([':tid' => $tenantId]);
$keyList = $keys->fetchAll(PDO::FETCH_ASSOC);

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3>API keys</h3>
    <?php if ($m = flash('success')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
    <form method="post" class="mb-3"><?= Csrf::field() ?><input name="name" class="form-control d-inline-block w-auto" placeholder="Key name"><button name="create_key" class="btn btn-primary">Generate key</button></form>
    <table class="table"><thead><tr><th>Name</th><th>Key</th><th>Last used</th></tr></thead>
    <tbody><?php foreach ($keyList as $k): ?><tr><td><?= e($k['name']) ?></td><td><code><?= e($k['api_key']) ?></code></td><td><?= e($k['last_used_at'] ?? '—') ?></td></tr><?php endforeach; ?></tbody></table>
    <p class="text-muted">Use header <code>X-API-Key</code> with <?= e(app_url('api/v1/index.php?path=students')) ?></p>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>
