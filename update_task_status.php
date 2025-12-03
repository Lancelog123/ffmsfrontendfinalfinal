<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$task_id = $_POST['task_id'] ?? null;
$status = $_POST['status'] ?? null;

if ($task_id && $status) {
    $ch = curl_init("http://127.0.0.1:8000/api/tasks/{$task_id}/status");
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['status'=>$status]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
}

header("Location: my_tasks.php"); // redirect back to worker page
exit();
