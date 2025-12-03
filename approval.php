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

    if (isset($response['user']) && isset($response['token'])) {
        $_SESSION['token'] = $response['token']; // store token
        $_SESSION['user']  = $response['user'];
    } else {
        die("❌ Failed to log in: " . json_encode($response));
    }
}

// ---------------------------
// HANDLE APPROVE / REJECT
// ---------------------------
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = $_POST['id'];
    $action = $_POST['action']; // approve or reject

    $ch = curl_init("$apiBase/users/$id/$action");
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer {$_SESSION['token']}",
        "Content-Type: application/json"
    ]);
    $result = curl_exec($ch);
    curl_close($ch);

    $response = json_decode($result, true);
    if (isset($response['user']['id'])) {
        $success = "✅ Worker " . ucfirst($action) . "d successfully!";
    } else {
        $error = "❌ Failed: " . json_encode($response);
    }
}

// ---------------------------
// FETCH PENDING WORKERS
// ---------------------------
$ch = curl_init("$apiBase/users/pending");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer {$_SESSION['token']}"
]);
$result = curl_exec($ch);
curl_close($ch);

$workers = json_decode($result, true);
if (!is_array($workers)) $workers = [];

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Worker Approvals</title>
<style>
body { font-family: Arial,sans-serif; margin:0; display:flex; background:#f5f5f5; }
.sidebar { width:220px; background:#fff; padding:20px; box-shadow:2px 0 10px rgba(0,0,0,0.1); display:flex; flex-direction:column; }
.sidebar a { text-decoration:none; margin-bottom:10px; padding:8px; border-radius:6px; color:#333; }
.sidebar a.active { background:#007bff; color:#fff; }
.main { flex:1; padding:20px; }
table { border-collapse:collapse; width:100%; max-width:800px; background:#fff; }
th, td { border:1px solid #ccc; padding:8px; text-align:left; }
th { background:#007bff; color:#fff; }
.success { color:green; }
.error { color:red; }
form.inline { display:inline; }
button { padding:4px 8px; margin-right:4px; border:none; border-radius:4px; cursor:pointer; }
button.approve { background:green; color:#fff; }
button.reject { background:red; color:#fff; }
</style>
</head>
<body>

<div class="sidebar">
    <a href="analytics.php">Dashboard</a>
    <a href="pond.php">Create Pond</a>
    <a href="admin_supplies.php">Inventory</a>
    <a href="activitylog.php">Activity Log</a>
    <a href="admin_reports.php">Reports</a>
    <a href="approval.php" class="active">Approval</a>
</div>

<div class="main">
<h2>Pending Worker Approvals</h2>

<?php if($success) echo "<p class='success'>$success</p>"; ?>
<?php if($error) echo "<p class='error'>$error</p>"; ?>

<table>
<tr>
    <th>ID</th>
    <th>Full Name</th>
    <th>Username</th>
    <th>Status</th>
    <th>Action</th>
</tr>
<?php if(count($workers)===0): ?>
<tr><td colspan="5" style="text-align:center;">⚠️ No pending workers.</td></tr>
<?php else: ?>
<?php foreach($workers as $w): ?>
<tr>
    <td><?= htmlspecialchars($w['id']) ?></td>
    <td><?= htmlspecialchars($w['fullname']) ?></td>
    <td><?= htmlspecialchars($w['username']) ?></td>
    <td><?= htmlspecialchars($w['status']) ?></td>
    <td>
        <?php if($w['status']==='pending'): ?>
        <form method="POST" class="inline">
            <input type="hidden" name="id" value="<?= $w['id'] ?>">
            <button type="submit" name="action" value="approve" class="approve">✅ Approve</button>
            <button type="submit" name="action" value="reject" class="reject">❌ Reject</button>
        </form>
        <?php else: ?>
            <?= ucfirst($w['status']) ?>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</table>
</div>

</body>
</html>
