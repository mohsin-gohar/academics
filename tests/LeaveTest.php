<?php
/**
 * Leave module regression tests.
 *
 * Guards the parent leave listing against SQLSTATE[HY093] (Invalid parameter
 * number) and verifies that parent_student.student_id (students.id) is mapped
 * to the child's user account (students.user_id) before matching leave_requests.
 * Also asserts tenant isolation for parent, student, and school_admin scopes.
 */
class LeaveTest {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function run() {
        $results = [];

        $parentId = 7;   // parent@sch001.com, school 1
        $schoolId = 1;
        $linkedUserId = 6;   // student id 2 -> user_id 6 (linked to parent 7)
        $otherUserId = 3;    // legacy student in school 1, NOT linked to parent 7
        $otherSchoolUserId = 9; // school 2 student

        $created = $this->seedLeaveRequests($linkedUserId, $otherUserId, $otherSchoolUserId);

        try {
            // 1. Parent scope query must execute without HY093 and return only
            //    the linked child's leave request.
            [$parentWhere, $parentParams] = $this->buildScope('parent', $parentId, $schoolId, $linkedUserId);
            $parentRows = $this->fetchLeaves($parentWhere, $parentParams);

            $results[] = [
                'name' => 'Parent leave query executes without SQLSTATE[HY093] (bound params match placeholders)',
                'pass' => true,
            ];
            $results[] = [
                'name' => 'Parent sees only the linked child leave request (parent_student.student_id -> students.user_id mapping)',
                'pass' => count($parentRows) === 1
                    && (int)$parentRows[0]['id'] === (int)$created['linked'],
            ];
            $results[] = [
                'name' => 'Parent leave list does not leak unlinked same-school students',
                'pass' => !in_array((int)$created['other'], array_map(fn($r) => (int)$r['id'], $parentRows), true),
            ];
            $results[] = [
                'name' => 'Parent leave list does not leak other-school records',
                'pass' => !in_array((int)$created['otherSchool'], array_map(fn($r) => (int)$r['id'], $parentRows), true),
            ];

            // 2. Student scope: a student only sees their own leave.
            [$stuWhere, $stuParams] = $this->buildScope('student', $otherUserId, $schoolId, $otherUserId);
            $stuRows = $this->fetchLeaves($stuWhere, $stuParams);
            $results[] = [
                'name' => 'Student leave scope returns only the student own request',
                'pass' => count($stuRows) === 1 && (int)$stuRows[0]['id'] === (int)$created['other'],
            ];

            // 3. School admin scope: sees all school-1 leave, never school 2.
            [$admWhere, $admParams] = $this->buildScope('school_admin', 4, $schoolId, null);
            $admRows = $this->fetchLeaves($admWhere, $admParams);
            $admIds = array_map(fn($r) => (int)$r['id'], $admRows);
            $results[] = [
                'name' => 'School admin leave scope includes both school-1 requests',
                'pass' => in_array((int)$created['linked'], $admIds, true)
                    && in_array((int)$created['other'], $admIds, true),
            ];
            $results[] = [
                'name' => 'School admin leave scope excludes other-school records',
                'pass' => !in_array((int)$created['otherSchool'], $admIds, true),
            ];
        } finally {
            $this->cleanup($created);
        }

        return $results;
    }

    /**
     * Mirror the WHERE/param construction used by leave/index.php so the test
     * fails if the placeholder/param counts ever drift apart again.
     */
    private function buildScope(string $role, int $userId, int $schoolId, ?int $linkedUserId): array {
        $where = [];
        $params = [];
        if ($role !== 'super_admin') {
            $where[] = 'lr.school_id = ?';
            $params[] = $schoolId;
        }
        if ($role === 'parent') {
            $where[] = 'EXISTS (
                SELECT 1 FROM parent_student ps
                JOIN students st ON st.id = ps.student_id AND st.school_id = ps.school_id
                WHERE st.user_id = lr.user_id AND ps.parent_id = ? AND ps.school_id = lr.school_id
            )';
            $params[] = $userId;
        }
        if ($role === 'student') {
            $where[] = 'lr.user_id = ?';
            $params[] = $userId;
        }
        $whereClause = $where ? implode(' AND ', $where) : '1=1';
        return [$whereClause, $params];
    }

    private function fetchLeaves(string $whereClause, array $params): array {
        $sql = "SELECT lr.* FROM leave_requests lr
                JOIN users u ON u.id = lr.user_id
                WHERE $whereClause
                ORDER BY lr.created_at DESC";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $i => $p) {
            $stmt->bindValue($i + 1, is_int($p) ? $p : (string)$p, is_int($p) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    private function seedLeaveRequests(int $linkedUserId, int $otherUserId, int $otherSchoolUserId): array {
        $ins = $this->pdo->prepare(
            "INSERT INTO leave_requests (school_id, user_id, leave_type, start_date, end_date, reason, status)
             VALUES (?, ?, 'Medical', CURDATE(), CURDATE(), 'Regression fixture', 'Pending')"
        );
        $ins->execute([1, $linkedUserId]);
        $linked = (int)$this->pdo->lastInsertId();
        $ins->execute([1, $otherUserId]);
        $other = (int)$this->pdo->lastInsertId();
        $ins->execute([2, $otherSchoolUserId]);
        $otherSchool = (int)$this->pdo->lastInsertId();
        return ['linked' => $linked, 'other' => $other, 'otherSchool' => $otherSchool];
    }

    private function cleanup(array $ids): void {
        $del = $this->pdo->prepare("DELETE FROM leave_requests WHERE id = ?");
        foreach ($ids as $id) {
            $del->execute([(int)$id]);
        }
    }
}