<?php

declare(strict_types=1);

/** @var string $teacherBase */
/** @var string $teacherPageTitle */
$appName = (string) env('APP_NAME', 'AtlasEDU');
$pageTitle = $teacherPageTitle ?? 'Teacher portal';
$base = $teacherBase ?? '..';

global $dbh, $tenantId;
$uid = Auth::userId();
$stmt = $dbh->prepare('SELECT name, email FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $uid]);
$teacherUser = $stmt->fetch(PDO::FETCH_OBJ);
$tenant = TenantContext::get() ?: [];
$schoolName = $tenant['name'] ?? $appName;
$primaryColor = $tenant['primary_color'] ?? '#38ce3c';
$logoPath = !empty($tenant['logo']) ? $base . '/' . ltrim((string) $tenant['logo'], '/') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — <?= e($schoolName) ?></title>
  <link rel="stylesheet" href="<?= e($base) ?>/assets/vendors/simple-line-icons/css/simple-line-icons.css">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/vendors/flag-icon-css/css/flag-icon.min.css">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/vendors/css/vendor.bundle.base.css">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/css/teacher-portal.css">
  <style>
    :root { --teacher-brand: <?= e($primaryColor) ?>; }
    .navbar-brand-text{display:inline-flex;align-items:center;gap:.5rem;font-size:1.1rem;text-decoration:none;color:inherit}
    .teacher-school-mark{display:inline-flex;align-items:center;justify-content:center;width:1.75rem;height:1.75rem;border-radius:6px;background:var(--teacher-brand);color:#fff;font-size:.85rem;font-weight:600}
    .teacher-school-logo{max-height:1.75rem;max-width:5rem;object-fit:contain}
    .teacher-badge{background:var(--teacher-brand)!important}
    .btn-outline-success{border-color:var(--teacher-brand);color:var(--teacher-brand)}
    .btn-success{background:var(--teacher-brand);border-color:var(--teacher-brand)}
  </style>
  <link rel="manifest" href="<?= e($base) ?>/manifest.json">
</head>
<body>
<div class="container-scroller">
  <nav class="navbar default-layout-navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
    <div class="navbar-brand-wrapper d-flex align-items-center">
      <a class="navbar-brand brand-logo ml-auto text-right" href="<?= e($base) ?>/teacher/dashboard.php">
        <span class="navbar-brand-text font-weight-bold">
          <?php if ($logoPath !== ''): ?>
            <img src="<?= e($logoPath) ?>" alt="" class="teacher-school-logo">
          <?php else: ?>
            <span class="teacher-school-mark" aria-hidden="true"><?= e(strtoupper(substr($schoolName, 0, 1))) ?></span>
          <?php endif; ?>
          <span><?= e($schoolName) ?></span>
        </span>
      </a>
    </div>
    <div class="navbar-menu-wrapper d-flex align-items-center flex-grow-1">
      <h5 class="mb-0 font-weight-medium d-none d-lg-flex mx-auto">
        <?= e($teacherUser->name ?? 'Teacher') ?>
      </h5>
      <ul class="navbar-nav navbar-nav-right ml-auto">
        <li class="nav-item d-none d-md-flex align-items-center mr-3">
          <span class="badge badge-success teacher-badge">Teacher</span>
        </li>
        <li class="nav-item dropdown d-none d-xl-inline-flex user-dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown">
            <span class="font-weight-normal"><?= e($teacherUser->name ?? '') ?></span>
          </a>
          <div class="dropdown-menu dropdown-menu-right navbar-dropdown">
            <a class="dropdown-item" href="<?= e($base) ?>/teacher/profile.php">
              <i class="dropdown-item-icon icon-user text-primary"></i> Profile
            </a>
            <a class="dropdown-item" href="<?= e($base) ?>/teacher/change-password.php">
              <i class="dropdown-item-icon icon-energy text-primary"></i> Change password
            </a>
            <a class="dropdown-item" href="<?= e($base) ?>/logout.php">
              <i class="dropdown-item-icon icon-power text-primary"></i> Sign out
            </a>
          </div>
        </li>
      </ul>
    </div>
  </nav>
