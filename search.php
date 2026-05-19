<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init_admin.php';

$pageno = max(1, (int) ($_GET['pageno'] ?? 1));
$total_pages = 1;
$searchPerformed = false;
$sdata = trim($_POST['searchdata'] ?? $_GET['searchdata'] ?? '');
$results = [];
$cnt = 1;

if (isset($_GET['delid'])) {
    $rid = (int) $_GET['delid'];
    $sql = 'DELETE FROM tblstudent WHERE ID = :rid AND tenant_id = :tid';
    $query = $dbh->prepare($sql);
    $query->bindParam(':rid', $rid, PDO::PARAM_INT);
    $query->bindParam(':tid', $tenantId, PDO::PARAM_INT);
    $query->execute();
    echo "<script>alert('Data deleted');</script>";
    echo "<script>window.location.href = 'manage-students.php'</script>";
    exit;
}

if ($sdata !== '' && (isset($_POST['search']) || isset($_GET['searchdata']))) {
    $searchPerformed = true;
    $no_of_records_per_page = 5;
    $like = $sdata . '%';

    $countStmt = $dbh->prepare(
        'SELECT COUNT(*) FROM tblstudent WHERE tenant_id = :tid AND StuID LIKE :s'
    );
    $countStmt->execute([':tid' => $tenantId, ':s' => $like]);
    $total_rows = (int) $countStmt->fetchColumn();
    $total_pages = max(1, (int) ceil($total_rows / $no_of_records_per_page));

    if ($pageno > $total_pages) {
        $pageno = $total_pages;
    }
    $offset = ($pageno - 1) * $no_of_records_per_page;

    $sql = 'SELECT tblstudent.StuID, tblstudent.ID AS sid, tblstudent.StudentName, tblstudent.StudentEmail,
                   tblstudent.DateofAdmission, tblclass.ClassName, tblclass.Section
            FROM tblstudent
            JOIN tblclass ON tblclass.ID = tblstudent.StudentClass AND tblclass.tenant_id = :tid
            WHERE tblstudent.tenant_id = :tid2 AND tblstudent.StuID LIKE :s
            ORDER BY tblstudent.StudentName
            LIMIT ' . (int) $no_of_records_per_page . ' OFFSET ' . (int) $offset;
    $query = $dbh->prepare($sql);
    $query->execute([':tid' => $tenantId, ':tid2' => $tenantId, ':s' => $like]);
    $results = $query->fetchAll(PDO::FETCH_OBJ);
}

$searchQuery = $searchPerformed ? '&searchdata=' . urlencode($sdata) : '';
?>
<?php include_once 'includes/header.php'; ?>
<div class="container-fluid page-body-wrapper">
  <?php include_once 'includes/sidebar.php'; ?>
  <div class="main-panel">
    <div class="content-wrapper">
      <div class="page-header">
        <h3 class="page-title">Search Student</h3>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
            <li class="breadcrumb-item active" aria-current="page">Search Student</li>
          </ol>
        </nav>
      </div>
      <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
          <div class="card">
            <div class="card-body">
              <form method="post">
                <div class="form-group">
                  <strong>Search Student:</strong>
                  <input id="searchdata" type="text" name="searchdata" required class="form-control"
                         placeholder="Search by Student ID" value="<?= e($sdata) ?>">
                </div>
                <button type="submit" class="btn btn-primary" name="search" id="submit">Search</button>
              </form>

              <?php if ($searchPerformed): ?>
              <h4 class="mt-4">Result against "<?= e($sdata) ?>"</h4>
              <div class="table-responsive border rounded p-1 mt-3">
                <table class="table">
                  <thead>
                    <tr>
                      <th class="font-weight-bold">S.No</th>
                      <th class="font-weight-bold">Student ID</th>
                      <th class="font-weight-bold">Student Class</th>
                      <th class="font-weight-bold">Student Name</th>
                      <th class="font-weight-bold">Student Email</th>
                      <th class="font-weight-bold">Admission Date</th>
                      <th class="font-weight-bold">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if ($results): ?>
                      <?php foreach ($results as $row): ?>
                      <tr>
                        <td><?= (int) $cnt++ ?></td>
                        <td><?= e($row->StuID) ?></td>
                        <td><?= e($row->ClassName) ?> <?= e($row->Section) ?></td>
                        <td><?= e($row->StudentName) ?></td>
                        <td><?= e($row->StudentEmail) ?></td>
                        <td><?= e($row->DateofAdmission) ?></td>
                        <td>
                          <a href="edit-student-detail.php?editid=<?= (int) $row->sid ?>"><i class="icon-eye"></i></a>
                          || <a href="manage-students.php?delid=<?= (int) $row->sid ?>"
                                 onclick="return confirm('Do you really want to delete?');"><i class="icon-trash"></i></a>
                        </td>
                      </tr>
                      <?php endforeach; ?>
                    <?php else: ?>
                      <tr><td colspan="7">No record found against this search</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
              <?php if ($total_pages > 1): ?>
              <div align="left">
                <ul class="pagination">
                  <li><a href="?pageno=1<?= $searchQuery ?>"><strong>First</strong></a></li>
                  <li class="<?= $pageno <= 1 ? 'disabled' : '' ?>">
                    <a href="<?= $pageno <= 1 ? '#' : '?pageno=' . ($pageno - 1) . $searchQuery ?>"><strong style="padding-left:10px">Prev</strong></a>
                  </li>
                  <li class="<?= $pageno >= $total_pages ? 'disabled' : '' ?>">
                    <a href="<?= $pageno >= $total_pages ? '#' : '?pageno=' . ($pageno + 1) . $searchQuery ?>"><strong style="padding-left:10px">Next</strong></a>
                  </li>
                  <li><a href="?pageno=<?= $total_pages ?><?= $searchQuery ?>"><strong style="padding-left:10px">Last</strong></a></li>
                </ul>
              </div>
              <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php include_once 'includes/footer.php'; ?>
  </div>
</div>
