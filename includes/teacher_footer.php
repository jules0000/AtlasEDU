<?php

declare(strict_types=1);

/** @var string $teacherBase */
$base = $teacherBase ?? '..';
?>
    <footer class="footer">
      <div class="d-sm-flex justify-content-center justify-content-sm-between">
        <span class="text-muted text-center text-sm-left d-block d-sm-inline-block">
          <?php include __DIR__ . '/copyright_notice.php'; ?>
        </span>
      </div>
    </footer>
    <script src="<?= e($base) ?>/assets/vendors/js/vendor.bundle.base.js"></script>
    <script src="<?= e($base) ?>/assets/js/off-canvas.js"></script>
  </body>
</html>
