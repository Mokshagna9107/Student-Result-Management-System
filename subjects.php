<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'Subject Management';
$activePage = 'subjects';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('Invalid request token. Please try again.', 'danger');
        redirect('subjects.php');
    }

    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

    if ($action === 'delete') {
        $statement = $pdo->prepare('DELETE FROM subjects WHERE id = ?');
        $statement->execute(array($id));
        set_flash('Subject deleted successfully.');
        redirect('subjects.php');
    }

    $subjectCode = strtoupper(trim(isset($_POST['subject_code']) ? $_POST['subject_code'] : ''));
    $subjectName = trim(isset($_POST['subject_name']) ? $_POST['subject_name'] : '');
    $maxMarks = trim(isset($_POST['max_marks']) ? $_POST['max_marks'] : '');
    $errors = array();

    if ($subjectCode === '') {
        $errors[] = 'Subject code is required.';
    } elseif (subject_code_exists($pdo, $subjectCode, $id)) {
        $errors[] = 'Subject code must be unique.';
    }

    if ($subjectName === '') {
        $errors[] = 'Subject name is required.';
    }

    if (!ctype_digit($maxMarks) || (int) $maxMarks <= 0) {
        $errors[] = 'Maximum marks must be a positive number.';
    }

    if (!empty($errors)) {
        set_flash(implode(' ', $errors), 'danger');
        redirect($id > 0 ? 'subjects.php?edit=' . $id : 'subjects.php');
    }

    if ($id > 0) {
        $statement = $pdo->prepare('UPDATE subjects SET subject_code = ?, subject_name = ?, max_marks = ? WHERE id = ?');
        $statement->execute(array($subjectCode, $subjectName, (int) $maxMarks, $id));
        set_flash('Subject updated successfully.');
    } else {
        $statement = $pdo->prepare('INSERT INTO subjects (subject_code, subject_name, max_marks) VALUES (?, ?, ?)');
        $statement->execute(array($subjectCode, $subjectName, (int) $maxMarks));
        set_flash('Subject added successfully.');
    }

    redirect('subjects.php');
}

$editSubject = null;
if (!empty($_GET['edit'])) {
    $statement = $pdo->prepare('SELECT * FROM subjects WHERE id = ?');
    $statement->execute(array((int) $_GET['edit']));
    $editSubject = $statement->fetch();
}

$subjects = $pdo
    ->query('SELECT * FROM subjects ORDER BY subject_code ASC')
    ->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Module 3</p>
        <h1>Subject Management</h1>
    </div>
</section>

<section class="two-column">
    <form class="form-panel" method="post" action="subjects.php" novalidate>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo e($editSubject ? $editSubject['id'] : 0); ?>">
        <input type="hidden" name="action" value="<?php echo $editSubject ? 'update' : 'add'; ?>">
        <h2><?php echo $editSubject ? 'Edit Subject' : 'Add Subject'; ?></h2>

        <label for="subject_code">Subject Code</label>
        <input class="form-control" id="subject_code" name="subject_code" type="text" value="<?php echo e($editSubject ? $editSubject['subject_code'] : ''); ?>" required>

        <label for="subject_name">Subject Name</label>
        <input class="form-control" id="subject_name" name="subject_name" type="text" value="<?php echo e($editSubject ? $editSubject['subject_name'] : ''); ?>" required>

        <label for="max_marks">Maximum Marks</label>
        <input class="form-control" id="max_marks" name="max_marks" type="number" min="1" value="<?php echo e($editSubject ? $editSubject['max_marks'] : 100); ?>" required>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?php echo $editSubject ? 'Update Subject' : 'Add Subject'; ?></button>
            <?php if ($editSubject): ?>
                <a class="btn btn-secondary" href="subjects.php">Cancel</a>
            <?php endif; ?>
        </div>
    </form>

    <section class="content-panel">
        <div class="panel-heading">
            <div>
                <p class="eyebrow">Catalog</p>
                <h2>View Subjects</h2>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                        <th>Maximum Marks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subjects)): ?>
                        <tr>
                            <td colspan="4" class="empty-row">No subjects found.</td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($subjects as $subject): ?>
                        <tr>
                            <td><?php echo e($subject['subject_code']); ?></td>
                            <td><?php echo e($subject['subject_name']); ?></td>
                            <td><?php echo e($subject['max_marks']); ?></td>
                            <td class="action-cell">
                                <a class="btn btn-sm btn-outline-primary" href="subjects.php?edit=<?php echo e($subject['id']); ?>">Edit</a>
                                <form method="post" action="subjects.php" class="inline-form">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo e($subject['id']); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="Delete this subject and related marks?">Delete</button>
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
