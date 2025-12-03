<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
$token = $_SESSION['token'] ?? '';
if (!$token) die("❌ No API token found.");

// --------------------
// Helper: GET JSON from API
// --------------------
function apiGet($url, $token){
    $opts = ["http"=>["header"=>"Authorization: Bearer $token\r\n","method"=>"GET"]];
    $context = stream_context_create($opts);
    $resp = @file_get_contents($url, false, $context);
    return $resp ? json_decode($resp,true)['data'] ?? [] : [];
}

// Fetch ponds, tasks, and assignments
$ponds = apiGet("http://127.0.0.1:8000/api/ponds/all", $token);
$tasks = apiGet("http://127.0.0.1:8000/api/tasks", $token);
$pond_tasks = apiGet("http://127.0.0.1:8000/api/pond_tasks", $token);

// Map assigned ponds to tasks
foreach ($tasks as &$task) {
    $task['ponds'] = [];
    foreach ($pond_tasks as $pt) {
        if ($pt['task_id'] == $task['id']) {
            foreach ($ponds as $p) {
                if ($p['id'] == $pt['pond_id']) {
                    $task['ponds'][] = $p;
                    break;
                }
            }
        }
    }
}

$message = "";

// --------------------
// Handle Create Task
// --------------------
if (isset($_POST['create_task'])) {
    $data = [
        'title' => $_POST['title'] ?? '',
        'type'  => $_POST['type'] ?? '',
        'remarks'=> $_POST['remarks'] ?? ''
    ];
    $ch = curl_init("http://127.0.0.1:8000/api/tasks");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => ["Content-Type: application/json", "Authorization: Bearer $token"],
        CURLOPT_RETURNTRANSFER => true
    ]);
    $result = curl_exec($ch);
    curl_close($ch);
    $decoded = json_decode($result,true);
    $message = $decoded['message'] ?? "✅ Task created!";

    // Refresh tasks and assignments
    $tasks = apiGet("http://127.0.0.1:8000/api/tasks", $token);
    $pond_tasks = apiGet("http://127.0.0.1:8000/api/pond_tasks", $token);
    foreach ($tasks as &$task) {
        $task['ponds'] = [];
        foreach ($pond_tasks as $pt) {
            if ($pt['task_id'] == $task['id']) {
                foreach ($ponds as $p) {
                    if ($p['id'] == $pt['pond_id']) {
                        $task['ponds'][] = $p;
                        break;
                    }
                }
            }
        }
    }
}

// --------------------
// Handle Assign Task
// --------------------
if (isset($_POST['assign_task'])) {
    $data = [
        'task_id' => intval($_POST['task_id']),
        'pond_ids' => array_map('intval', $_POST['pond_ids'] ?? [])
    ];
    $ch = curl_init("http://127.0.0.1:8000/api/tasks/assign");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => ["Content-Type: application/json", "Authorization: Bearer $token"],
        CURLOPT_RETURNTRANSFER => true
    ]);
    $result = curl_exec($ch);
    curl_close($ch);
    $decoded = json_decode($result,true);
    $message = $decoded['message'] ?? "✅ Task assigned!";

    // Refresh tasks and assignments
    $tasks = apiGet("http://127.0.0.1:8000/api/tasks", $token);
    $pond_tasks = apiGet("http://127.0.0.1:8000/api/pond_tasks", $token);
    foreach ($tasks as &$task) {
        $task['ponds'] = [];
        foreach ($pond_tasks as $pt) {
            if ($pt['task_id'] == $task['id']) {
                foreach ($ponds as $p) {
                    if ($p['id'] == $pt['pond_id']) {
                        $task['ponds'][] = $p;
                        break;
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Task Management</title>
<style>
body { font-family: Arial; background:#f4f7fa; padding:20px; }
.container { max-width:1200px; margin:auto; }
h1 { text-align:center; color:#0077b6; margin-bottom:20px; }
.alert { padding:10px; border-radius:5px; margin-bottom:15px; color:#155724; background:#d4edda; }
button { padding:6px 12px; border:none; border-radius:5px; cursor:pointer; }
.create-btn { background:#0077b6;color:#fff; margin-bottom:15px; }
.assign-btn { background:#28a745;color:#fff; }
table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; }
th, td { padding:10px; border-bottom:1px solid #ddd; text-align:left; }
th { background:#0077b6; color:#fff; }
.modal { display:none; position:fixed; top:0; left:0;width:100%;height:100%;background:rgba(0,0,0,0.5); justify-content:center; align-items:center; }
.modal-content { background:#fff; padding:20px; border-radius:10px; width:400px; max-width:90%; position:relative; }
.modal-content label{display:block; margin-top:10px; font-weight:bold;}
.modal-content input, .modal-content select, .modal-content textarea { width:100%; padding:8px; margin-top:5px; border-radius:5px; border:1px solid #ccc; }
.close-btn { background:#dc3545;color:#fff; position:absolute; top:10px; right:10px; border:none; border-radius:50%; width:25px; height:25px; cursor:pointer; }
</style>
</head>
<body>
<div class="container">
    <h1>Admin Task Management</h1>
    <?php if($message): ?>
        <div class="alert"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <button class="create-btn" onclick="openModal('create')">➕ Create New Task</button>

    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Type</th>
                <th>Remarks</th>
                <th>Assigned Ponds</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($tasks as $task): ?>
            <tr>
                <td><?= htmlspecialchars($task['title']) ?></td>
                <td><?= htmlspecialchars($task['type']) ?></td>
                <td><?= htmlspecialchars($task['remarks'] ?? '') ?></td>
                <td>
                    <?= !empty($task['ponds']) ? htmlspecialchars(implode(', ', array_column($task['ponds'], 'name'))) : 'None' ?>
                </td>
                <td>
                    <button class="assign-btn" onclick="openAssignModal(<?= $task['id'] ?>, <?= htmlspecialchars(json_encode(array_column($task['ponds'], 'id'))) ?>)">Assign</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Create Task Modal -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal('create')">✖</button>
            <h3>Create New Task</h3>
            <form method="POST">
                <input type="hidden" name="create_task" value="1">
                <label>Title:</label>
                <input type="text" name="title" required>
                <label>Type:</label>
                <select name="type" required>
                    <option value="feeding">Feeding</option>
                    <option value="medication">Medication</option>
                    <option value="maintenance">Maintenance</option>
                    <option value="other">Other</option>
                </select>
                <label>Remarks:</label>
                <textarea name="remarks"></textarea>
                <button type="submit" class="create-btn">Create Task</button>
            </form>
        </div>
    </div>

    <!-- Assign Task Modal -->
    <div id="assignModal" class="modal">
        <div class="modal-content">
            <button class="close-btn" onclick="closeModal('assign')">✖</button>
            <h3>Assign Task to Ponds</h3>
            <form method="POST">
                <input type="hidden" name="assign_task" value="1">
                <input type="hidden" name="task_id" id="assignTaskId" value="">
                <label>Select Ponds:</label>
                <select name="pond_ids[]" id="pondSelect" multiple required>
                    <?php foreach($ponds as $pond): ?>
                        <option value="<?= $pond['id'] ?>"><?= htmlspecialchars($pond['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="assign-btn">Assign Task</button>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(type){document.getElementById(type+'Modal').style.display='flex';}
function closeModal(type){document.getElementById(type+'Modal').style.display='none';}

// Open assign modal and pre-select assigned ponds
function openAssignModal(taskId, assignedPonds){
    document.getElementById('assignTaskId').value = taskId;
    let select = document.getElementById('pondSelect');
    for (let option of select.options) {
        option.selected = assignedPonds.includes(parseInt(option.value));
    }
    openModal('assign');
}
</script>
</body>
</html>
