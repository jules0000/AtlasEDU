<?php

declare(strict_types=1);

/**
 * Shared student / parent (family) portal — one login per student record;
 * parents use the same credentials created when the student is added.
 */
class FamilyPortal
{
    /** @return list<array<string, mixed>> */
    public static function linkedStudents(
        PDO $dbh,
        int $tenantId,
        ?string $role,
        int $userId,
        ?int $sessionStudentId
    ): array {
        if ($role === Auth::ROLE_STUDENT) {
            $studentId = $sessionStudentId;
            if (!$studentId) {
                $stmt = $dbh->prepare('SELECT student_id FROM users WHERE id = :id');
                $stmt->execute([':id' => $userId]);
                $studentId = (int) $stmt->fetchColumn();
            }
            if ($studentId <= 0) {
                return [];
            }
            $stmt = $dbh->prepare(
                'SELECT ID, StudentName, StuID, StudentClass
                 FROM tblstudent WHERE ID = :id AND tenant_id = :tid'
            );
            $stmt->execute([':id' => $studentId, ':tid' => $tenantId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row ? [$row] : [];
        }

        if ($role === Auth::ROLE_PARENT) {
            $stmt = $dbh->prepare(
                'SELECT s.ID, s.StudentName, s.StuID, s.StudentClass
                 FROM parent_students ps
                 JOIN tblstudent s ON s.ID = ps.student_id AND s.tenant_id = ps.tenant_id
                 WHERE ps.parent_user_id = :uid AND ps.tenant_id = :tid
                 ORDER BY s.StudentName'
            );
            $stmt->execute([':uid' => $userId, ':tid' => $tenantId]);

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        return [];
    }

    public static function resolveSelectedStudentId(array $linked, int $requested): int
    {
        if ($requested > 0) {
            foreach ($linked as $row) {
                if ((int) $row['ID'] === $requested) {
                    return $requested;
                }
            }
        }

        return (int) ($linked[0]['ID'] ?? 0);
    }
}
