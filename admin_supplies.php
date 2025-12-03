<?php
session_start();

// Only admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$apiBase = "http://127.0.0.1:8000/api";
$token = $_SESSION['token'] ?? null; // Admin's auth token
if (!$token) {
    header("Location: login.php");
    exit();
}

// --- Helper for GET requests with token ---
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

// --- Handle status update ---
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supply_id  = $_POST['supply_id'];
    $status     = $_POST['status'];
    $unit_price = $_POST['unit_price'] ?? null;

    $payload = json_encode([
        'status'     => $status,
        'unit_price' => $unit_price
    ]);

    $ch = curl_init("$apiBase/pond-supplies/$supply_id");
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer $token"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    $result = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $response = json_decode($result, true);
    curl_close($ch);

    if ($httpcode === 200 && isset($response['id'])) {
        $success = "✅ Supply request updated!";
    } else {
        $error = "❌ Failed: " . json_encode($response);
    }
}

// --- Fetch all supplies ---
$suppliesData = apiGet("$apiBase/pond-supplies", $token);
$supplies = $suppliesData ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Pond Supplies</title>
<style>
body { font-family: Arial,sans-serif; margin:0; background:#f4f4f4; display:flex; }
.sidebar { width:220px; background:#fff; height:100vh; position:fixed; top:0; left:0; display:flex; flex-direction:column; align-items:center; padding-top:20px; border-top-right-radius:15px; border-bottom-right-radius:15px; box-shadow:2px 0 15px rgba(0,0,0,0.2); }
.sidebar a { color:#333; text-decoration:none; width:90%; padding:12px 0; text-align:center; margin:6px 0; border-radius:8px; font-weight:bold; transition:0.2s; }
.sidebar a.active, .sidebar a:hover { background:#007bff; color:#fff; }
main { margin-left:220px; padding:20px; width:100%; }
header { background:#007bff; color:#fff; padding:16px; text-align:center; font-size:20px; font-weight:bold; border-radius:10px; margin-bottom:20px; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; }
th, td { padding:10px; border:1px solid #ddd; text-align:left; }
th { background:#f0f0f0; }
form.inline-form { display:flex; gap:5px; align-items:center; }
input, select { padding:6px; border:1px solid #ccc; border-radius:4px; }
button { padding:6px 10px; border:none; border-radius:4px; cursor:pointer; color:#fff; transition:0.2s; }
button.approve { background:#28a745; }
button.approve:hover { background:#218838; }
button.reject { background:#dc3545; }
button.reject:hover { background:#c82333; }
.success { color:green; text-align:center; margin-bottom:10px; }
.error { color:red; text-align:center; margin-bottom:10px; }
</style>
</head>
<body>

<div class="sidebar">
    <a href="analytics.php">Dashboard</a>
    <a href="pond.php">Create Pond</a>
    <a href="pond-supplies.php" class="active">Inventory</a>
    <a href="activitylog.php">Activity Log</a>
    <a href="approval.php">Approval</a>
</div>

<main>
<header> Pond Supply Requests </header>

<?php if($success) echo "<p class='success'>$success</p>"; ?>
<?php if($error) echo "<p class='error'>$error</p>"; ?>

<table>
<tr>
    <th>ID</th>
    <th>Worker</th>
    <th>Pond</th>
    <th>Item</th>
    <th>Quantity</th>
    <th>Unit Price</th>
    <th>Total</th>
    <th>Status</th>
    <th>Action</th>
</tr>
<?php foreach($supplies as $supply): ?>
<tr>
    <td><?= $supply['id'] ?></td>
    <td><?= htmlspecialchars($supply['user']['fullname'] ?? '-') ?></td>
    <td><?= htmlspecialchars($supply['pond']['name'] ?? '-') ?></td>
    <td><?= htmlspecialchars($supply['item'] ?? '-') ?></td>
    <td><?= $supply['quantity'] ?></td>
    <td><?= $supply['unit_price'] ?? '-' ?></td>
    <td><?= isset($supply['unit_price']) ? $supply['unit_price'] * $supply['quantity'] : '-' ?></td>
    <td><?= htmlspecialchars($supply['status'] ?? '-') ?></td>
    <td>
        <?php if($supply['status'] === 'pending'): ?>
        <form method="POST" class="inline-form">
            <input type="hidden" name="supply_id" value="<?= $supply['id'] ?>">
            <select name="status" required>
                <option value="">--Select--</option>
                <option value="approved">Approve</option>
                <option value="rejected">Reject</option>
            </select>
            <input type="number" name="unit_price" step="0.01" placeholder="Unit Price" required>
            <button type="submit" class="approve">Submit</button>
        </form>
        <?php else: ?>
            <span style="font-weight:bold;"><?= ucfirst($supply['status']) ?></span>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</table>

</main>
</body>
</html>
