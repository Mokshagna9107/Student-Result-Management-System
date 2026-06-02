<?php
$pageTitle = isset($pageTitle) ? $pageTitle : 'Student Result Management System';
$activePage = isset($activePage) ? $activePage : '';
$flash = get_flash();
$loggedIn = function_exists('admin_logged_in') && admin_logged_in();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($pageTitle); ?> | SRMS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<?php if ($loggedIn): ?>
    <header class="topbar">
        <div class="brand">
            <span class="brand-mark">SR</span>
            <div>
                <strong>Student Result Management</strong>
                <small>Admin Console</small>
            </div>
        </div>
        <nav class="main-nav" aria-label="Primary navigation">
            <a class="<?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">Dashboard</a>
            <a class="<?php echo $activePage === 'students' ? 'active' : ''; ?>" href="students.php">Students</a>
            <a class="<?php echo $activePage === 'subjects' ? 'active' : ''; ?>" href="subjects.php">Subjects</a>
            <a class="<?php echo $activePage === 'marks' ? 'active' : ''; ?>" href="marks.php">Marks</a>
            <a class="<?php echo $activePage === 'results' ? 'active' : ''; ?>" href="result.php">Results</a>
        </nav>
        <div class="admin-chip">
            <span><?php echo e($_SESSION['admin_username']); ?></span>
            <a href="logout.php">Logout</a>
        </div>
    </header>
<?php endif; ?>

<main class="<?php echo $loggedIn ? 'page-shell' : 'auth-shell'; ?>">
    <?php if ($flash): ?>
        <div class="alert alert-<?php echo e($flash['type']); ?> flash-message" role="alert">
            <?php echo e($flash['message']); ?>
        </div>
    <?php endif; ?>
