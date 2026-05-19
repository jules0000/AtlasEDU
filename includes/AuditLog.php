<?php

declare(strict_types=1);

class AuditLog
{
    public static function write(PDO $dbh, string $action, ?string $entityType = null, ?int $entityId = null, ?array $meta = null): void
    {
        $stmt = $dbh->prepare(
            'INSERT INTO audit_logs (tenant_id, user_id, action, entity_type, entity_id, meta, ip_address)
             VALUES (:tenant_id, :user_id, :action, :entity_type, :entity_id, :meta, :ip)'
        );
        $stmt->execute([
            ':tenant_id' => TenantContext::id(),
            ':user_id' => Auth::userId(),
            ':action' => $action,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':meta' => $meta ? json_encode($meta) : null,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}
