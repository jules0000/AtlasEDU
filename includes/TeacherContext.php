<?php

declare(strict_types=1);

/**
 * Teacher-scoped queries and access checks (assigned classes only).
 */
class TeacherContext
{
    /** @return list<array<string, mixed>> */
    public static function assignedClasses(PDO $dbh, int $tenantId, int $userId): array
    {
        $stmt = $dbh->prepare(
            'SELECT c.ID, c.ClassName, c.Section, tc.subject_id, sub.name AS subject_name
             FROM teacher_classes tc
             JOIN tblclass c ON c.ID = tc.class_id AND c.tenant_id = tc.tenant_id
             LEFT JOIN subjects sub ON sub.id = tc.subject_id AND sub.tenant_id = tc.tenant_id
             WHERE tc.tenant_id = :tid AND tc.user_id = :uid
             ORDER BY c.ClassName, c.Section'
        );
        $stmt->execute([':tid' => $tenantId, ':uid' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<int> */
    public static function assignedClassIds(PDO $dbh, int $tenantId, int $userId): array
    {
        return array_map(
            static fn (array $row): int => (int) $row['ID'],
            self::assignedClasses($dbh, $tenantId, $userId)
        );
    }

    public static function canAccessClass(PDO $dbh, int $tenantId, int $userId, int $classId): bool
    {
        if ($classId <= 0) {
            return false;
        }

        return in_array($classId, self::assignedClassIds($dbh, $tenantId, $userId), true);
    }

    public static function assertClassAccess(PDO $dbh, int $tenantId, int $userId, int $classId): void
    {
        if (!self::canAccessClass($dbh, $tenantId, $userId, $classId)) {
            flash('error', 'You do not have access to that class.');
            redirect('dashboard.php');
        }
    }

    /**
     * @return array{
     *   class_count: int,
     *   student_count: int,
     *   marked_today: int,
     *   total_students_today: int,
     *   attendance_pct: int,
     *   unmarked_class_count: int,
     *   notice_count: int
     * }
     */
    public static function dashboardStats(PDO $dbh, int $tenantId, int $userId): array
    {
        $classes = self::assignedClasses($dbh, $tenantId, $userId);
        $classIds = array_map(static fn (array $c): int => (int) $c['ID'], $classes);
        $classCount = count($classes);
        $today = date('Y-m-d');

        $studentCount = 0;
        $markedToday = 0;
        $unmarkedClassCount = 0;

        if ($classCount > 0) {
            $placeholders = implode(',', array_fill(0, $classCount, '?'));
            $stuStmt = $dbh->prepare(
                "SELECT COUNT(*) FROM tblstudent WHERE tenant_id = ? AND StudentClass IN ($placeholders)"
            );
            $stuStmt->execute(array_merge([$tenantId], $classIds));
            $studentCount = (int) $stuStmt->fetchColumn();

            $markStmt = $dbh->prepare(
                "SELECT COUNT(DISTINCT student_id) FROM attendance_records
                 WHERE tenant_id = ? AND attendance_date = ? AND class_id IN ($placeholders)"
            );
            $markStmt->execute(array_merge([$tenantId, $today], $classIds));
            $markedToday = (int) $markStmt->fetchColumn();

            foreach ($classIds as $cid) {
                $cntStmt = $dbh->prepare(
                    'SELECT COUNT(*) FROM tblstudent WHERE tenant_id = :tid AND StudentClass = :cid'
                );
                $cntStmt->execute([':tid' => $tenantId, ':cid' => $cid]);
                $classStudents = (int) $cntStmt->fetchColumn();
                if ($classStudents === 0) {
                    continue;
                }
                $doneStmt = $dbh->prepare(
                    'SELECT COUNT(DISTINCT student_id) FROM attendance_records
                     WHERE tenant_id = :tid AND class_id = :cid AND attendance_date = :dt'
                );
                $doneStmt->execute([':tid' => $tenantId, ':cid' => $cid, ':dt' => $today]);
                $done = (int) $doneStmt->fetchColumn();
                if ($done < $classStudents) {
                    $unmarkedClassCount++;
                }
            }
        }

        $noticeStmt = $dbh->prepare(
            'SELECT COUNT(*) FROM tblnotice n
             INNER JOIN teacher_classes tc ON tc.class_id = n.ClassId AND tc.tenant_id = n.tenant_id
             WHERE n.tenant_id = :tid AND tc.user_id = :uid'
        );
        $noticeStmt->execute([':tid' => $tenantId, ':uid' => $userId]);
        $noticeCount = (int) $noticeStmt->fetchColumn();

        $totalToday = $studentCount;
        $attendancePct = $totalToday > 0 ? (int) round(($markedToday / $totalToday) * 100) : 0;

        return [
            'class_count' => $classCount,
            'student_count' => $studentCount,
            'marked_today' => $markedToday,
            'total_students_today' => $totalToday,
            'attendance_pct' => $attendancePct,
            'unmarked_class_count' => $unmarkedClassCount,
            'notice_count' => $noticeCount,
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function noticesForTeacher(PDO $dbh, int $tenantId, int $userId, int $limit = 20): array
    {
        $classIds = self::assignedClassIds($dbh, $tenantId, $userId);
        if ($classIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($classIds), '?'));
        $stmt = $dbh->prepare(
            "SELECT NoticeTitle, NoticeMsg, CreationDate, ClassId
             FROM tblnotice
             WHERE tenant_id = ? AND ClassId IN ($placeholders)
             ORDER BY ID DESC
             LIMIT " . (int) $limit
        );
        $stmt->execute(array_merge([$tenantId], $classIds));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
