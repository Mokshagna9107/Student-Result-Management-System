<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$totalSubjects = (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
$results = all_student_results($pdo);

$passStudents = 0;
$failStudents = 0;
$percentageTotal = 0;

foreach ($results as $result) {
    if ($result['status'] === 'PASS') {
        $passStudents++;
    } else {
        $failStudents++;
    }
    $percentageTotal += $result['percentage'];
}

$averagePercentage = count($results) > 0 ? round($percentageTotal / count($results), 2) : 0;

$topResults = $results;
usort($topResults, function ($left, $right) {
    if ($left['percentage'] == $right['percentage']) {
        return strcmp($left['student']['roll_number'], $right['student']['roll_number']);
    }

    return $left['percentage'] < $right['percentage'] ? 1 : -1;
});
$topResults = array_slice($topResults, 0, 5);

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Overview</p>
        <h1>Dashboard</h1>
    </div>
    <a class="btn btn-primary" href="result.php">Search Result</a>
</section>

<section class="stats-grid" aria-label="Dashboard totals">
    <article class="stat-card">
        <span>Total Students</span>
        <strong><?php echo e($totalStudents); ?></strong>
    </article>
    <article class="stat-card">
        <span>Total Subjects</span>
        <strong><?php echo e($totalSubjects); ?></strong>
    </article>
    <article class="stat-card pass">
        <span>Pass Students</span>
        <strong><?php echo e($passStudents); ?></strong>
    </article>
    <article class="stat-card fail">
        <span>Fail Students</span>
        <strong><?php echo e($failStudents); ?></strong>
    </article>
    <article class="stat-card average">
        <span>Average Percentage</span>
        <strong><?php echo e(format_number($averagePercentage)); ?>%</strong>
    </article>
</section>

<section class="content-panel">
    <div class="panel-heading">
        <div>
            <p class="eyebrow">Bonus</p>
            <h2>Topper List</h2>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Rank</th>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <th>Department</th>
                    <th>Percentage</th>
                    <th>Result</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topResults)): ?>
                    <tr>
                        <td colspan="6" class="empty-row">No results available yet.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($topResults as $index => $result): ?>
                    <tr>
                        <td><?php echo e($index + 1); ?></td>
                        <td><?php echo e($result['student']['roll_number']); ?></td>
                        <td><?php echo e($result['student']['student_name']); ?></td>
                        <td><?php echo e($result['student']['department']); ?></td>
                        <td><?php echo e(format_number($result['percentage'])); ?>%</td>
                        <td>
                            <span class="status-pill <?php echo $result['status'] === 'PASS' ? 'success' : 'danger'; ?>">
                                <?php echo e($result['status']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
