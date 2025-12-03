<?php
session_start();

// --- Only workers can access ---
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

// Worker info & API base
$worker_id = $_SESSION['user_id'];
$apiBase   = "http://127.0.0.1:8000/api";
$token     = $_SESSION['token'] ?? null;

if (!$token) {
    header("Location: login.php");
    exit();
}

// --- Helper for GET requests ---
function apiGet($url, $token) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        "Accept: application/json"
    ]);
    $resp = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode >= 400) return null;
    return json_decode($resp, true);
}

// --- Fetch assigned ponds ---
$assignedPondsData = apiGet("$apiBase/assignments/worker/$worker_id", $token);
$assignedPonds = [];
if ($assignedPondsData) {
    foreach ($assignedPondsData as $assign) {
        if (isset($assign['pond'])) {
            $assignedPonds[] = $assign['pond'];
        }
    }
}

// --- Handle form submission ---
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pond_id  = $_POST['pond_id'] ?? null;
    $item     = $_POST['item'] ?? '';
    $quantity = $_POST['quantity'] ?? 0;

    $payload = json_encode([
        'worker_id' => $worker_id,
        'pond_id'   => $pond_id,
        'item'      => $item,
        'quantity'  => $quantity
    ]);

    $ch = curl_init("$apiBase/pond-supplies");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        "Authorization: Bearer $token"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    $result = curl_exec($ch);
    $response = json_decode($result, true);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpcode === 201 && isset($response['id'])) {
        $success = "✅ Request submitted successfully!";
    } else {
        $error = "❌ Failed: " . json_encode($response);
    }
}

// --- Fetch worker's supply requests ---
$suppliesData = apiGet("$apiBase/pond-supplies?worker_id=$worker_id", $token);
$supplies = $suppliesData ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Request Pond Supplies</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background: #eef2f7; padding: 20px; margin: 0; }
h2 { text-align: center; margin-bottom: 20px; color: #007BFF; }
form { margin-bottom: 30px; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
input, select, button { padding: 12px; margin: 8px 0; width: 100%; border-radius: 6px; border: 1px solid #ccc; box-sizing: border-box; font-size: 14px; }
button { background-color: #007BFF; color: #fff; border: none; cursor: pointer; font-weight: 500; transition: 0.3s; }
button:hover { background-color: #0056b3; }
.success { color: #2e7d32; text-align: center; margin-bottom: 15px; font-weight: 500; }
.error { color: #c62828; text-align: center; margin-bottom: 15px; font-weight: 500; }
table { width: 100%; border-collapse: collapse; margin-top: 20px; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
th, td { padding: 12px; border: 1px solid #e0e0e0; text-align: left; font-size: 14px; }
th { background-color: #007BFF; color: #fff; font-weight: 500; }
tr:nth-child(even) { background: #f9f9f9; }
tr:hover { background: #f1faff; }
</style>
</head>
<body>

<h2>Request Pond Supplies</h2>

<?php if($success) echo "<p class='success'>$success</p>"; ?>
<?php if($error) echo "<p class='error'>$error</p>"; ?>

<form method="POST">
    <label>Select Pond:</label>
    <select name="pond_id" required>
        <option value="">-- Select Pond --</option>
        <?php foreach($assignedPonds as $pond): ?>
            <option value="<?= $pond['id'] ?>"><?= htmlspecialchars($pond['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label>Item Name:</label>
    <input type="text" name="item" required>

    <label>Quantity:</label>
    <input type="number" name="quantity" min="1" required>

    <button type="submit">Request Supply</button>
</form>

<h3>My Requests</h3>
<table>
    <tr>
        <th>Pond</th>
        <th>Item</th>
        <th>Quantity</th>
        <th>Unit Price</th>
        <th>Total</th>
        <th>Status</th>
    </tr>
    <?php foreach($supplies as $supply): ?>
    <tr>
        <td><?= htmlspecialchars($supply['pond']['name'] ?? '-') ?></td>
        <td><?= htmlspecialchars($supply['item'] ?? '-') ?></td>
        <td><?= htmlspecialchars($supply['quantity'] ?? '-') ?></td>
        <td><?= htmlspecialchars($supply['unit_price'] ?? '-') ?></td>
        <td><?= isset($supply['unit_price']) ? $supply['unit_price'] * $supply['quantity'] : '-' ?></td>
        <td><?= htmlspecialchars($supply['status'] ?? '-') ?></td>
    </tr>
    <?php endforeach; ?>
</table>

</body>
</html>
