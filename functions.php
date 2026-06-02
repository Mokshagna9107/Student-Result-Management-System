<?php

define('PASS_MARK', 35);
define('DEPARTMENTS', array('CSE', 'ECE', 'EEE', 'Civil', 'Mechanical'));

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header('Location: ' . $path);
    exit;
}

function set_flash($message, $type = 'success')
{
    $_SESSION['flash'] = array(
        'message' => $message,
        'type' => $type,
    );
}

function get_flash()
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf()
{
    $submitted = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    return hash_equals(csrf_token(), $submitted);
}

function grade_from_percentage($percentage)
{
    if ($percentage >= 80) {
        return 'A';
    }

    if ($percentage >= 70) {
        return 'B';
    }

    if ($percentage >= 60) {
        return 'C';
    }

    if ($percentage >= 50) {
        return 'D';
    }

    return 'F';
}

function roll_number_exists($pdo, $rollNumber, $excludeId = 0)
{
    $sql = 'SELECT COUNT(*) FROM students WHERE roll_number = ?';
    $params = array($rollNumber);

    if ((int) $excludeId > 0) {
        $sql .= ' AND id <> ?';
        $params[] = (int) $excludeId;
    }

    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return (int) $statement->fetchColumn() > 0;
}

function subject_code_exists($pdo, $subjectCode, $excludeId = 0)
{
    $sql = 'SELECT COUNT(*) FROM subjects WHERE subject_code = ?';
    $params = array($subjectCode);

    if ((int) $excludeId > 0) {
        $sql .= ' AND id <> ?';
        $params[] = (int) $excludeId;
    }

    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return (int) $statement->fetchColumn() > 0;
}

function calculate_student_result($pdo, $studentId)
{
    $studentStatement = $pdo->prepare('SELECT * FROM students WHERE id = ?');
    $studentStatement->execute(array((int) $studentId));
    $student = $studentStatement->fetch();

    if (!$student) {
        return null;
    }

    $subjects = $pdo
        ->query('SELECT * FROM subjects ORDER BY subject_code ASC, subject_name ASC')
        ->fetchAll();

    $markStatement = $pdo->prepare('SELECT subject_id, marks_obtained FROM marks WHERE student_id = ?');
    $markStatement->execute(array((int) $studentId));
    $markRows = $markStatement->fetchAll();
    $marksBySubject = array();

    foreach ($markRows as $markRow) {
        $marksBySubject[(int) $markRow['subject_id']] = (float) $markRow['marks_obtained'];
    }

    $subjectResults = array();
    $totalObtained = 0.0;
    $totalMaximum = 0.0;
    $hasFailingSubject = false;
    $missingMarks = 0;

    foreach ($subjects as $subject) {
        $subjectId = (int) $subject['id'];
        $maxMarks = (float) $subject['max_marks'];
        $mark = array_key_exists($subjectId, $marksBySubject) ? $marksBySubject[$subjectId] : null;

        $totalMaximum += $maxMarks;

        if ($mark === null) {
            $missingMarks++;
            $hasFailingSubject = true;
        } else {
            $totalObtained += $mark;
            if ($mark < PASS_MARK) {
                $hasFailingSubject = true;
            }
        }

        $subjectResults[] = array(
            'subject_code' => $subject['subject_code'],
            'subject_name' => $subject['subject_name'],
            'max_marks' => $maxMarks,
            'marks_obtained' => $mark,
        );
    }

    $percentage = $totalMaximum > 0 ? round(($totalObtained / $totalMaximum) * 100, 2) : 0;

    return array(
        'student' => $student,
        'subjects' => $subjectResults,
        'total_obtained' => $totalObtained,
        'total_maximum' => $totalMaximum,
        'percentage' => $percentage,
        'grade' => grade_from_percentage($percentage),
        'status' => ($totalMaximum > 0 && !$hasFailingSubject) ? 'PASS' : 'FAIL',
        'missing_marks' => $missingMarks,
    );
}

function all_student_results($pdo)
{
    $students = $pdo
        ->query('SELECT id FROM students ORDER BY roll_number ASC')
        ->fetchAll();
    $results = array();

    foreach ($students as $student) {
        $result = calculate_student_result($pdo, (int) $student['id']);
        if ($result) {
            $results[] = $result;
        }
    }

    return $results;
}

function format_number($number)
{
    $number = (float) $number;
    if (floor($number) == $number) {
        return (string) (int) $number;
    }

    return rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
}
