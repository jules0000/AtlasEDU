<!DOCTYPE html>
<html lang="en">
  <head>
    <title>AtlasEDU</title>
    <link rel="stylesheet" href="assets/vendors/simple-line-icons/css/simple-line-icons.css">
    <link rel="stylesheet" href="assets/vendors/flag-icon-css/css/flag-icon.min.css">
    <link rel="stylesheet" href="assets/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="assets/vendors/daterangepicker/daterangepicker.css">
    <link rel="stylesheet" href="assets/vendors/chartist/chartist.min.css">
    <link rel="stylesheet" href="assets/vendors/select2/select2.min.css">
    <link rel="stylesheet" href="assets/vendors/select2-bootstrap-theme/select2-bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
      .navbar-brand-text{display:inline-flex;align-items:center;gap:.4rem;font-size:1.1rem;text-decoration:none;color:inherit}
      .atlas-brand-mark{display:inline-flex;align-items:center;justify-content:center;width:1.75rem;height:1.75rem;border-radius:6px;background:#38ce3c;color:#fff;font-size:.85rem}
    </style>
    <script src="http://js.nicedit.com/nicEdit-latest.js" type="text/javascript"></script>
    <script type="text/javascript">bkLib.onDomLoaded(nicEditors.allTextAreas);</script>
    <script type="text/javascript">
    function checkpass() {
      if (document.changepassword.newpassword.value != document.changepassword.confirmpassword.value) {
        alert('New Password and Confirm Password field does not match');
        document.changepassword.confirmpassword.focus();
        return false;
      }
      return true;
    }
    </script>
  </head>
  <body>
    <div class="container-scroller">
 <nav class="navbar default-layout-navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
        <div class="navbar-brand-wrapper d-flex align-items-center">
          <a class="navbar-brand brand-logo ml-auto text-right" href="dashboard.php">
            <?php $brandLogoClass = 'navbar-brand-text font-weight-bold text-success'; include __DIR__ . '/brand_logo.php'; ?>
          </a>
        </div>
        <?php
        global $dbh, $tenantId;
        $uid = Auth::userId();
        $stmt = $dbh->prepare('SELECT name, email FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $uid]);
        $row = $stmt->fetch(PDO::FETCH_OBJ);
        $tenant = TenantContext::get();
        ?>
        <div class="navbar-menu-wrapper d-flex align-items-center flex-grow-1">
          <h5 class="mb-0 font-weight-medium d-none d-lg-flex mx-auto">
            <?= e($row->name ?? 'Admin') ?> — <?= e($tenant['name'] ?? 'AtlasEDU') ?>
          </h5>
          <ul class="navbar-nav navbar-nav-right ml-auto">
            <li class="nav-item dropdown d-none d-xl-inline-flex user-dropdown">
              <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
                <span class="font-weight-normal"><?= e($row->name ?? '') ?></span>
              </a>
              <div class="dropdown-menu dropdown-menu-right navbar-dropdown">
                <a class="dropdown-item" href="profile.php"><i class="dropdown-item-icon icon-user text-primary"></i> My Profile</a>
                <a class="dropdown-item" href="change-password.php"><i class="dropdown-item-icon icon-energy text-primary"></i> Change Password</a>
                <a class="dropdown-item" href="billing.php"><i class="dropdown-item-icon icon-credit-card text-primary"></i> Billing</a>
                <a class="dropdown-item" href="logout.php"><i class="dropdown-item-icon icon-power text-primary"></i> Sign Out</a>
              </div>
            </li>
          </ul>
        </div>
      </nav>
