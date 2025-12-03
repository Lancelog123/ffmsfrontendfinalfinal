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
        'username' => 'admin',      // replace with your admin username
        'password' => 'adminpass'   // replace with your admin password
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
// GET FILTERS
// ---------------------------
$filterCategory = $_GET['filter'] ?? 'all';
$filterMonth    = $_GET['month'] ?? '';
$filterYear     = $_GET['year'] ?? '';
$filterWorker   = $_GET['worker'] ?? '';

// ---------------------------
// FETCH LOGS FROM API
// ---------------------------
$logsUrl = "$apiBase/activity-log?filter=$filterCategory&month=$filterMonth&year=$filterYear&worker=$filterWorker";

$ch = curl_init($logsUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer {$_SESSION['token']}",
    "Accept: application/json"
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    die("❌ Failed to fetch logs from API. HTTP $httpCode, Response: $response");
}

$allLogs = json_decode($response, true) ?? [];

// ---------------------------
// FETCH WORKERS FOR DROPDOWN
// ---------------------------
$workersUrl = "$apiBase/users/workers/approved";
$ch = curl_init($workersUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer {$_SESSION['token']}",
    "Accept: application/json"
]);
$workerResponse = curl_exec($ch);
curl_close($ch);
$workers = json_decode($workerResponse, true) ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Activity Log | FFMS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body {
    font-family: 'Poppins', sans-serif;
    margin: 0; padding: 0;
    background: #f4f6f8;
}
.sidebar {
    width: 200px; background: #2d3e50; color: #fff;
    position: fixed; top: 0; bottom: 0; padding-top: 20px;
}
.sidebar a {
    display: block; color: #fff; text-decoration: none; padding: 12px 20px;
}
.sidebar a.active { background: #1abc9c; }
.sidebar a:hover { background: #16a085; }
main {
    margin-left: 220px; padding: 20px;
}
header {
    font-size: 24px; margin-bottom: 20px; font-weight: 600;
}
.filter-form select, .filter-form button {
    margin-right: 10px; padding: 6px 10px; font-size: 14px;
}
.export-form button {
    margin-top: 10px; padding: 8px 12px; font-size: 14px;
    background: #1abc9c; border: none; color: #fff; cursor: pointer;
}
.export-form button:hover { background: #16a085; }
table {
    width: 100%; border-collapse: collapse; margin-top: 20px; background: #fff;
}
table th, table td {
    border: 1px solid #ddd; padding: 8px; text-align: left;
}
table th { background: #2d3e50; color: #fff; }
.no-record { text-align: center; font-style: italic; color: #999; }
</style>
</head>
<body>
<div class="sidebar">
    <a href="analytics.php" >Dashboard</a>
    <a href="pond.php">Create Pond</a>
    <a href="admin_supplies.php">Inventory</a>
    <a href="activitylog.php" class="active">Activity Log</a>
    <a href="admin_reports.php" >Reports</a>
    <a href="approval.php">Approval</a>
</div>

<main>
<header>Fish Farm Activity Log</header>

<form class="filter-form" method="GET">
    <label>Filter:</label>
    <select name="filter">
        <option value="all" <?= $filterCategory==='all'?'selected':'' ?>>All</option>
        <option value="stocking" <?= $filterCategory==='stocking'?'selected':'' ?>>Stocking</option>
        <option value="harvest" <?= $filterCategory==='harvest'?'selected':'' ?>>Harvest</option>
        <option value="transfer" <?= $filterCategory==='transfer'?'selected':'' ?>>Transfer</option>
    </select>

    <select name="month">
        <option value="">All Months</option>
        <?php for ($m=1; $m<=12; $m++): ?>
            <option value="<?= $m ?>" <?= $filterMonth==$m?'selected':'' ?>><?= date("F", mktime(0,0,0,$m,1)) ?></option>
        <?php endfor; ?>
    </select>

    <select name="year">
        <option value="">All Years</option>
        <?php for ($y=date('Y'); $y>=2020; $y--): ?>
            <option value="<?= $y ?>" <?= $filterYear==$y?'selected':'' ?>><?= $y ?></option>
        <?php endfor; ?>
    </select>

    <select name="worker">
        <option value="">All Workers</option>
        <?php foreach ($workers as $w): ?>
            <option value="<?= $w['id'] ?>" <?= $filterWorker==$w['id']?'selected':'' ?>><?= htmlspecialchars($w['fullname']) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit">Apply</button>
</form>

<!-- ✅ Excel Export via PHP proxy -->
<form class="export-form" action="export.php" method="GET">
    <input type="hidden" name="filter" value="<?= htmlspecialchars($filterCategory) ?>">
    <input type="hidden" name="month" value="<?= htmlspecialchars($filterMonth) ?>">
    <input type="hidden" name="year" value="<?= htmlspecialchars($filterYear) ?>">
    <input type="hidden" name="worker" value="<?= htmlspecialchars($filterWorker) ?>">
    <button type="submit">Export Excel</button>
</form>


<table>
<tr>
    <th>Type</th>
    <th>Date</th>
    <th>Pond</th>
    <th>Net</th>
    <th>Species</th>
    <th>Quantity</th>
    <th>Worker</th>
</tr>

<?php if($allLogs): ?>
    <?php foreach ($allLogs as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['type']) ?></td>
            <td><?= htmlspecialchars($log['date'] ?? $log['created_at']) ?></td>
            <td><?= htmlspecialchars($log['pond'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($log['net'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($log['species'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($log['quantity'] ?? 'N/A') ?></td>
            <td><?= htmlspecialchars($log['worker'] ?? 'N/A') ?></td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td colspan="7" class="no-record">No records found.</td></tr>
<?php endif; ?>
</table>
</main>
</body>
</html>
