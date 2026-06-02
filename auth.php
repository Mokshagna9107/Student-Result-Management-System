<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

function admin_logged_in()
{
    return !empty($_SESSION['admin_id']);
}

function require_login()
{
    if (!admin_logged_in()) {
        redirect('login.php');
    }
}
