<?php
session_start();

// Ensure worker is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$worker_name = $_SESSION['fullname'] ?? 'Worker';
$worker_id = $_SESSION['user_id'] ?? 0;
$token = $_SESSION['token'] ?? ''; // Make sure API token is stored in session

// --------------------
// Helper for GET requests with Bearer token
// --------------------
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

// --------------------
// Fetch all ponds
// --------------------
$pondsData = apiGet("http://127.0.0.1:8000/api/ponds/all", $token);
$ponds = $pondsData['data'] ?? [];

// --------------------
// Selected pond
// --------------------
$selected_pond_id = $_GET['pond_id'] ?? null;
$selected_pond_name = '';
$tasks = [];

if ($selected_pond_id) {
    // Fetch tasks for this worker in the selected pond
    $tasksData = apiGet("http://127.0.0.1:8000/api/tasks/ponds?pond_id={$selected_pond_id}&user_id={$worker_id}", $token);
    $tasks = $tasksData['data'] ?? [];

    // Get pond name
    foreach ($ponds as $p) {
        if (($p['id'] ?? 0) == $selected_pond_id) {
            $selected_pond_name = $p['name'] ?? 'Unknown Pond';
            break;
        }
    }
}

// --------------------
// Handle "Mark as Done"
// --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pond_task_id'])) {
    $pond_task_id = intval($_POST['pond_task_id']);
    $ch = curl_init("http://127.0.0.1:8000/api/tasks/{$pond_task_id}/status");
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: Bearer $token"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['status' => 'completed']));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);

    // Refresh page
    header("Location: ".$_SERVER['PHP_SELF']."?pond_id={$selected_pond_id}");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Worker Pond Tasks</title>
<style>
body { font-family: Arial; background: #f4f7fa; padding: 20px; }
h1, h2 { color: #0077b6; }
.container { max-width: 900px; margin: auto; }
.ponds { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
.pond-card { background: #fff; padding: 15px; border-radius: 10px; cursor: pointer; flex: 1 0 120px; text-align: center; box-shadow: 0 2px 6px rgba(0,0,0,0.1); text-decoration: none; color: #0077b6; }
.pond-card:hover { background: #0077b6; color: #fff; }
.task-card { background: #fff; border-radius: 10px; padding: 15px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.task-card h3 { margin: 0 0 8px; color: #0077b6; }
.task-card p { margin: 5px 0; }
.status { font-weight: bold; padding: 3px 8px; border-radius: 6px; }
.status.pending { background: #ffb84d; color: #fff; }
.status.completed { background: #5cd65c; color: #fff; }
button { margin-top: 5px; padding: 5px 10px; border-radius: 5px; background: #0077b6; color: #fff; border: none; cursor: pointer; }
button:hover { background: #005f8f; }
</style>
</head>
<body>
<div class="container">
<h1>👷 Welcome, <?= htmlspecialchars($worker_name); ?></h1>

<div class="ponds">
<?php foreach ($ponds as $pond): ?>
    <a class="pond-card" href="?pond_id=<?= $pond['id'] ?? 0; ?>">
        <?= htmlspecialchars($pond['name'] ?? 'Unnamed Pond'); ?>
    </a>
<?php endforeach; ?>
</div>

<?php if ($selected_pond_id): ?>
    <h2>Tasks for Pond: <?= htmlspecialchars($selected_pond_name); ?></h2>

    <?php if (empty($tasks)): ?>
        <p>No tasks assigned to this pond yet.</p>
    <?php else: ?>
        <?php foreach ($tasks as $task): ?>
            <div class="task-card">
                <h3><?= htmlspecialchars($task['task']['title'] ?? 'No Title'); ?></h3>
                <p><strong>Remarks:</strong> <?= htmlspecialchars($task['task']['remarks'] ?? '-'); ?></p>
                <p><strong>Type:</strong> <?= htmlspecialchars(ucfirst($task['task']['type'] ?? '-')); ?></p>
                <p><strong>Status:</strong>
                    <span class="status <?= htmlspecialchars($task['status'] ?? 'pending'); ?>">
                        <?= ucfirst($task['status'] ?? 'Pending'); ?>
                    </span>
                </p>

                <?php if (($task['status'] ?? 'pending') !== 'completed'): ?>
                    <form method="POST">
                        <input type="hidden" name="pond_task_id" value="<?= $task['id'] ?? 0; ?>">
                        <button type="submit">Mark as Done ✅</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>

</div>
</body>
</html>
