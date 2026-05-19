<?php

declare(strict_types=1);

class PlanLimits
{
    /** @var array<string, int> */
    private static array $smsCaps = [
        'starter' => 0,
        'standard' => 500,
        'pro' => 2000,
    ];

    public static function getSubscription(PDO $dbh, int $tenantId): ?array
    {
        $stmt = $dbh->prepare(
            'SELECT ts.*, sp.code, sp.name, sp.max_students, sp.max_teachers, sp.features
             FROM tenant_subscriptions ts
             JOIN subscription_plans sp ON sp.id = ts.plan_id
             WHERE ts.tenant_id = :tid
             ORDER BY ts.id DESC LIMIT 1'
        );
        $stmt->execute([':tid' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function planCode(PDO $dbh, int $tenantId): string
    {
        $sub = self::getSubscription($dbh, $tenantId);
        return $sub['code'] ?? 'starter';
    }

    public static function getLimit(PDO $dbh, int $tenantId, string $key): int
    {
        $sub = self::getSubscription($dbh, $tenantId);
        return match ($key) {
            'students' => $sub ? (int) $sub['max_students'] : 50,
            'teachers' => $sub ? (int) $sub['max_teachers'] : 1,
            'sms_monthly' => self::$smsCaps[self::planCode($dbh, $tenantId)] ?? 0,
            default => 0,
        };
    }

    public static function assertTenantActive(PDO $dbh, int $tenantId): void
    {
        $sub = self::getSubscription($dbh, $tenantId);
        if (!$sub) {
            return;
        }
        $status = $sub['status'];
        if (in_array($status, ['active', 'trialing'], true)) {
            return;
        }
        if ($status === 'past_due') {
            $grace = (int) env('GRACE_DAYS', 3);
            $ends = strtotime($sub['current_period_end'] ?? 'now') + ($grace * 86400);
            if (time() <= $ends) {
                return;
            }
        }
        if (!self::isReadOnlyRequest()) {
            redirect(app_url('billing.php?expired=1'));
        }
    }

    private static function isReadOnlyRequest(): bool
    {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = basename($script);
        if (in_array($base, ['billing.php', 'logout.php', 'profile.php', 'change-password.php'], true)) {
            return true;
        }
        return str_contains($script, '/teacher/profile.php')
            || str_contains($script, '/teacher/change-password.php');
    }

    public static function canAddStudent(PDO $dbh, int $tenantId): bool
    {
        $max = self::getLimit($dbh, $tenantId, 'students');
        $stmt = $dbh->prepare('SELECT COUNT(*) FROM tblstudent WHERE tenant_id = :tid');
        $stmt->execute([':tid' => $tenantId]);
        return (int) $stmt->fetchColumn() < $max;
    }

    public static function countStudents(PDO $dbh, int $tenantId): int
    {
        $stmt = $dbh->prepare('SELECT COUNT(*) FROM tblstudent WHERE tenant_id = :tid');
        $stmt->execute([':tid' => $tenantId]);
        return (int) $stmt->fetchColumn();
    }

    public static function canAddTeacher(PDO $dbh, int $tenantId): bool
    {
        if (!self::hasFeature($dbh, $tenantId, 'teachers')) {
            return false;
        }
        $max = self::getLimit($dbh, $tenantId, 'teachers');
        $stmt = $dbh->prepare('SELECT COUNT(*) FROM users WHERE tenant_id = :tid AND role = :role');
        $stmt->execute([':tid' => $tenantId, ':role' => Auth::ROLE_TEACHER]);
        return (int) $stmt->fetchColumn() < $max;
    }

    public static function countTeachers(PDO $dbh, int $tenantId): int
    {
        $stmt = $dbh->prepare('SELECT COUNT(*) FROM users WHERE tenant_id = :tid AND role = :role');
        $stmt->execute([':tid' => $tenantId, ':role' => Auth::ROLE_TEACHER]);
        return (int) $stmt->fetchColumn();
    }

    public static function hasFeature(PDO $dbh, int $tenantId, string $feature): bool
    {
        $sub = self::getSubscription($dbh, $tenantId);
        if (!$sub || empty($sub['features'])) {
            return false;
        }
        $features = json_decode($sub['features'], true);
        return is_array($features) && in_array($feature, $features, true);
    }

    public static function requireFeature(PDO $dbh, int $tenantId, string $feature): void
    {
        if (!self::hasFeature($dbh, $tenantId, $feature)) {
            flash('upgrade', 'This feature requires a plan upgrade.');
            redirect(app_url('billing.php?upgrade=' . urlencode($feature)));
        }
    }

    public static function countSmsSentThisMonth(PDO $dbh, int $tenantId): int
    {
        $stmt = $dbh->prepare(
            "SELECT COUNT(*) FROM notification_queue
             WHERE tenant_id = :tid AND channel = 'sms' AND status = 'sent'
             AND sent_at >= DATE_FORMAT(NOW(), '%Y-%m-01')"
        );
        $stmt->execute([':tid' => $tenantId]);
        return (int) $stmt->fetchColumn();
    }

    public static function canSendSms(PDO $dbh, int $tenantId): bool
    {
        if (!self::hasFeature($dbh, $tenantId, 'sms')) {
            return false;
        }
        $cap = self::getLimit($dbh, $tenantId, 'sms_monthly');
        if ($cap <= 0) {
            return false;
        }
        return self::countSmsSentThisMonth($dbh, $tenantId) < $cap;
    }

    /** @return array{students: array{used:int,max:int}, teachers: array{used:int,max:int}, plan: string|null} */
    public static function usageSummary(PDO $dbh, int $tenantId): array
    {
        $sub = self::getSubscription($dbh, $tenantId);
        return [
            'plan' => $sub['name'] ?? null,
            'code' => $sub['code'] ?? null,
            'students' => [
                'used' => self::countStudents($dbh, $tenantId),
                'max' => self::getLimit($dbh, $tenantId, 'students'),
            ],
            'teachers' => [
                'used' => self::countTeachers($dbh, $tenantId),
                'max' => self::getLimit($dbh, $tenantId, 'teachers'),
            ],
        ];
    }
}
