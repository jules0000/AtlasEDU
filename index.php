<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (Auth::check()) {
    redirect(Auth::portalHome());
}

redirect(app_url('home.php'));
