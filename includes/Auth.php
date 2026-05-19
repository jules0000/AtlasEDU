<?php

declare(strict_types=1);

class Auth
{
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_SCHOOL_ADMIN = 'school_admin';
    public const ROLE_TEACHER = 'teacher';
    public const ROLE_STUDENT = 'student';
    public const ROLE_PARENT = 'parent';

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        if ($hash === '') {
            return false;
        }
        if (password_verify($password, $hash)) {
            return true;
        }
        // Legacy MD5 migration support
        if (strlen($hash) === 32 && ctype_xdigit($hash) && md5($password) === $hash) {
            return true;
        }
        return false;
    }

    public static function upgradePasswordHash(PDO $dbh, int $userId, string $plainPassword): void
    {
        $hash = self::hashPassword($plainPassword);
        $stmt = $dbh->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => $hash, ':id' => $userId]);
    }

    public static function loginUser(array $user, ?int $tenantId = null): void
    {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['tenant_id'] = $tenantId ?? ($user['tenant_id'] !== null ? (int) $user['tenant_id'] : null);
        $_SESSION['student_id'] = $user['student_id'] ?? null;
        // Legacy compat for existing admin pages during transition
        $_SESSION['sturecmsaid'] = (int) $user['id'];
        $_SESSION['login'] = $user['email'];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        setcookie('user_login', '', time() - 3600, '/');
        setcookie('remember_token', '', time() - 3600, '/');
    }

    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function userId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user_role'] ?? null;
    }

    public static function tenantId(): ?int
    {
        return isset($_SESSION['tenant_id']) ? (int) $_SESSION['tenant_id'] : null;
    }

    public static function studentId(): ?int
    {
        return isset($_SESSION['student_id']) ? (int) $_SESSION['student_id'] : null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect(app_url('login.php'));
        }
    }

    /** @param string[] $roles */
    public static function requireRoles(array $roles): void
    {
        self::requireLogin();
        if (!in_array(self::role(), $roles, true)) {
            http_response_code(403);
            exit('Access denied.');
        }
    }

    public static function portalHome(): string
    {
        return match (self::role()) {
            self::ROLE_SUPER_ADMIN => app_url('super/index.php'),
            self::ROLE_SCHOOL_ADMIN => app_url('dashboard.php'),
            self::ROLE_TEACHER => app_url('teacher/dashboard.php'),
            self::ROLE_STUDENT, self::ROLE_PARENT => app_url('student/dashboard.php'),
            default => app_url('login.php'),
        };
    }

    /** @param string[] $roles */
    public static function requireFamilyPortal(): void
    {
        self::requireRoles([self::ROLE_STUDENT, self::ROLE_PARENT]);
    }

    public static function attempt(PDO $dbh, string $login, string $password, ?int $tenantId = null): ?array
    {
        $sql = 'SELECT u.*, t.slug AS tenant_slug, t.status AS tenant_status
                FROM users u
                LEFT JOIN tenants t ON t.id = u.tenant_id
                WHERE u.email = :login AND u.is_active = 1';
        $params = [':login' => $login];
        if ($tenantId !== null) {
            $sql .= ' AND u.tenant_id = :tenant_id';
            $params[':tenant_id'] = $tenantId;
        }
        $stmt = $dbh->prepare($sql);
        $stmt->execute($params);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $sql = 'SELECT u.*, t.slug AS tenant_slug, t.status AS tenant_status
                    FROM tblstudent s
                    INNER JOIN users u ON u.student_id = s.ID AND u.tenant_id = s.tenant_id
                    LEFT JOIN tenants t ON t.id = u.tenant_id
                    WHERE s.UserName = :login AND u.role = :student_role AND u.is_active = 1';
            $params = [':login' => $login, ':student_role' => self::ROLE_STUDENT];
            if ($tenantId !== null) {
                $sql .= ' AND u.tenant_id = :tenant_id AND s.tenant_id = :tenant_id';
                $params[':tenant_id'] = $tenantId;
            }
            $stmt = $dbh->prepare($sql);
            $stmt->execute($params);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$user || !self::verifyPassword($password, $user['password_hash'])) {
            return null;
        }
        if ($user['tenant_id'] && $user['tenant_status'] !== 'active' && $user['role'] !== self::ROLE_SUPER_ADMIN) {
            return null;
        }
        if (!password_get_info($user['password_hash'])['algo'] && self::verifyPassword($password, $user['password_hash'])) {
            self::upgradePasswordHash($dbh, (int) $user['id'], $password);
        }
        return $user;
    }
}
