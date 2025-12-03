<?php
session_start();

// ✅ Only allow admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin' || !isset($_SESSION['token'])) {
    header("Location: login.php");
    exit();
}

$api_token = $_SESSION['token'];
$api_url = "http://127.0.0.1:8000/api/reports";

// --- Fetch reports using cURL with token ---
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $api_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer $api_token",
        "Accept: application/json"
    ]
]);

$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

$reports = [];
if ($httpcode === 200 && $response) {
    $decoded = json_decode($response, true);

    if (isset($decoded["data"])) {
        $reports = $decoded["data"];
    } elseif (is_array($decoded)) {
        $reports = $decoded;
    }
}

// Debug if API call failed
if ($httpcode !== 200) {
    echo "<p style='color:red;'>API ERROR: HTTP $httpcode<br>Message: $error<br>Response: $response</p>";
}

$statusFilter = $_GET['status'] ?? 'All';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Reports</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

<style>
body { font-family: 'Poppins', sans-serif; background:#f0f2f5; margin:0; padding:0; display:flex; }
.sidebar { width:220px; background:white; height:100vh; position:fixed; top:0; left:0;
    display:flex; flex-direction:column; align-items:center; padding-top:20px;
    border-radius:0 15px 15px 0; box-shadow:2px 0 10px rgba(0,0,0,0.1); }
.sidebar a { width:90%; text-align:center; padding:12px 0; margin:4px 0; border-radius:8px;
    text-decoration:none; color:#333; font-weight:500; transition:0.2s; }
.sidebar a:hover, .sidebar a.active { background:#007bff; color:white; }

main { margin-left:220px; padding:20px; width:100%; }

header { background:#007bff; color:white; padding:16px; text-align:center;
    font-size:20px; font-weight:600; border-radius:10px; margin-bottom:20px; }

.reports-container { display:flex; flex-wrap:wrap; gap:20px; justify-content:center; }
.report-card { width:320px; background:white; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.1); overflow:hidden; }
.report-image { width:100%; height:180px; object-fit:cover; }

.status { font-weight:bold; padding:6px 10px; border-radius:6px; color:white; }
.Pending { background:#ff9800; }
.Reviewed { background:#2196F3; }
.Resolved { background:#4CAF50; }

.actions button { padding:8px 12px; border:none; border-radius:5px; cursor:pointer; font-weight:600; color:white; }
.btn-review { background:#007bff; }
.btn-resolve { background:#28a745; }
.btn-delete { background:#dc3545; }
</style>
</head>

<body>
<div class="sidebar">
    <a href="analytics.php">Dashboard</a>
    <a href="pond.php">Create Pond</a>
    <a href="admin_supplies.php">Inventory</a>
    <a href="activitylog.php">Activity Log</a>
    <a href="admin_reports.php" class="active">Reports</a>
    <a href="approval.php">Approval</a>
</div>

<main>
<header>Pond Reports</header>

<div class="filter-section" style="text-align:center;">
    <form method="GET">
        <select name="status" onchange="this.form.submit()">
            <option value="All" <?= $statusFilter==='All'?'selected':'' ?>>All</option>
            <option value="Pending" <?= $statusFilter==='Pending'?'selected':'' ?>>Pending</option>
            <option value="Reviewed" <?= $statusFilter==='Reviewed'?'selected':'' ?>>Reviewed</option>
            <option value="Resolved" <?= $statusFilter==='Resolved'?'selected':'' ?>>Resolved</option>
        </select>
    </form>
</div>

<div class="reports-container">
<?php if (empty($reports)): ?>
    <p>No reports available.</p>
<?php else: ?>
    <?php foreach ($reports as $r): ?>
        <?php
            if ($statusFilter !== "All" && $r["status"] !== $statusFilter) continue;
            $img = !empty($r["image"]) ? "http://127.0.0.1:8000/storage/".$r["image"] : "";
        ?>
        <div class="report-card">
            <?php if ($img): ?>
                <img src="<?= $img ?>" class="report-image">
            <?php endif; ?>

            <div class="report-details" style="padding:15px;">
                <h3 style="color:#007bff;">Pond: <?= $r["pond_id"] ?></h3>
                <p><strong>Reason:</strong> <?= $r["reason"] ?></p>
                <p><strong>Worker:</strong> <?= $r["worker_id"] ?></p>
                <p><strong>Date:</strong> <?= date("F j, Y, g:i a", strtotime($r["created_at"])) ?></p>
                <p class="status <?= $r["status"] ?>">Status: <?= $r["status"] ?></p>

                <div class="actions" style="margin-top:10px; display:flex; justify-content:space-between;">
                    <button class="btn-review" onclick="updateStatus(<?= $r['id'] ?>, 'Reviewed')">Review</button>
                    <button class="btn-resolve" onclick="updateStatus(<?= $r['id'] ?>, 'Resolved')">Resolve</button>
                    <button class="btn-delete" onclick="deleteReport(<?= $r['id'] ?>)">Delete</button>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<script>
const TOKEN = "<?= $api_token ?>";

function updateStatus(id, status) {
    fetch(`http://127.0.0.1:8000/api/reports/${id}`, {
        method: "PUT",
        headers: {
            "Authorization": "Bearer " + TOKEN,
            "Content-Type": "application/json"
        },
        body: JSON.stringify({ status })
    })
    .then(r => r.json())
    .then(d => { alert(d.message || "Updated!"); location.reload(); });
}

function deleteReport(id) {
    if (!confirm("Delete this report?")) return;

    fetch(`http://127.0.0.1:8000/api/reports/${id}`, {
        method: "DELETE",
        headers: { "Authorization": "Bearer " + TOKEN }
    })
    .then(r => r.json())
    .then(d => { alert(d.message || "Deleted!"); location.reload(); });
}
</script>

</body>
</html>
