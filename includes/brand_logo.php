<?php

declare(strict_types=1);

/** @var string $brandLogoClass */
$class = $brandLogoClass ?? 'atlas-brand-logo';
$appName = (string) env('APP_NAME', 'AtlasEDU');
?>
<span class="<?= e($class) ?>">
  <span class="atlas-brand-mark" aria-hidden="true">A</span>
  <span class="atlas-brand-name"><?= e($appName) ?></span>
</span>
