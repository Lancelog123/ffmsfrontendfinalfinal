<?php
session_start();

// ---------------------------
// CONFIG
// ---------------------------
$apiBase = "http://127.0.0.1:8000/api";

// ---------------------------
// LOGIN AS ADMIN (if token not set)
// ---------------------------
if (!isset($_SESSION['token'])) {
    $loginPayload = json_encode([
        'username' => 'admin',      // your admin username
        'password' => 'adminpass'   // your admin password
    ]);

    $ch = curl_init("$apiBase/login");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $loginPayload);
    $result = curl_exec($ch);
    curl_close($ch);

    $response = json_decode($result, true);
    if (!isset($response['token'])) {
        die("❌ Failed to log in: " . json_encode($response));
    }
    $_SESSION['token'] = $response['token'];
}

// ---------------------------
// GET FILTERS
// ---------------------------
$filterCategory = $_GET['filter'] ?? 'all';
$filterMonth    = $_GET['month'] ?? '';
$filterYear     = $_GET['year'] ?? '';
$filterWorker   = $_GET['worker'] ?? '';

// ---------------------------
// CALL LARAVEL EXPORT API
// ---------------------------
$exportUrl = "$apiBase/activity-log/export?filter=$filterCategory&month=$filterMonth&year=$filterYear&worker=$filterWorker";

$ch = curl_init($exportUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer {$_SESSION['token']}"
]);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_HEADER, false);
curl_setopt($ch, CURLOPT_BINARYTRANSFER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);

if ($httpCode !== 200) {
    die("❌ Failed to download Excel. HTTP $httpCode");
}

// ---------------------------
// OUTPUT EXCEL
// ---------------------------
header("Content-Type: $contentType");
header("Content-Disposition: attachment; filename=activity_logs.xlsx");
echo $response;
exit;
