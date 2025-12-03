<?php
session_start();

// --- Only allow worker access ---
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$worker_id = $_SESSION['user_id'];
$apiBase = "http://127.0.0.1:8000/api"; 
$token = $_SESSION['token'] ?? null;

if (!$token) {
    header("Location: login.php");
    exit();
}

function apiGet($url, $token) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        "Accept: application/json"
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    return json_decode($resp, true);
}

$assignedPonds = apiGet("$apiBase/assignments/worker/$worker_id", $token);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Worker Dashboard | FFMS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
</head>

<body>

<header>Worker Dashboard</header>

<div class="container">

<div class="top-buttons">
    <a href="worker_supplies.php" class="btn yellow">Supply Request</a>
    <a href="submitreport.php" class="btn blue">Submit Report</a>
    <a href="workerreports.php" class="btn outline-orange">View My Reports</a>
</div>

<p class="page-title">Your Assigned Ponds</p>

<?php if (!empty($assignedPonds) && !isset($assignedPonds['message'])): ?>
<div class="table-container">
<table>
    <tr>
        <th>ID</th>
        <th>Pond</th>
        <th>Type</th>
        <th>Category</th>
        <th>Location</th>
        <th>Assigned</th>
        <th>Actions</th>
    </tr>

    <?php foreach ($assignedPonds as $assign): ?>
    <?php $pond = $assign['pond']; ?>

    <tr>
        <td><?= $pond['id'] ?></td>
        <td class="pond-name"><?= htmlspecialchars($pond['name']) ?></td>

        <td>
            <?php 
                // Map DB type to CSS class
                $type_class = strtolower($pond['type']); // growout, fingerlings, breeders
                if($type_class === 'growout') $type_class = 'grow_out';
            ?>
            <span class="type <?= $type_class ?>">
                <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $type_class))) ?>
            </span>
        </td>

        <td><?= htmlspecialchars(ucfirst($pond['category'] ?? 'N/A')) ?></td>
        <td><?= htmlspecialchars($pond['location'] ?? '—') ?></td>
        <td><?= date("M d, Y", strtotime($assign['created_at'])) ?></td>

        <td class="action-buttons">
            <?php if ($type_class === 'grow_out'): ?>
                <a href="growout_stocking.php?pond_id=<?= $pond['id'] ?>" class="mini-btn blue">Add Fish</a>
            <?php elseif ($type_class === 'breeders'): ?>
                <a href="addbreeder.php?pond_id=<?= $pond['id'] ?>" class="mini-btn green">Add Breeder</a>
                <a href="transfer.php?from_pond_id=<?= $pond['id'] ?>" class="mini-btn orange">Transfer</a>
            <?php else: ?>
                <a href="add_stocking.php?pond_id=<?= $pond['id'] ?>" class="mini-btn blue">Add Fish</a>
            <?php endif; ?>

            <a href="workertask.php?pond_id=<?= $pond['id'] ?>" class="mini-btn red">Tasks</a>
            <a href="waterparam.php?pond_id=<?= $pond['id'] ?>" class="mini-btn darkgreen">Water</a>
        </td>
    </tr>

    <?php endforeach; ?>
</table>
</div>

<?php else: ?>
<p class="no-record">You currently have no assigned ponds.</p>
<?php endif; ?>

</div>

<style>
body {
    margin: 0;
    font-family: Poppins, sans-serif;
    background: #f4f5f7;
}

header {
    background: #263238;
    color: #fff;
    text-align: center;
    padding: 18px;
    font-size: 24px;
    font-weight: 600;
}

.container {
    width: 90%;
    margin: 20px auto;
}

.top-buttons {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.btn {
    padding: 10px 16px;
    border-radius: 6px;
    font-weight: 500;
    text-decoration: none;
    color: #fff;
}

.yellow { background: #FFC107; }
.blue { background: #1E88E5; }
.green { background: #43A047; }
.orange { background: #FB8C00; }
.red { background: #E53935; }
.darkgreen { background: #0A8F08; }

.outline-orange {
    background: #fff;
    border: 2px solid #FB8C00;
    color: #FB8C00;
}

.page-title {
    font-size: 20px;
    margin-bottom: 10px;
    font-weight: 600;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 10px;
    overflow: hidden;
}

th, td {
    border-bottom: 1px solid #ddd;
    padding: 12px;
    text-align: center;
    font-size: 14px;
}

th {
    background: #37474F;
    color: white;
    font-weight: 600;
}

.pond-name {
    font-weight: 600;
    color: #333;
}

.action-buttons {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.mini-btn {
    padding: 6px 8px;
    font-size: 12px;
    border-radius: 5px;
    text-decoration: none;
    color: white;
}

.type {
    padding: 4px 10px;
    border-radius: 25px;
    color: #fff;
    font-size: 12px;
}

.type.grow_out { background: #1976D2; }
.type.breeders { background: #8E24AA; }
.type.fingerlings { background: #FF5722; }
.type.hatchery { background: #00897B; }

.no-record {
    padding: 20px;
    text-align: center;
    background: #fff3cd;
    color: #856404;
    border-radius: 6px;
}
</style>

</body>
</html>
