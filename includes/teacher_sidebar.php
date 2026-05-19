<?php

declare(strict_types=1);

/** @var string $teacherBase */
global $dbh, $tenantId;
$base = $teacherBase ?? '..';
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');

$hasGrades = $tenantId && isset($dbh) && PlanLimits::hasFeature($dbh, (int) $tenantId, 'grades');
$hasHomework = $tenantId && isset($dbh) && PlanLimits::hasFeature($dbh, (int) $tenantId, 'homework');
?>
<nav class="sidebar sidebar-offcanvas" id="sidebar">
  <ul class="nav">
    <li class="nav-item">
      <a class="nav-link <?= $current === 'dashboard.php' ? 'active' : '' ?>" href="<?= e($base) ?>/teacher/dashboard.php">
        <i class="icon-home menu-icon"></i>
        <span class="menu-title">Dashboard</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'classes.php' || $current === 'roster.php' ? 'active' : '' ?>" href="<?= e($base) ?>/teacher/classes.php">
        <i class="icon-grid menu-icon"></i>
        <span class="menu-title">My classes</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'attendance.php' ? 'active' : '' ?>" href="<?= e($base) ?>/teacher/attendance.php">
        <i class="icon-calendar menu-icon"></i>
        <span class="menu-title">Attendance</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'attendance-history.php' ? 'active' : '' ?>" href="<?= e($base) ?>/teacher/attendance-history.php">
        <i class="icon-clock menu-icon"></i>
        <span class="menu-title">Attendance history</span>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'notices.php' ? 'active' : '' ?>" href="<?= e($base) ?>/teacher/notices.php">
        <i class="icon-doc menu-icon"></i>
        <span class="menu-title">Notices</span>
      </a>
    </li>
    <?php if ($hasGrades): ?>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'grades.php' ? 'active' : '' ?>" href="<?= e($base) ?>/teacher/grades.php">
        <i class="icon-badge menu-icon"></i>
        <span class="menu-title">Grades</span>
      </a>
    </li>
    <?php endif; ?>
    <?php if ($hasHomework): ?>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'homework.php' ? 'active' : '' ?>" href="<?= e($base) ?>/teacher/homework.php">
        <i class="icon-notebook menu-icon"></i>
        <span class="menu-title">Homework</span>
      </a>
    </li>
    <?php endif; ?>
    <li class="nav-item">
      <a class="nav-link <?= $current === 'profile.php' ? 'active' : '' ?>" href="<?= e($base) ?>/teacher/profile.php">
        <i class="icon-user menu-icon"></i>
        <span class="menu-title">Profile</span>
      </a>
    </li>
  </ul>
  <ul class="nav mt-3 border-top pt-3">
    <li class="nav-item">
      <a class="nav-link" href="<?= e($base) ?>/logout.php">
        <i class="icon-power menu-icon"></i>
        <span class="menu-title">Sign out</span>
      </a>
    </li>
  </ul>
</nav>
