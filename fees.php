<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

PlanLimits::requireFeature($dbh, $tenantId, 'fees');

if (isset($_POST['add_fee_head'])) {
    Csrf::validate();
    $dbh->prepare('INSERT INTO fee_heads (tenant_id, name, amount, is_recurring) VALUES (:tid, :n, :a, :r)')
        ->execute([
            ':tid' => $tenantId,
            ':n' => trim($_POST['name']),
            ':a' => (float) $_POST['amount'],
            ':r' => !empty($_POST['is_recurring']) ? 1 : 0,
        ]);
    redirect('fees.php');
}

if (isset($_POST['create_invoice'])) {
    Csrf::validate();
    $dbh->prepare(
        'INSERT INTO fee_invoices (tenant_id, student_id, fee_head_id, amount, due_date, status)
         VALUES (:tid, :sid, :fh, :amt, :due, :st)'
    )->execute([
        ':tid' => $tenantId,
        ':sid' => post_int('student_id'),
        ':fh' => post_int('fee_head_id'),
        ':amt' => (float) $_POST['amount'],
        ':due' => $_POST['due_date'],
        ':st' => 'pending',
    ]);
    redirect('fees.php?tab=invoices');
}

if (isset($_POST['record_payment'])) {
    Csrf::validate();
    $invoiceId = post_int('invoice_id');
    $amount = (float) $_POST['pay_amount'];
    $dbh->prepare(
        'INSERT INTO fee_payments (tenant_id, invoice_id, amount, payment_method) VALUES (:tid, :iid, :amt, :m)'
    )->execute([':tid' => $tenantId, ':iid' => $invoiceId, ':amt' => $amount, ':m' => $_POST['method'] ?? 'cash']);
    $sum = $dbh->prepare('SELECT SUM(amount) FROM fee_payments WHERE invoice_id = :id');
    $sum->execute([':id' => $invoiceId]);
    $paid = (float) $sum->fetchColumn();
    $inv = $dbh->prepare('SELECT amount FROM fee_invoices WHERE id = :id AND tenant_id = :tid');
    $inv->execute([':id' => $invoiceId, ':tid' => $tenantId]);
    $total = (float) $inv->fetchColumn();
    $status = $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'pending');
    $dbh->prepare('UPDATE fee_invoices SET status = :st WHERE id = :id')->execute([':st' => $status, ':id' => $invoiceId]);
    redirect('fees.php?tab=payments');
}

$tab = $_GET['tab'] ?? 'heads';
$heads = $dbh->prepare('SELECT * FROM fee_heads WHERE tenant_id = :tid ORDER BY name');
$heads->execute([':tid' => $tenantId]);
$feeHeads = $heads->fetchAll(PDO::FETCH_ASSOC);

$invoices = $dbh->prepare(
    'SELECT fi.*, s.StudentName, fh.name AS fee_name FROM fee_invoices fi
     JOIN tblstudent s ON s.ID = fi.student_id
     JOIN fee_heads fh ON fh.id = fi.fee_head_id
     WHERE fi.tenant_id = :tid ORDER BY fi.id DESC LIMIT 50'
);
$invoices->execute([':tid' => $tenantId]);
$invoiceList = $invoices->fetchAll(PDO::FETCH_ASSOC);

$students = $dbh->prepare('SELECT ID, StudentName, StuID FROM tblstudent WHERE tenant_id = :tid ORDER BY StudentName');
$students->execute([':tid' => $tenantId]);
$studentList = $students->fetchAll(PDO::FETCH_ASSOC);

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3 class="page-title">Fee management</h3>
    <ul class="nav nav-tabs mb-3">
      <li class="nav-item"><a class="nav-link <?= $tab === 'heads' ? 'active' : '' ?>" href="?tab=heads">Fee heads</a></li>
      <li class="nav-item"><a class="nav-link <?= $tab === 'invoices' ? 'active' : '' ?>" href="?tab=invoices">Invoices</a></li>
    </ul>
    <?php if ($tab === 'heads'): ?>
    <div class="row">
      <div class="col-md-4">
        <form method="post" class="card p-3">
          <?= Csrf::field() ?>
          <h5>Add fee head</h5>
          <input name="name" class="form-control mb-2" placeholder="Tuition" required>
          <input name="amount" type="number" step="0.01" class="form-control mb-2" placeholder="Amount" required>
          <label><input type="checkbox" name="is_recurring"> Recurring</label>
          <button name="add_fee_head" class="btn btn-success btn-block mt-2">Add</button>
        </form>
      </div>
      <div class="col-md-8">
        <table class="table"><thead><tr><th>Name</th><th>Amount</th><th>Recurring</th></tr></thead>
        <tbody><?php foreach ($feeHeads as $h): ?>
          <tr><td><?= e($h['name']) ?></td><td><?= number_format((float)$h['amount'], 2) ?></td><td><?= $h['is_recurring'] ? 'Yes' : 'No' ?></td></tr>
        <?php endforeach; ?></tbody></table>
      </div>
    </div>
    <?php else: ?>
    <form method="post" class="card p-3 mb-3">
      <?= Csrf::field() ?>
      <h5>Create invoice</h5>
      <div class="form-row">
        <select name="student_id" class="form-control col-md-3" required>
          <option value="">Student</option>
          <?php foreach ($studentList as $s): ?><option value="<?= (int)$s['ID'] ?>"><?= e($s['StudentName']) ?></option><?php endforeach; ?>
        </select>
        <select name="fee_head_id" class="form-control col-md-3" required>
          <?php foreach ($feeHeads as $h): ?><option value="<?= (int)$h['id'] ?>"><?= e($h['name']) ?></option><?php endforeach; ?>
        </select>
        <input name="amount" type="number" step="0.01" class="form-control col-md-2" placeholder="Amount" required>
        <input name="due_date" type="date" class="form-control col-md-2" required>
        <button name="create_invoice" class="btn btn-primary col-md-2">Create</button>
      </div>
    </form>
    <table class="table table-bordered">
      <thead><tr><th>Student</th><th>Fee</th><th>Amount</th><th>Due</th><th>Status</th><th>Pay</th></tr></thead>
      <tbody><?php foreach ($invoiceList as $inv): ?>
        <tr>
          <td><?= e($inv['StudentName']) ?></td>
          <td><?= e($inv['fee_name']) ?></td>
          <td><?= number_format((float)$inv['amount'], 2) ?></td>
          <td><?= e($inv['due_date']) ?></td>
          <td><?= e($inv['status']) ?></td>
          <td>
            <?php if ($inv['status'] !== 'paid'): ?>
            <form method="post" class="form-inline">
              <?= Csrf::field() ?>
              <input type="hidden" name="invoice_id" value="<?= (int)$inv['id'] ?>">
              <input name="pay_amount" type="number" step="0.01" class="form-control form-control-sm" style="width:90px" value="<?= e($inv['amount']) ?>">
              <button name="record_payment" class="btn btn-sm btn-success ml-1">Pay</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table>
    <?php endif; ?>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>
