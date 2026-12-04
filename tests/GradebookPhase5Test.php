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

        $ok = recordMark($this->pdo, $schoolId, $assessmentId, $studentId, 88.0, 'Good', 4);
        $results[] = ['name' => 'recordMark saves mark for enrolled student', 'pass' => $ok === true];

        $hidden = getStudentGradeSummary($this->pdo, $schoolId, $studentId, true);
        $results[] = ['name' => 'Unpublished assessment is hidden from published-only summary', 'pass' => count($hidden['rows']) === 0];

        $staffView = getStudentGradeSummary($this->pdo, $schoolId, $studentId, false);
        $results[] = ['name' => 'Unpublished assessment is visible to staff summary', 'pass' => count($staffView['rows']) === 1];

        $published = setAssessmentPublished($this->pdo, $schoolId, $assessmentId, true, 4);
        $visible = getStudentGradeSummary($this->pdo, $schoolId, $studentId, true);
        $results[] = ['name' => 'Publishing assessment makes result visible to student/parent summary', 'pass' => $published && count($visible['rows']) === 1 && (float)$visible['average'] === 88.0 && ($visible['grade']['letter_grade'] ?? '') === 'A'];

        // cleanup
        $this->pdo->prepare("DELETE FROM student_marks WHERE school_id = ? AND assessment_id = ?")->execute([$schoolId, $assessmentId]);
        $this->pdo->prepare("DELETE FROM assessments WHERE id = ? AND school_id = ?")->execute([$assessmentId, $schoolId]);
        $this->pdo->prepare("DELETE FROM enrollments WHERE school_id = ? AND student_id = ? AND course_id = ?")->execute([$schoolId, $studentId, $courseId]);
        $this->pdo->prepare("DELETE FROM students WHERE id = ? AND school_id = ?")->execute([$studentId, $schoolId]);
        $this->pdo->prepare("DELETE FROM courses WHERE id = ? AND school_id = ?")->execute([$courseId, $schoolId]);

        return $results;
    }
}
