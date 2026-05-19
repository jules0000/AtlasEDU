<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

$hasBulk = PlanLimits::hasFeature($dbh, $tenantId, 'bulk_import');
$starterLimit = 25;
$message = '';
$imported = 0;

if (isset($_POST['import_csv'])) {
    Csrf::validate();
    $file = $_FILES['csv']['tmp_name'] ?? '';
    if (!is_uploaded_file($file)) {
        $message = 'Please upload a CSV file.';
    } else {
        $handle = fopen($file, 'r');
        if (!$handle) {
            $message = 'Could not read file.';
        } else {
            $header = fgetcsv($handle);
            $rowNum = 0;
            while (($row = fgetcsv($handle)) !== false) {
                if (!$hasBulk && $rowNum >= $starterLimit) {
                    $message = "Starter plan: imported up to {$starterLimit} rows. Upgrade for unlimited bulk import.";
                    break;
                }
                if (!PlanLimits::canAddStudent($dbh, $tenantId)) {
                    $message = 'Student limit reached.';
                    break;
                }
                $name = trim($row[0] ?? '');
                $stuid = trim($row[1] ?? '');
                $classId = (int) ($row[2] ?? 0);
                $email = trim($row[3] ?? '');
                if ($name === '' || $stuid === '') {
                    continue;
                }
                $check = $dbh->prepare('SELECT ID FROM tblstudent WHERE tenant_id = :tid AND StuID = :sid');
                $check->execute([':tid' => $tenantId, ':sid' => $stuid]);
                if ($check->fetch()) {
                    continue;
                }
                $uname = strtolower(preg_replace('/[^a-z0-9]/', '', $stuid)) ?: 'stu' . bin2hex(random_bytes(3));
                $pass = Auth::hashPassword(bin2hex(random_bytes(4)));
                $dbh->prepare(
                    'INSERT INTO tblstudent (tenant_id, StudentName, StuID, StudentClass, StudentEmail, UserName, Password)
                     VALUES (:tid, :n, :sid, :cls, :em, :un, :pw)'
                )->execute([
                    ':tid' => $tenantId,
                    ':n' => $name,
                    ':sid' => $stuid,
                    ':cls' => $classId ?: null,
                    ':em' => $email ?: null,
                    ':un' => $uname,
                    ':pw' => $pass,
                ]);
                $newStudentId = (int) $dbh->lastInsertId();
                $studentUserEmail = $email !== '' ? $email : ($uname . '@student.local');
                $dbh->prepare(
                    'INSERT INTO users (tenant_id, email, password_hash, name, role, student_id, is_active, email_verified_at)
                     VALUES (:tid, :email, :hash, :name, :role, :sid, 1, NOW())'
                )->execute([
                    ':tid' => $tenantId,
                    ':email' => $studentUserEmail,
                    ':hash' => $pass,
                    ':name' => $name,
                    ':role' => Auth::ROLE_STUDENT,
                    ':sid' => $newStudentId,
                ]);
                $familyUserId = (int) $dbh->lastInsertId();
                $dbh->prepare('UPDATE tblstudent SET user_id = :uid WHERE ID = :sid AND tenant_id = :tid')
                    ->execute([':uid' => $familyUserId, ':sid' => $newStudentId, ':tid' => $tenantId]);
                $imported++;
                $rowNum++;
            }
            fclose($handle);
            if ($imported > 0 && $message === '') {
                $message = "Imported {$imported} student(s).";
            }
        }
    }
}

$classes = $dbh->prepare('SELECT ID, ClassName, Section FROM tblclass WHERE tenant_id = :tid');
$classes->execute([':tid' => $tenantId]);
$classList = $classes->fetchAll(PDO::FETCH_ASSOC);

include_once 'includes/header.php';
?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel"><div class="content-wrapper">
    <h3 class="page-title">Import students</h3>
    <?php if (!$hasBulk): ?>
    <div class="alert alert-info">Starter includes up to <?= $starterLimit ?> rows per import. <a href="billing.php?upgrade=bulk_import">Upgrade to Standard</a> for unlimited bulk import.</div>
    <?php endif; ?>
    <?php if ($message): ?><div class="alert alert-<?= $imported ? 'success' : 'warning' ?>"><?= e($message) ?></div><?php endif; ?>
    <div class="card p-4" style="max-width:640px">
      <h5>CSV format</h5>
      <p class="small text-muted">Columns: <code>StudentName, StuID, ClassID, StudentEmail</code> (header row optional)</p>
      <p class="small">Class IDs: <?php foreach ($classList as $c): ?><span class="badge badge-light"><?= (int)$c['ID'] ?>=<?= e($c['ClassName']) ?></span> <?php endforeach; ?></p>
      <form method="post" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <input type="file" name="csv" accept=".csv,text/csv" class="form-control mb-3" required>
        <button name="import_csv" class="btn btn-success">Import</button>
        <a href="data:text/csv;charset=utf-8,StudentName%2CStuID%2CClassID%2CStudentEmail%0AJane%20Doe%2CSTU001%2C1%2Cparent%40example.com" download="students-template.csv" class="btn btn-link">Download template</a>
      </form>
    </div>
  </div></div>
  <?php include_once 'includes/footer.php'; ?>
</div>

