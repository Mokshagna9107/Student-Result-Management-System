<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Result Search';
$activePage = 'results';
$rollNumber = strtoupper(trim(isset($_GET['roll_number']) ? $_GET['roll_number'] : ''));
$result = null;
$notFound = false;

if ($rollNumber !== '') {
    $statement = $pdo->prepare('SELECT id FROM students WHERE roll_number = ? LIMIT 1');
    $statement->execute(array($rollNumber));
    $student = $statement->fetch();

    if ($student) {
        $result = calculate_student_result($pdo, (int) $student['id']);
    } else {
        $notFound = true;
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading no-print">
    <div>
        <p class="eyebrow">Modules 5, 6, 7</p>
        <h1>Result Card</h1>
    </div>
</section>

<section class="content-panel no-print">
    <form class="result-search" method="get" action="result.php">
        <label for="roll_number">Search by Roll Number</label>
        <div class="search-row">
            <input class="form-control" id="roll_number" type="search" name="roll_number" value="<?php echo e($rollNumber); ?>" placeholder="Example: CSE001" required>
            <button class="btn btn-primary" type="submit">Search Result</button>
        </div>
    </form>
</section>

<?php if ($notFound): ?>
    <section class="content-panel no-print">
        <p class="empty-row">No result found for roll number <?php echo e($rollNumber); ?>.</p>
    </section>
<?php endif; ?>

<?php if ($result): ?>
    <section class="result-card" id="printable-result">
        <div class="result-card-header">
            <div>
                <p class="eyebrow">Student Result Card</p>
                <h2><?php echo e($result['student']['student_name']); ?></h2>
            </div>
            <span class="status-pill <?php echo $result['status'] === 'PASS' ? 'success' : 'danger'; ?>">
                <?php echo e($result['status']); ?>
            </span>
        </div>

        <div class="student-summary">
            <div>
                <span>Roll No</span>
                <strong><?php echo e($result['student']['roll_number']); ?></strong>
            </div>
            <div>
                <span>Student Name</span>
                <strong><?php echo e($result['student']['student_name']); ?></strong>
            </div>
            <div>
                <span>Department</span>
                <strong><?php echo e($result['student']['department']); ?></strong>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table result-table align-middle">
                <thead>
                    <tr>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                        <th>Marks Obtained</th>
                        <th>Maximum Marks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($result['subjects'] as $subject): ?>
                        <tr>
                            <td><?php echo e($subject['subject_code']); ?></td>
                            <td><?php echo e($subject['subject_name']); ?></td>
                            <td>
                                <?php if ($subject['marks_obtained'] === null): ?>
                                    <span class="muted">Not Entered</span>
                                <?php else: ?>
                                    <?php echo e(format_number($subject['marks_obtained'])); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e(format_number($subject['max_marks'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="result-summary">
            <div>
                <span>Total Marks</span>
                <strong><?php echo e(format_number($result['total_obtained'])); ?> / <?php echo e(format_number($result['total_maximum'])); ?></strong>
            </div>
            <div>
                <span>Percentage</span>
                <strong><?php echo e(format_number($result['percentage'])); ?>%</strong>
            </div>
            <div>
                <span>Grade</span>
                <strong><?php echo e($result['grade']); ?></strong>
            </div>
            <div>
                <span>Result</span>
                <strong><?php echo e($result['status']); ?></strong>
            </div>
        </div>

        <?php if ((int) $result['missing_marks'] > 0): ?>
            <p class="print-note no-print">Some subject marks are not entered. Missing marks are treated as failing for result status.</p>
        <?php endif; ?>

        <div class="print-actions no-print">
            <button class="btn btn-primary" type="button" data-print-result="true">Print Result</button>
        </div>
    </section>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
