<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

header('Content-Type: application/json');

$rollNumber = strtoupper(trim(isset($_GET['roll_number']) ? $_GET['roll_number'] : ''));
$excludeId = isset($_GET['exclude_id']) ? (int) $_GET['exclude_id'] : 0;

echo json_encode(array(
    'exists' => $rollNumber !== '' ? roll_number_exists($pdo, $rollNumber, $excludeId) : false,
));
