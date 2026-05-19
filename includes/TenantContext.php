<?php

declare(strict_types=1);

class TenantContext
{
    private static ?array $tenant = null;

    public static function resolve(PDO $dbh): void
    {
        if (Auth::role() === Auth::ROLE_SUPER_ADMIN) {
            return;
        }
        $tenantId = Auth::tenantId();
        if ($tenantId) {
            self::loadById($dbh, $tenantId);
            return;
        }
        $slug = $_GET['tenant'] ?? $_POST['tenant'] ?? self::slugFromHost();
        if ($slug) {
            self::loadBySlug($dbh, $slug);
        }
    }

    public static function slugFromHost(): ?string
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $appUrl = parse_url((string) env('APP_URL', ''), PHP_URL_HOST);
        if ($host && $appUrl && $host !== $appUrl && str_ends_with($host, '.' . $appUrl)) {
            return explode('.', $host)[0] ?: null;
        }
        return null;
    }

    public static function loadBySlug(PDO $dbh, string $slug): void
    {
        $stmt = $dbh->prepare('SELECT * FROM tenants WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            self::$tenant = $row;
            $_SESSION['tenant_id'] = (int) $row['id'];
        }
    }

    public static function loadById(PDO $dbh, int $id): void
    {
        $stmt = $dbh->prepare('SELECT * FROM tenants WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            self::$tenant = $row;
        }
    }

    public static function id(): ?int
    {
        if (self::$tenant) {
            return (int) self::$tenant['id'];
        }
        return Auth::tenantId();
    }

    public static function get(): ?array
    {
        return self::$tenant;
    }

    public static function isResolved(): bool
    {
        return self::id() !== null || Auth::role() === Auth::ROLE_SUPER_ADMIN;
    }

    public static function requireTenant(PDO $dbh): int
    {
        self::resolve($dbh);
        $id = self::id();
        if (!$id) {
            redirect(app_url('login.php'));
        }
        PlanLimits::assertTenantActive($dbh, $id);
        return $id;
    }

    public static function sqlScope(string $alias = ''): string
    {
        $prefix = $alias !== '' ? $alias . '.' : '';
        return $prefix . 'tenant_id = :tenant_id';
    }
}
