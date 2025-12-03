<?php
session_start();

// ✅ Only allow worker access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker' || !isset($_SESSION['token'])) {
    header("Location: login.php");
    exit();
}

$worker_id = $_SESSION['user_id'];
$worker_name = $_SESSION['fullname'];
$api_token = $_SESSION['token'];

$api_url = "http://127.0.0.1:8000/api/reports";

// --- Fetch reports from API ---
$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $api_token",
    "Accept: application/json"
]);
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

$reports = [];

if ($response && $httpcode === 200) {
    $decoded = json_decode($response, true);
    if (isset($decoded['data']) && is_array($decoded['data'])) {
        $reports = $decoded['data'];
    }
}

// --- Filter reports for this worker ---
$myReports = array_filter($reports, function($report) use ($worker_id) {
    return isset($report['worker_id']) && $report['worker_id'] == $worker_id;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Reports - Worker Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
/* ... Keep your CSS from previous code ... */
body { font-family: 'Poppins', sans-serif; background: #eef2f7; margin:0; padding:0; }
header { background: #007BFF; color: white; padding: 15px 30px; font-size:22px; font-weight:600; text-align:center; }
.reports-container { display:flex; flex-wrap:wrap; justify-content:center; gap:20px; margin:20px; }
.report-card { background:white; border-radius:12px; width:320px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.1); }
.report-card img { width:100%; height:180px; object-fit:cover; background:#dcdcdc; }
.report-info { padding:15px; }
.status { font-weight:600; padding:6px 12px; border-radius:6px; font-size:13px; display:inline-block; }
.Pending { background:#ffb84d;color:#fff;} .Reviewed { background:#4da6ff;color:#fff;} .Resolved { background:#5cd65c;color:#fff;}
.no-report { text-align:center; margin-top:30px; font-style:italic; color:#555; font-size:16px;}
</style>
</head>
<body>

<header>My Reports</header>

<div class="reports-container">
<?php if (!empty($myReports)): ?>
    <?php foreach ($myReports as $report): ?>
        <div class="report-card" data-status="<?php echo htmlspecialchars($report['status']); ?>">
            <?php if (!empty($report['image'])): ?>
                <img src="http://127.0.0.1:8000/storage/<?php echo $report['image']; ?>" alt="Report Image">
            <?php endif; ?>
            <div class="report-info">
                <p><strong>Pond ID:</strong> <?php echo htmlspecialchars($report['pond_id']); ?></p>
                <p><strong>Reason:</strong> <?php echo htmlspecialchars($report['reason']); ?></p>
                <p><strong>Date Submitted:</strong> <?php echo date("F j, Y, g:i a", strtotime($report['created_at'])); ?></p>
                <p><strong>Status:</strong> <span class="status <?php echo htmlspecialchars($report['status']); ?>"><?php echo htmlspecialchars($report['status']); ?></span></p>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p class="no-report">You have not submitted any reports yet.</p>
<?php endif; ?>
</div>

</body>
</html>
