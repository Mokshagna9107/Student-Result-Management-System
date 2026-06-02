<?php
require_once __DIR__ . '/includes/auth.php';

if (admin_logged_in()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('Invalid request token. Please try again.', 'danger');
        redirect('login.php');
    }

    $username = trim(isset($_POST['username']) ? $_POST['username'] : '');
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

    $statement = $pdo->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
    $statement->execute(array($username));
    $admin = $statement->fetch();

    $validPassword = false;

    if ($admin) {
        $storedPassword = $admin['password'];
        $passwordInfo = password_get_info($storedPassword);

        if (!empty($passwordInfo['algo'])) {
            $validPassword = password_verify($password, $storedPassword);
        } else {
            $validPassword = hash_equals($storedPassword, $password);
        }
    }

    if ($admin && $validPassword) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];

        if (empty(password_get_info($admin['password'])['algo'])) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $update = $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?');
            $update->execute(array($hash, (int) $admin['id']));
        }

        redirect('dashboard.php');
    }

    set_flash('Invalid username or password.', 'danger');
    redirect('login.php');
}

$pageTitle = 'Admin Login';
$activePage = 'login';
require_once __DIR__ . '/includes/header.php';
?>
<section class="login-panel">
    <div class="login-copy">
        <span class="brand-mark login-mark">SR</span>
        <h1>Student Result Management System</h1>
        <p>Manage students, subjects, marks, dashboards, and printable result cards from one admin console.</p>
    </div>
    <form class="form-panel login-form" method="post" action="login.php">
        <?php echo csrf_field(); ?>
        <h2>Admin Login</h2>
        <label for="username">Username</label>
        <input class="form-control" id="username" name="username" type="text" autocomplete="username" required autofocus>

        <label for="password">Password</label>
        <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>

        <button class="btn btn-primary w-100" type="submit">Login</button>
        <p class="demo-credential">Default login: <strong>admin</strong> / <strong>admin123</strong></p>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
