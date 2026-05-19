<?php

declare(strict_types=1);

function family_portal_status_badge(string $status): string
{
    $key = strtolower(trim($status));
    $class = match ($key) {
        'present', 'paid' => $key,
        'absent', 'overdue' => $key,
        'late', 'pending' => $key,
        'excused' => 'excused',
        default => 'excused',
    };

    return '<span class="fp-badge ' . e($class) . '">' . e($status) . '</span>';
}
