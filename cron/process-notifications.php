<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$count = NotificationService::processPending($dbh, 50);
echo "Processed: $count\n";
