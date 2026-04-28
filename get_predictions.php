<?php
session_start();
if (!isset($_SESSION['user_id'])) { http_response_code(401); exit; }
require_once 'includes/db.php';

header('Content-Type: application/json');
$uid  = $_SESSION['user_id'];

$result = $conn->query("
    SELECT age, daily_screen_time_hours, stress_level,
           prediction_result, prediction_status, confidence, created_at
    FROM predictions
    WHERE user_id = $uid
    ORDER BY created_at DESC
    LIMIT 20
");

$rows = [];
while ($r = $result->fetch_assoc()) $rows[] = $r;
echo json_encode($rows);
?>
