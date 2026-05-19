<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

PlanLimits::requireFeature($dbh, $tenantId, 'multi_campus');

if (isset($_POST['add_campus'])) {
    Csrf::validate();
    $dbh->prepare('INSERT INTO campuses (tenant_id, name, address) VALUES (:tid, :n, :a)')
        ->execute([':tid' => $tenantId, ':n' => trim($_POST['name']), ':a' => trim($_POST['address'])]);
    redirect('campuses.php');
}

$list = $dbh->prepare('SELECT * FROM campuses WHERE tenant_id = :tid ORDER BY name');
$list->execute([':tid' => $tenantId]);
$campuses = $list->fetchAll(PDO::FETCH_ASSOC);

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3>Campuses (multi-branch)</h3>
    <form method="post" class="card p-3 mb-3"><?= Csrf::field() ?>
      <input name="name" class="form-control mb-2" placeholder="Campus name" required>
      <textarea name="address" class="form-control mb-2" placeholder="Address"></textarea>
      <button name="add_campus" class="btn btn-success">Add campus</button>
    </form>
    <ul><?php foreach ($campuses as $c): ?><li><?= e($c['name']) ?> — <?= e($c['address']) ?></li><?php endforeach; ?></ul>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>
