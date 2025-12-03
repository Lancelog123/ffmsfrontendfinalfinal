<?php
session_start();

// Check login
if (!isset($_SESSION['user_id'])) die("Not logged in.");
$user_id = $_SESSION['user_id'];
$token   = $_SESSION['token'] ?? null;
if (!$token) die("Missing token.");

$pond_id = $_GET['pond_id'] ?? null;
if (!$pond_id) die("Missing pond ID");

$apiBase = "http://127.0.0.1:8000/api";

// Fetch pond info
$pond_name = "Unknown Pond";
$context = stream_context_create([
    'http' => ['method' => 'GET', 'header' => "Authorization: Bearer $token\r\n"]
]);
$pond_response = @file_get_contents("$apiBase/ponds/$pond_id", false, $context);
$pond_data = @json_decode($pond_response, true);
if (isset($pond_data['pond']['name'])) $pond_name = $pond_data['pond']['name'];

// Handle POST
$success = $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = [
        'user_id'         => $user_id,
        'pond_id'         => $pond_id,
        'species'         => $_POST['species'] ?? '',
        'male_quantity'   => (int)($_POST['male_quantity'] ?? 0),
        'female_quantity' => (int)($_POST['female_quantity'] ?? 0),
        'action_type'     => 'stocking',
        'action_date'     => $_POST['action_date'] ?? date('Y-m-d')
    ];

    $ch = curl_init("$apiBase/breederlogs");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        "Authorization: Bearer $token"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $result = @json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($result['log']['id'])) {
        $success = "✅ Breeder stocked successfully!";
    } else {
        $error = "❌ Failed to stock breeder: " . json_encode($result);
    }
}

// Fetch breeder logs safely
$logs = [];
$logs_response = @file_get_contents("$apiBase/breederlogs?pond_id=$pond_id", false, $context);
$logs_data = @json_decode($logs_response, true);
if (isset($logs_data['data']) && is_array($logs_data['data'])) {
    foreach ($logs_data['data'] as $log) {
        if (is_array($log)) $logs[] = $log;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Breeder Stocking Logs</title>
<style>
body{font-family:Arial;padding:20px;background:#f4f4f4}
.container{max-width:700px;margin:auto;background:#fff;padding:20px;border-radius:8px}
input,button{padding:8px;margin-top:6px;width:100%}
table{width:100%;border-collapse:collapse;margin-top:20px}
th,td{border:1px solid #ccc;padding:8px;text-align:center}
th{background:#007BFF;color:white}
.success{color:green}
.error{color:red}
</style>
</head>
<body>
<div class="container">
<h2>🐟 Breeder Stocking Logs (<?= htmlspecialchars($pond_name) ?>)</h2>
<?php if($success) echo "<p class='success'>$success</p>"; ?>
<?php if($error) echo "<p class='error'>$error</p>"; ?>

<form method="POST">
<label>Pond:</label>
<input type="text" value="<?= htmlspecialchars($pond_name) ?>" readonly>
<label>Species:</label>
<input type="text" name="species" required>
<label>Male Quantity:</label>
<input type="number" name="male_quantity" min="0" required>
<label>Female Quantity:</label>
<input type="number" name="female_quantity" min="0" required>
<label>Action Date:</label>
<input type="date" name="action_date" value="<?= date('Y-m-d') ?>" required>
<button type="submit">Save Breeder Stocking</button>
</form>

<h3>Existing Logs</h3>
<?php if(count($logs) > 0): ?>
<table>
<tr><th>ID</th><th>Species</th><th>Male</th><th>Female</th><th>Action</th><th>Date</th></tr>
<?php foreach($logs as $log): ?>
<tr>
<td><?= htmlspecialchars($log['id'] ?? '') ?></td>
<td><?= htmlspecialchars($log['species'] ?? '') ?></td>
<td><?= htmlspecialchars($log['male_quantity'] ?? 0) ?></td>
<td><?= htmlspecialchars($log['female_quantity'] ?? 0) ?></td>
<td><?= htmlspecialchars($log['action_type'] ?? '') ?></td>
<td><?= htmlspecialchars($log['action_date'] ?? '') ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php else: ?>
<p style="text-align:center;color:#777;">No breeder stocking logs found.</p>
<?php endif; ?>
</div>
</body>
</html>
