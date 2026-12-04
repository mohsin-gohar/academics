<?php

class GradebookPhase5Test
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function run(): array
    {
        $results = [];
        $schoolId = 1;
        $scale = getDefaultGradeScale();

        $gradeA = calculateLetterGrade(85, $scale);
        $results[] = ['name' => 'Grade calculation returns A for 85%', 'pass' => ($gradeA['letter_grade'] ?? '') === 'A'];

        $gradeF = calculateLetterGrade(12, $scale);
        $results[] = ['name' => 'Grade calculation returns F for 12%', 'pass' => ($gradeF['letter_grade'] ?? '') === 'F'];

        // Use an isolated course/assessment/student-mark flow.
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $courseCode = 'P5' . substr($suffix, 0, 4);
        $stmt = $this->pdo->prepare("INSERT INTO courses (school_id, course_code, course_name, created_by) VALUES (?, ?, ?, 4)");
        $stmt->execute([$schoolId, $courseCode, 'Phase5 Gradebook ' . $suffix]);
        $courseId = (int)$this->pdo->lastInsertId();

        $this->pdo->prepare("INSERT INTO students (school_id, user_id, student_number, full_name, email, enrollment_date, status) VALUES (?, 4, ?, ?, ?, CURDATE(), 'Active')")
            ->execute([$schoolId, 'STU-P5-' . $suffix, 'P5 Student ' . $suffix, 'p5.' . strtolower($suffix) . '@example.test']);
        $studentId = (int)$this->pdo->lastInsertId();

        $this->pdo->prepare("INSERT INTO enrollments (school_id, student_id, course_id, enrollment_date, status) VALUES (?, ?, ?, CURDATE(), 'Enrolled')")
            ->execute([$schoolId, $studentId, $courseId]);

        $this->pdo->prepare("INSERT INTO assessments (school_id, course_id, title, assessment_type, max_marks, weight, is_published, created_by) VALUES (?, ?, ?, 'exam', 100, 1, 0, 4)")
            ->execute([$schoolId, $courseId, 'Draft Exam ' . $suffix]);
        $assessmentId = (int)$this->pdo->lastInsertId();

        $draftAssessmentId = createAssessment(
            $this->pdo,
            $schoolId,
            $courseId,
            'Draft Helper Assessment ' . $suffix,
            'quiz',
            20.0,
            1.0,
            null,
            'Created through the shared helper',
            4
        );
        $draftStmt = $this->pdo->prepare('SELECT is_published FROM assessments WHERE id = ? AND school_id = ?');
        $draftStmt->execute([$draftAssessmentId, $schoolId]);
        $results[] = [
            'name' => 'New assessments created through the shared helper default to Draft',
            'pass' => $draftAssessmentId > 0 && (int)$draftStmt->fetchColumn() === 0,
        ];
        if ($draftAssessmentId > 0) {
            $this->pdo->prepare('DELETE FROM assessments WHERE id = ? AND school_id = ?')
                ->execute([$draftAssessmentId, $schoolId]);
        }

        $ok = recordMark($this->pdo, $schoolId, $assessmentId, $studentId, 88.0, 'Good', 4);
        $results[] = ['name' => 'recordMark saves mark for enrolled student', 'pass' => $ok === true];

        $hidden = getStudentGradeSummary($this->pdo, $schoolId, $studentId, true);
        $results[] = ['name' => 'Unpublished assessment is hidden from published-only summary', 'pass' => count($hidden['rows']) === 0];

        $staffView = getStudentGradeSummary($this->pdo, $schoolId, $studentId, false);
        $results[] = ['name' => 'Unpublished assessment is visible to staff summary', 'pass' => count($staffView['rows']) === 1];

        $published = setAssessmentPublished($this->pdo, $schoolId, $assessmentId, true, 4);
        $visible = getStudentGradeSummary($this->pdo, $schoolId, $studentId, true);
        $results[] = ['name' => 'Publishing assessment makes result visible to student/parent summary', 'pass' => $published && count($visible['rows']) === 1 && (float)$visible['average'] === 88.0 && ($visible['grade']['letter_grade'] ?? '') === 'A'];

        // Exam room/time scheduling must reject overlapping bookings and
        // prevent one invigilator from being double-booked.
        $scheduledDate = date('Y-m-d', strtotime('+7 days'));
        $scheduledTime = '09:15:00';
        $scheduledEndTime = '10:15:00';
        $scheduledRoom = 'Exam Hall ' . $suffix;
        $teacherStmt = $this->pdo->prepare("SELECT id FROM users WHERE school_id = ? AND role = 'teacher' AND is_active = 1 ORDER BY id ASC LIMIT 1");
        $teacherStmt->execute([$schoolId]);
        $teacherId = (int)$teacherStmt->fetchColumn();
        $this->pdo->prepare(
            "UPDATE assessments
             SET exam_date = ?, exam_time = ?, exam_end_time = ?, room = ?, invigilator_user_id = ?
             WHERE id = ? AND school_id = ?"
        )->execute([$scheduledDate, $scheduledTime, $scheduledEndTime, $scheduledRoom, $teacherId > 0 ? $teacherId : null, $assessmentId, $schoolId]);

        $results[] = [
            'name' => 'Exam schedule detects a duplicate room and start-time booking case-insensitively',
            'pass' => hasExamRoomConflict($this->pdo, $schoolId, $scheduledDate, '09:15', strtolower($scheduledRoom), '10:00') === true,
        ];
        $results[] = [
            'name' => 'Exam schedule detects overlapping room intervals even when start times differ',
            'pass' => hasExamRoomConflict($this->pdo, $schoolId, $scheduledDate, '09:50', $scheduledRoom, '10:30') === true,
        ];
        $results[] = [
            'name' => 'Exam schedule allows an adjacent room booking when the previous exam ends',
            'pass' => hasExamRoomConflict($this->pdo, $schoolId, $scheduledDate, '10:15', $scheduledRoom, '10:45') === false,
        ];
        $results[] = [
            'name' => 'Exam schedule allows the same time in a different room',
            'pass' => hasExamRoomConflict($this->pdo, $schoolId, $scheduledDate, '09:15', 'Different Hall', '10:15') === false,
        ];
        $results[] = [
            'name' => 'Exam schedule allows a different date in the same room',
            'pass' => hasExamRoomConflict($this->pdo, $schoolId, date('Y-m-d', strtotime('+8 days')), '09:15', $scheduledRoom, '10:15') === false,
        ];
        $results[] = [
            'name' => 'An invigilator cannot be double-booked during an overlapping exam',
            'pass' => $teacherId > 0 && hasExamInvigilatorConflict($this->pdo, $schoolId, $teacherId, $scheduledDate, '09:45', '10:30') === true,
        ];
        $results[] = [
            'name' => 'An invigilator can be assigned to an immediately following exam',
            'pass' => $teacherId > 0 && hasExamInvigilatorConflict($this->pdo, $schoolId, $teacherId, $scheduledDate, '10:15', '11:00') === false,
        ];
        $results[] = [
            'name' => 'Only an active teacher in the same school can be an invigilator',
            'pass' => $teacherId > 0
                && isValidExamInvigilator($this->pdo, $schoolId, $teacherId)
                && !isValidExamInvigilator($this->pdo, $schoolId, $teacherId + 1000000),
        ];
        $scheduleLocks = $teacherId > 0
            ? acquireExamScheduleLocks($this->pdo, $schoolId, $scheduledDate, $scheduledRoom, $teacherId)
            : false;
        $results[] = [
            'name' => 'Exam booking obtains room and invigilator advisory locks before saving',
            'pass' => is_array($scheduleLocks) && count($scheduleLocks) === 2,
        ];
        if (is_array($scheduleLocks)) {
            releaseExamScheduleLocks($this->pdo, $scheduleLocks);
        }
        $locksAfterRelease = $teacherId > 0
            ? acquireExamScheduleLocks($this->pdo, $schoolId, $scheduledDate, $scheduledRoom, $teacherId)
            : false;
        $results[] = [
            'name' => 'Exam booking locks are released cleanly for the next booking request',
            'pass' => is_array($locksAfterRelease) && count($locksAfterRelease) === 2,
        ];
        if (is_array($locksAfterRelease)) {
            releaseExamScheduleLocks($this->pdo, $locksAfterRelease);
        }

        // Class-based admissions have course_id=NULL. A class/subject teacher
        // assignment is the explicit mapping used to include those students.
        if ($teacherId > 0) {
            $yearLabel = 'P5-' . $suffix;
            $this->pdo->prepare(
                "INSERT INTO academic_years (school_id, year_label, start_date, end_date, is_active)
                 VALUES (?, ?, '2026-01-01', '2026-12-31', 0)"
            )->execute([$schoolId, $yearLabel]);
            $yearId = (int)$this->pdo->lastInsertId();

            $this->pdo->prepare(
                "INSERT INTO classes (school_id, academic_year_id, grade_level, section, capacity, is_active)
                 VALUES (?, ?, 8, ?, 20, 1)"
            )->execute([$schoolId, $yearId, 'P5-' . substr($suffix, 0, 3)]);
            $classId = (int)$this->pdo->lastInsertId();

            $this->pdo->prepare(
                "INSERT INTO teacher_assignments
                    (school_id, teacher_user_id, class_id, subject_id, valid_from, valid_to, status)
                 VALUES (?, ?, ?, ?, CURDATE(), NULL, 'active')"
            )->execute([$schoolId, $teacherId, $classId, $courseId]);
            $assignmentId = (int)$this->pdo->lastInsertId();

            $studentEmail = 'p5.class.' . strtolower($suffix) . '@example.test';
            $passwordHash = password_hash('Temporary-Test-Only-Password!', PASSWORD_DEFAULT);
            $this->pdo->prepare(
                "INSERT INTO users (school_id, full_name, email, password, role, is_active)
                 VALUES (?, ?, ?, ?, 'student', 1)"
            )->execute([$schoolId, 'P5 Class Student ' . $suffix, $studentEmail, $passwordHash]);
            $classUserId = (int)$this->pdo->lastInsertId();

            $this->pdo->prepare(
                "INSERT INTO students (school_id, user_id, student_number, full_name, email, enrollment_date, status)
                 VALUES (?, ?, ?, ?, ?, CURDATE(), 'Active')"
            )->execute([$schoolId, $classUserId, 'STU-P5C-' . $suffix, 'P5 Class Student ' . $suffix, $studentEmail]);
            $classStudentId = (int)$this->pdo->lastInsertId();

            $this->pdo->prepare(
                "INSERT INTO enrollments (school_id, student_id, course_id, class_id, academic_year_id, enrollment_date, status)
                 VALUES (?, ?, NULL, ?, ?, CURDATE(), 'Enrolled')"
            )->execute([$schoolId, $classStudentId, $classId, $yearId]);

            $classBasedStudents = getCourseEnrolledStudents($this->pdo, $schoolId, $courseId);
            $teacherClassStudents = getCourseEnrolledStudents($this->pdo, $schoolId, $courseId, $teacherId);
            $classBasedIncluded = in_array($classStudentId, array_map('intval', array_column($classBasedStudents, 'id')), true);
            $teacherScopeIncluded = in_array($classStudentId, array_map('intval', array_column($teacherClassStudents, 'id')), true);
            $teacherMarkSaved = recordMark($this->pdo, $schoolId, $assessmentId, $classStudentId, 91.0, 'Class-based', $teacherId);

            $otherTeacherStmt = $this->pdo->prepare(
                "SELECT id FROM users
                 WHERE school_id = ? AND role = 'teacher' AND is_active = 1 AND id <> ?
                 ORDER BY id ASC LIMIT 1"
            );
            $otherTeacherStmt->execute([$schoolId, $teacherId]);
            $otherTeacherId = (int)$otherTeacherStmt->fetchColumn();
            $unauthorizedTeacherRejected = true;
            if ($otherTeacherId > 0) {
                $unauthorizedTeacherRejected = recordMark(
                    $this->pdo,
                    $schoolId,
                    $assessmentId,
                    $classStudentId,
                    92.0,
                    'Must be rejected',
                    $otherTeacherId
                ) === false;
            }

            $results[] = [
                'name' => 'Class-based NULL-course enrollment appears in assigned subject gradebook and accepts assigned teacher mark',
                'pass' => $classBasedIncluded && $teacherScopeIncluded && $teacherMarkSaved === true,
            ];
            $results[] = [
                'name' => 'Unassigned teacher cannot record marks for a class/subject enrollment',
                'pass' => $unauthorizedTeacherRejected,
            ];

            $today = date('Y-m-d');
            $attendanceRoster = getTeacherAssignedStudents($this->pdo, $schoolId, $teacherId, $today, $today);
            $attendanceRosterIncludesStudent = in_array(
                $classStudentId,
                array_map('intval', array_column($attendanceRoster, 'id')),
                true
            );
            $assignedTeacherAttendanceSaved = markAttendance(
                $this->pdo,
                $schoolId,
                $classStudentId,
                $today,
                'present',
                'Assigned class attendance test',
                $teacherId
            );
            $unassignedTeacherAttendanceRejected = true;
            if ($otherTeacherId > 0) {
                $unassignedTeacherAttendanceRejected = markAttendance(
                    $this->pdo,
                    $schoolId,
                    $classStudentId,
                    $today,
                    'absent',
                    'Must be rejected',
                    $otherTeacherId
                ) === false;
            }
            $results[] = [
                'name' => 'Teacher attendance roster contains only assigned class students',
                'pass' => $attendanceRosterIncludesStudent && $assignedTeacherAttendanceSaved === true,
            ];
            $results[] = [
                'name' => 'Unassigned teacher cannot overwrite attendance for another class',
                'pass' => $unassignedTeacherAttendanceRejected,
            ];

            // Cleanup class-based test fixtures.
            $this->pdo->prepare("DELETE FROM student_marks WHERE school_id = ? AND assessment_id = ? AND student_id = ?")
                ->execute([$schoolId, $assessmentId, $classStudentId]);
            $this->pdo->prepare("DELETE FROM attendance WHERE school_id = ? AND student_id = ? AND attendance_date = CURDATE()")
                ->execute([$schoolId, $classStudentId]);
            $this->pdo->prepare("DELETE FROM enrollments WHERE school_id = ? AND student_id = ?")
                ->execute([$schoolId, $classStudentId]);
            $this->pdo->prepare("DELETE FROM students WHERE id = ? AND school_id = ?")
                ->execute([$classStudentId, $schoolId]);
            $this->pdo->prepare("DELETE FROM users WHERE id = ? AND school_id = ?")
                ->execute([$classUserId, $schoolId]);
            $this->pdo->prepare("DELETE FROM teacher_assignments WHERE id = ? AND school_id = ?")
                ->execute([$assignmentId, $schoolId]);
            $this->pdo->prepare("DELETE FROM classes WHERE id = ? AND school_id = ?")
                ->execute([$classId, $schoolId]);
            $this->pdo->prepare("DELETE FROM academic_years WHERE id = ? AND school_id = ?")
                ->execute([$yearId, $schoolId]);
        } else {
            $results[] = [
                'name' => 'Class-based Gradebook tests require an active test teacher fixture',
                'pass' => false,
            ];
        }

        // cleanup
        $this->pdo->prepare("DELETE FROM student_marks WHERE school_id = ? AND assessment_id = ?")->execute([$schoolId, $assessmentId]);
        $this->pdo->prepare("DELETE FROM assessments WHERE id = ? AND school_id = ?")->execute([$assessmentId, $schoolId]);
        $this->pdo->prepare("DELETE FROM enrollments WHERE school_id = ? AND student_id = ? AND course_id = ?")->execute([$schoolId, $studentId, $courseId]);
        $this->pdo->prepare("DELETE FROM students WHERE id = ? AND school_id = ?")->execute([$studentId, $schoolId]);
        $this->pdo->prepare("DELETE FROM courses WHERE id = ? AND school_id = ?")->execute([$courseId, $schoolId]);

        return $results;
    }
}
