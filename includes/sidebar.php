<?php

declare(strict_types=1);

global $dbh;
$sidebarTenantId = Auth::tenantId();
$pf = static function (string $feature) use ($dbh, $sidebarTenantId): bool {
    if (!$sidebarTenantId || !isset($dbh)) {
        return true;
    }
    return PlanLimits::hasFeature($dbh, (int) $sidebarTenantId, $feature);
};
?>
<nav class="sidebar sidebar-offcanvas" id="sidebar">
  <ul class="nav">
    <li class="nav-item">
      <a class="nav-link" href="dashboard.php">
        <i class="icon-home menu-icon"></i>
        <span class="menu-title">Dashboard</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" data-toggle="collapse" href="#ui-basic" aria-expanded="false">
        <i class="icon-layers menu-icon"></i>
        <span class="menu-title">Class</span>
      </a>
      <div class="collapse" id="ui-basic">
        <ul class="nav flex-column sub-menu">
          <li class="nav-item"><a class="nav-link" href="add-class.php">Add Class</a></li>
          <li class="nav-item"><a class="nav-link" href="manage-class.php">Manage Class</a></li>
        </ul>
      </div>
    </li>
    <li class="nav-item">
      <a class="nav-link" data-toggle="collapse" href="#ui-basic1">
        <i class="icon-people menu-icon"></i>
        <span class="menu-title">Students</span>
      </a>
      <div class="collapse" id="ui-basic1">
        <ul class="nav flex-column sub-menu">
          <li class="nav-item"><a class="nav-link" href="add-students.php">Add Students</a></li>
          <li class="nav-item"><a class="nav-link" href="manage-students.php">Manage Students</a></li>
          <li class="nav-item"><a class="nav-link" href="import-students.php">Import CSV<?= $pf('bulk_import') ? '' : ' <small>(25)</small>' ?></a></li>
        </ul>
      </div>
    </li>
    <?php if ($pf('teachers')): ?>
    <li class="nav-item">
      <a class="nav-link" href="invite-teachers.php">
        <i class="icon-user-follow menu-icon"></i>
        <span class="menu-title">Teachers</span>
      </a>
    </li>
    <?php endif; ?>
    <li class="nav-item">
      <a class="nav-link" data-toggle="collapse" href="#auth">
        <i class="icon-doc menu-icon"></i>
        <span class="menu-title">Notice</span>
      </a>
      <div class="collapse" id="auth">
        <ul class="nav flex-column sub-menu">
          <li class="nav-item"><a class="nav-link" href="add-notice.php">Add Notice</a></li>
          <li class="nav-item"><a class="nav-link" href="manage-notice.php">Manage Notice</a></li>
        </ul>
      </div>
    </li>
    <li class="nav-item">
      <a class="nav-link" data-toggle="collapse" href="#auth1">
        <i class="icon-doc menu-icon"></i>
        <span class="menu-title">Public Notice</span>
      </a>
      <div class="collapse" id="auth1">
        <ul class="nav flex-column sub-menu">
          <li class="nav-item"><a class="nav-link" href="add-public-notice.php">Add Public Notice</a></li>
          <li class="nav-item"><a class="nav-link" href="manage-public-notice.php">Manage Public Notice</a></li>
        </ul>
      </div>
    </li>
    <?php if ($pf('cms')): ?>
    <li class="nav-item">
      <a class="nav-link" data-toggle="collapse" href="#auth2">
        <i class="icon-docs menu-icon"></i>
        <span class="menu-title">Pages</span>
      </a>
      <div class="collapse" id="auth2">
        <ul class="nav flex-column sub-menu">
          <li class="nav-item"><a class="nav-link" href="about-us.php">About Us</a></li>
          <li class="nav-item"><a class="nav-link" href="contact-us.php">Contact Us</a></li>
        </ul>
      </div>
    </li>
    <?php endif; ?>
    <?php if ($pf('attendance')): ?>
    <li class="nav-item">
      <a class="nav-link" href="attendance.php">
        <i class="icon-calendar menu-icon"></i>
        <span class="menu-title">Attendance</span>
      </a>
    </li>
    <?php endif; ?>
    <?php if ($pf('fees')): ?>
    <li class="nav-item">
      <a class="nav-link" href="fees.php">
        <i class="icon-wallet menu-icon"></i>
        <span class="menu-title">Fees</span>
      </a>
    </li>
    <?php endif; ?>
    <?php if ($pf('grades')): ?>
    <li class="nav-item">
      <a class="nav-link" href="grades.php">
        <i class="icon-badge menu-icon"></i>
        <span class="menu-title">Grades</span>
      </a>
    </li>
    <?php endif; ?>
    <?php if ($pf('pdf_reports')): ?>
    <li class="nav-item">
      <a class="nav-link" href="report-card.php">
        <i class="icon-printer menu-icon"></i>
        <span class="menu-title">Report card</span>
      </a>
    </li>
    <?php elseif ($pf('grades')): ?>
    <li class="nav-item">
      <a class="nav-link text-muted" href="billing.php?upgrade=pdf_reports" title="Standard plan">
        <i class="icon-printer menu-icon"></i>
        <span class="menu-title">Report card <small>(Std+)</small></span>
      </a>
    </li>
    <?php endif; ?>
    <?php if ($pf('reports')): ?>
    <li class="nav-item">
      <a class="nav-link" href="between-dates-reports.php">
        <i class="icon-flag menu-icon"></i>
        <span class="menu-title">Reports</span>
      </a>
    </li>
    <?php endif; ?>
    <?php if ($pf('export')): ?>
    <li class="nav-item">
      <a class="nav-link" href="export.php">
        <i class="icon-cloud-download menu-icon"></i>
        <span class="menu-title">Export</span>
      </a>
    </li>
    <?php endif; ?>
    <li class="nav-item">
      <a class="nav-link" href="search.php">
        <i class="icon-magnifier menu-icon"></i>
        <span class="menu-title">Search</span>
      </a>
    </li>
  </ul>
  <ul class="nav mt-3 border-top pt-3">
    <li class="nav-item">
      <a class="nav-link" href="billing.php">
        <i class="icon-credit-card menu-icon"></i>
        <span class="menu-title">Billing</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link" href="onboarding.php">
        <i class="icon-settings menu-icon"></i>
        <span class="menu-title">Setup</span>
      </a>
    </li>
    <?php if ($pf('multi_campus')): ?>
    <li class="nav-item">
      <a class="nav-link" href="campuses.php">
        <i class="icon-location-pin menu-icon"></i>
        <span class="menu-title">Campuses</span>
      </a>
    </li>
    <?php else: ?>
    <li class="nav-item">
      <a class="nav-link text-muted" href="billing.php?upgrade=multi_campus" title="Pro plan">
        <i class="icon-location-pin menu-icon"></i>
        <span class="menu-title">Campuses <small>(Pro)</small></span>
      </a>
    </li>
    <?php endif; ?>
    <?php if ($pf('api')): ?>
    <li class="nav-item">
      <a class="nav-link" href="api-keys.php">
        <i class="icon-key menu-icon"></i>
        <span class="menu-title">API Keys</span>
      </a>
    </li>
    <?php else: ?>
    <li class="nav-item">
      <a class="nav-link text-muted" href="billing.php?upgrade=api" title="Pro plan">
        <i class="icon-key menu-icon"></i>
        <span class="menu-title">API Keys <small>(Pro)</small></span>
      </a>
    </li>
    <?php endif; ?>
  </ul>
</nav>
