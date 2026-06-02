<?php
require_once __DIR__ . '/includes/auth.php';

if (admin_logged_in()) {
    redirect('dashboard.php');
}

redirect('login.php');
