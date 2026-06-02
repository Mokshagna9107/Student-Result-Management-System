<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Marks Entry';
$activePage = 'marks';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('Invalid request token. Please try again.', 'danger');
        redirect('marks.php');
    }

    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($action === 'delete') {
        $statement = $pdo->prepare('DELETE FROM marks WHERE id = ?');
        $statement->execute(array($id));
        set_flash('Marks deleted successfully.');
        redirect('marks.php');
    }

    $studentId = isset($_POST['student_id']) ? (int) $_POST['student_id'] : 0;
    $subjectId = isset($_POST['subject_id']) ? (int) $_POST['subject_id'] : 0;
    $marksObtained = trim(isset($_POST['marks_obtained']) ? $_POST['marks_obtained'] : '');
    $errors = array();

    $studentStatement = $pdo->prepare('SELECT id FROM students WHERE id = ?');
    $studentStatement->execute(array($studentId));
    if (!$studentStatement->fetch()) {
        $errors[] = 'Choose a valid student.';
    }

    $subjectStatement = $pdo->prepare('SELECT id, max_marks FROM subjects WHERE id = ?');
    $subjectStatement->execute(array($subjectId));
    $subject = $subjectStatement->fetch();
    if (!$subject) {
        $errors[] = 'Choose a valid subject.';
    }

    if (!is_numeric($marksObtained)) {
        $errors[] = 'Marks should be numeric.';
    } elseif ((float) $marksObtained < 0) {
        $errors[] = 'Marks cannot be negative.';
    } elseif ($subject && (float) $marksObtained > (float) $subject['max_marks']) {
        $errors[] = 'Marks cannot be greater than maximum marks.';
    }

    if (!empty($errors)) {
        set_flash(implode(' ', $errors), 'danger');
        redirect($id > 0 ? 'marks.php?edit=' . $id : 'marks.php');
    }

    $statement = $pdo->prepare(
        'INSERT INTO marks (student_id, subject_id, marks_obtained)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE marks_obtained = VALUES(marks_obtained), updated_at = CURRENT_TIMESTAMP'
    );
    $statement->execute(array($studentId, $subjectId, (float) $marksObtained));
    set_flash($id > 0 ? 'Marks updated successfully.' : 'Marks saved successfully.');
    redirect('marks.php');
}

$students = $pdo
    ->query('SELECT id, roll_number, student_name FROM students ORDER BY roll_number ASC')
    ->fetchAll();
$subjects = $pdo
    ->query('SELECT id, subject_code, subject_name, max_marks FROM subjects ORDER BY subject_code ASC')
    ->fetchAll();

$editMark = null;
if (!empty($_GET['edit'])) {
    $statement = $pdo->prepare(
        'SELECT m.*, s.roll_number, s.student_name, sub.subject_code, sub.subject_name
         FROM marks m
         JOIN students s ON s.id = m.student_id
         JOIN subjects sub ON sub.id = m.subject_id
         WHERE m.id = ?'
    );
    $statement->execute(array((int) $_GET['edit']));
    $editMark = $statement->fetch();
}

$marks = $pdo
    ->query(
        'SELECT m.id, m.marks_obtained, s.roll_number, s.student_name, sub.subject_code, sub.subject_name, sub.max_marks
         FROM marks m
         JOIN students s ON s.id = m.student_id
         JOIN subjects sub ON sub.id = m.subject_id
         ORDER BY s.roll_number ASC, sub.subject_code ASC'
    )
    ->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Module 4</p>
        <h1>Marks Entry</h1>
    </div>
</section>

<section class="two-column">
    <form class="form-panel" method="post" action="marks.php" novalidate>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo e($editMark ? $editMark['id'] : 0); ?>">
        <input type="hidden" name="action" value="<?php echo $editMark ? 'update' : 'save'; ?>">
        <h2><?php echo $editMark ? 'Update Marks' : 'Add Marks'; ?></h2>

        <label for="student_id">Student</label>
        <select class="form-select" id="student_id" name="student_id" required>
            <option value="">Select student</option>
            <?php foreach ($students as $student): ?>
                <option value="<?php echo e($student['id']); ?>" <?php echo $editMark && (int) $editMark['student_id'] === (int) $student['id'] ? 'selected' : ''; ?>>
                    <?php echo e($student['roll_number'] . ' - ' . $student['student_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="subject_id">Subject</label>
        <select class="form-select" id="subject_id" name="subject_id" data-subject-select="true" required>
            <option value="">Select subject</option>
            <?php foreach ($subjects as $subject): ?>
                <option
                    value="<?php echo e($subject['id']); ?>"
                    data-max="<?php echo e($subject['max_marks']); ?>"
                    <?php echo $editMark && (int) $editMark['subject_id'] === (int) $subject['id'] ? 'selected' : ''; ?>
                >
                    <?php echo e($subject['subject_code'] . ' - ' . $subject['subject_name'] . ' (' . $subject['max_marks'] . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="marks_obtained">Marks Obtained</label>
        <input class="form-control" id="marks_obtained" name="marks_obtained" type="number" min="0" step="0.01" value="<?php echo e($editMark ? $editMark['marks_obtained'] : ''); ?>" data-mark-input="true" required>
        <small class="field-hint" id="mark-feedback">Marks must be numeric and within maximum marks.</small>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?php echo $editMark ? 'Update Marks' : 'Add Marks'; ?></button>
            <?php if ($editMark): ?>
                <a class="btn btn-secondary" href="marks.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>

    <section class="content-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">Records</p>
                <h2>View Marks</h2>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Subject</th>
                        <th>Marks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($marks)): ?>
                        <tr>
                            <td colspan="5" class="empty-row">No marks entered yet.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($marks as $mark): ?>
                        <tr>
                            <td><?php echo e($mark['roll_number']); ?></td>
                            <td><?php echo e($mark['student_name']); ?></td>
                            <td><?php echo e($mark['subject_code'] . ' - ' . $mark['subject_name']); ?></td>
                            <td><?php echo e(format_number($mark['marks_obtained'])); ?> / <?php echo e(format_number($mark['max_marks'])); ?></td>
                            <td class="action-cell">
                                <a class="btn btn-sm btn-outline-primary" href="marks.php?edit=<?php echo e($mark['id']); ?>">Edit</a>
                                <form method="post" action="marks.php" class="inline-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo e($mark['id']); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Delete this marks record?">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
