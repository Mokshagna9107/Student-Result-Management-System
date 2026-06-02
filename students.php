<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Student Management';
$activePage = 'students';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('Invalid request token. Please try again.', 'danger');
        redirect('students.php');
    }

    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($action === 'delete') {
        $statement = $pdo->prepare('DELETE FROM students WHERE id = ?');
        $statement->execute(array($id));
        set_flash('Student deleted successfully.');
        redirect('students.php');
    }

    $rollNumber = strtoupper(trim(isset($_POST['roll_number']) ? $_POST['roll_number'] : ''));
    $studentName = trim(isset($_POST['student_name']) ? $_POST['student_name'] : '');
    $mobile = trim(isset($_POST['mobile']) ? $_POST['mobile'] : '');
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $department = trim(isset($_POST['department']) ? $_POST['department'] : '');
    $errors = array();

    if ($rollNumber === '') {
        $errors[] = 'Roll number is required.';
    } elseif (roll_number_exists($pdo, $rollNumber, $id)) {
        $errors[] = 'Roll number must be unique.';
    }

    if ($studentName === '') {
        $errors[] = 'Student name is required.';
    }

    if (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $errors[] = 'Mobile number must be 10 digits.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!in_array($department, DEPARTMENTS, true)) {
        $errors[] = 'Choose a valid department.';
    }

    if (!empty($errors)) {
        set_flash(implode(' ', $errors), 'danger');
        redirect($id > 0 ? 'students.php?edit=' . $id : 'students.php');
    }

    if ($id > 0) {
        $statement = $pdo->prepare(
            'UPDATE students SET roll_number = ?, student_name = ?, mobile = ?, email = ?, department = ? WHERE id = ?'
        );
        $statement->execute(array($rollNumber, $studentName, $mobile, $email, $department, $id));
        set_flash('Student updated successfully.');
    } else {
        $statement = $pdo->prepare(
            'INSERT INTO students (roll_number, student_name, mobile, email, department) VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute(array($rollNumber, $studentName, $mobile, $email, $department));
        set_flash('Student added successfully.');
    }

    redirect('students.php');
}

$editStudent = null;
if (!empty($_GET['edit'])) {
    $statement = $pdo->prepare('SELECT * FROM students WHERE id = ?');
    $statement->execute(array((int) $_GET['edit']));
    $editStudent = $statement->fetch();
}

$searchRoll = trim(isset($_GET['roll_number']) ? $_GET['roll_number'] : '');
if ($searchRoll !== '') {
    $statement = $pdo->prepare('SELECT * FROM students WHERE roll_number LIKE ? ORDER BY roll_number ASC');
    $statement->execute(array('%' . $searchRoll . '%'));
    $students = $statement->fetchAll();
} else {
    $students = $pdo
        ->query('SELECT * FROM students ORDER BY roll_number ASC')
        ->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Module 2</p>
        <h1>Student Management</h1>
    </div>
</section>

<section class="two-column">
    <form class="form-panel" method="post" action="students.php" novalidate>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo e($editStudent ? $editStudent['id'] : 0); ?>">
        <input type="hidden" name="action" value="<?php echo $editStudent ? 'update' : 'add'; ?>">
        <h2><?php echo $editStudent ? 'Edit Student' : 'Add Student'; ?></h2>

        <label for="roll_number">Roll Number</label>
        <input
            class="form-control"
            id="roll_number"
            name="roll_number"
            type="text"
            value="<?php echo e($editStudent ? $editStudent['roll_number'] : ''); ?>"
            data-roll-check="true"
            data-exclude-id="<?php echo e($editStudent ? $editStudent['id'] : 0); ?>"
            required
        >
        <small class="field-hint" id="roll-feedback"></small>

        <label for="student_name">Student Name</label>
        <input class="form-control" id="student_name" name="student_name" type="text" value="<?php echo e($editStudent ? $editStudent['student_name'] : ''); ?>" required>

        <label for="mobile">Mobile Number</label>
        <input class="form-control" id="mobile" name="mobile" type="tel" maxlength="10" pattern="[0-9]{10}" value="<?php echo e($editStudent ? $editStudent['mobile'] : ''); ?>" required>

        <label for="email">Email</label>
        <input class="form-control" id="email" name="email" type="email" value="<?php echo e($editStudent ? $editStudent['email'] : ''); ?>" required>

        <label for="department">Department</label>
        <select class="form-select" id="department" name="department" required>
            <option value="">Select department</option>
            <?php foreach (DEPARTMENTS as $department): ?>
                <option value="<?php echo e($department); ?>" <?php echo $editStudent && $editStudent['department'] === $department ? 'selected' : ''; ?>>
                    <?php echo e($department); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?php echo $editStudent ? 'Update Student' : 'Add Student'; ?></button>
            <?php if ($editStudent): ?>
                <a class="btn btn-secondary" href="students.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>

    <section class="content-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">Directory</p>
                <h2>View Students</h2>
            </div>
            <form class="search-form" method="get" action="students.php">
                <input class="form-control" type="search" name="roll_number" value="<?php echo e($searchRoll); ?>" placeholder="Search Roll No">
                <button class="btn btn-outline-primary" type="submit">Search</button>
                <?php if ($searchRoll !== ''): ?>
                    <a class="btn btn-secondary" href="students.php">Reset</a>
                <?php endif; ?>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Roll Number</th>
                        <th>Student Name</th>
                        <th>Mobile</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="6" class="empty-row">No students found.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($students as $student): ?>
                        <tr>
                            <td><?php echo e($student['roll_number']); ?></td>
                            <td><?php echo e($student['student_name']); ?></td>
                            <td><?php echo e($student['mobile']); ?></td>
                            <td><?php echo e($student['email']); ?></td>
                            <td><?php echo e($student['department']); ?></td>
                            <td class="action-cell">
                                <a class="btn btn-sm btn-outline-primary" href="students.php?edit=<?php echo e($student['id']); ?>">Edit</a>
                                <form method="post" action="students.php" class="inline-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo e($student['id']); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Delete this student and all related marks?">Delete</button>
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
