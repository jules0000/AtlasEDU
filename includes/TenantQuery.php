<?php

declare(strict_types=1);

class TenantQuery
{
    public static function count(PDO $dbh, string $table, int $tenantId): int
    {
        $allowed = ['tblclass', 'tblstudent', 'tblnotice', 'tblpublicnotice'];
        if (!in_array($table, $allowed, true)) {
            return 0;
        }
        $stmt = $dbh->prepare("SELECT COUNT(*) FROM `$table` WHERE tenant_id = :tid");
        $stmt->execute([':tid' => $tenantId]);
        return (int) $stmt->fetchColumn();
    }
}
