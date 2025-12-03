<?php
session_start();

// --- Only allow worker access ---
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker' || !isset($_SESSION['token'])) {
    header("Location: login.php");
    exit();
}

$api_token = $_SESSION['token'];


$worker_id = $_SESSION['user_id'];
$worker_name = $_SESSION['fullname'];


$ponds = [];
$message = "";

// --- Fetch ponds assigned to this worker ---
$api_url = "http://127.0.0.1:8000/api/ponds?worker_id=$worker_id";

$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $api_token",
    "Accept: application/json"
]);
$response = curl_exec($ch);
curl_close($ch);

if ($response) {
    $decoded = json_decode($response, true);
    if (isset($decoded['data'])) {
        $ponds = $decoded['data'];
    }
}

// --- Handle form submission ---
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $pond_id = $_POST['pond_id'];
    $reason = $_POST['reason'];
    $image = $_FILES['image'] ?? null;

    $report_api = "http://127.0.0.1:8000/api/reports";

    $ch = curl_init($report_api);

    if ($image && $image['tmp_name']) {
        $cfile = new CURLFile($image['tmp_name'], $image['type'], $image['name']);
        $data = [
            'pond_id' => $pond_id,
            'worker_id' => $worker_id,
            'reason' => $reason,
            'image' => $cfile
        ];
    } else {
        $data = [
            'pond_id' => $pond_id,
            'worker_id' => $worker_id,
            'reason' => $reason
        ];
    }

    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $api_token",
        "Accept: application/json"
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        $message = "Error: " . htmlspecialchars($error);
    } else {
        $decoded = json_decode($response, true);
        $message = $decoded['message'] ?? "Report submitted successfully!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🐟 Fish Health Report</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background: #eef2f7; display:flex; justify-content:center; align-items:center; min-height:100vh; margin:0; }
.container { background:#fff; padding:30px; border-radius:12px; box-shadow:0 6px 20px rgba(0,0,0,0.1); width:420px; }
h1 { text-align:center; color:#007BFF; margin-bottom:20px; font-weight:600; }
label { display:block; margin-top:15px; font-weight:500; color:#333; }
select, textarea, input[type="file"] { width:100%; padding:10px; margin-top:6px; border:1px solid #ccc; border-radius:6px; font-size:14px; }
button { margin-top:20px; width:100%; background:#007BFF; color:white; padding:12px; border:none; border-radius:6px; cursor:pointer; font-size:16px; font-weight:500; transition:0.3s; }
button:hover { background:#0056b3; }
.alert { background-color:#e3f2fd; border:1px solid #2196F3; color:#0d47a1; padding:10px; border-radius:6px; margin-bottom:10px; text-align:center; font-weight:500; }
.footer { text-align:center; font-size:13px; color:#555; margin-top:15px; }
</style>
</head>
<body>

<div class="container">
    <h1>Submit Report</h1>

    <?php if (!empty($message)): ?>
        <div class="alert"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <label for="pond_id">Select Pond:</label>
        <select name="pond_id" required>
            <option value="">-- Choose Pond --</option>
            <?php if (!empty($ponds)): ?>
                <?php foreach ($ponds as $pond): ?>
                    <option value="<?php echo $pond['id']; ?>">
                        <?php echo htmlspecialchars($pond['name']); ?> (<?php echo htmlspecialchars($pond['type'] . ' / ' . $pond['category']); ?>)
                    </option>
                <?php endforeach; ?>
            <?php else: ?>
                <option value="">-- No Ponds Assigned --</option>
            <?php endif; ?>
        </select>

        <label for="reason">Describe the Issue:</label>
        <textarea name="reason" rows="4" placeholder="Example: Fish showing white spots or weak swimming..." required></textarea>

        <label for="image">Attach Image (optional):</label>
        <input type="file" name="image" accept="image/*">

        <button type="submit">Submit Report</button>
    </form>

    <div class="footer">
        Logged in as: <strong><?php echo htmlspecialchars($worker_name); ?></strong>
    </div>
</div>

</body>
</html>
