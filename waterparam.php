<?php
session_start();

// Only workers can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$worker_id = $_SESSION['user_id'];

if (!isset($_GET['pond_id'])) {
    die("No pond selected.");
}

$pond_id = $_GET['pond_id'];

// GET pond details
$pond_data = @file_get_contents("http://127.0.0.1:8000/api/ponds/$pond_id");
$pond = $pond_data ? json_decode($pond_data, true)['pond'] : null;

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        "pond_id" => $pond_id,
        "week" => $_POST['week'],
        "month" => $_POST['month'],
        "temperature" => $_POST['temperature'],
        "ph" => $_POST['ph'],
        "do" => $_POST['do'],
        "nitrate" => $_POST['nitrate']
    ];

    $api_url = "http://127.0.0.1:8000/api/water-parameters";

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $result = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status == 201) {
        $message = "<p class='success'>Water parameter saved!</p>";
    } else {
        $message = "<p class='error'>Error saving water parameter.</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Enter Water Quality</title>
<style>
body {
    font-family: Poppins, sans-serif;
    background: #eef2f7;
    margin: 0;
    padding: 0;
}

.container {
    width: 450px;
    margin: 40px auto;
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

h2 {
    text-align: center;
    color: #333;
}

.pond-info {
    background: #007BFF;
    padding: 10px;
    color: white;
    border-radius: 8px;
    text-align: center;
    margin-bottom: 20px;
}

label {
    font-weight: 500;
    margin-top: 10px;
    display: block;
}

input, select {
    width: 100%;
    padding: 10px;
    border-radius: 7px;
    border: 1px solid #ccc;
    margin-top: 5px;
    margin-bottom: 15px;
}

button {
    width: 100%;
    padding: 12px;
    background: #28a745;
    color: white;
    border: none;
    font-size: 16px;
    border-radius: 8px;
    cursor: pointer;
}
button:hover {
    background: #218838;
}

.success { color: green; text-align:center; }
.error { color: red; text-align:center; }
</style>
</head>
<body>

<div class="container">

<h2>Water Quality Entry</h2>

<?php if ($pond): ?>
<div class="pond-info">
    <b>Pond:</b> <?= htmlspecialchars($pond['name']) ?>  
    <br>
   
</div>
<?php endif; ?>

<?= $message ?>

<form method="POST">

    <input type="hidden" name="pond_id" value="<?= $pond_id ?>">

    <label>Month:</label>
    <select name="month" required>
        <?php for ($m=1; $m<=12; $m++): ?>
            <option value="<?= $m ?>">Month <?= $m ?></option>
        <?php endfor; ?>
    </select>

    <label>Week:</label>
    <select name="week" required>
        <?php for ($w=1; $w<=5; $w++): ?>
            <option value="<?= $w ?>">Week <?= $w ?></option>
        <?php endfor; ?>
    </select>

    <label>Temperature (°C):</label>
    <input type="number" step="0.1" name="temperature" required>

    <label>pH Level:</label>
    <input type="number" step="0.1" name="ph" required>

    <label>Dissolved Oxygen (mg/L):</label>
    <input type="number" step="0.1" name="do" required>

    <label>Nitrate:</label>
    <input type="number" step="0.1" name="nitrate">

    <button type="submit">Save Water Parameter</button>

</form>

</div>

</body>
</html>
