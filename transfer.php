<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

// Worker info
$worker_id = $_SESSION['user_id'];
$token     = $_SESSION['token'];
$apiBase   = "http://127.0.0.1:8000/api";

// cURL GET with token
function apiGet($url, $token) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        "Accept: application/json"
    ]);
    $response = curl_exec($ch);
    $info = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($info >= 400) {
        return ['error' => "HTTP $info"];
    }

    return json_decode($response, true);
}

// Fetch assigned ponds
$assignedPondsResp = apiGet("$apiBase/assignments/worker/$worker_id", $token);
$assignedPonds = $assignedPondsResp['data'] ?? [];

// Handle Transfer POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $from_pond_id = $_POST['from_pond_id'];
    $to_net_id    = $_POST['to_net_id'];
    $quantity     = (int)$_POST['quantity'];

    $payload = [
        'user_id'      => $worker_id,
        'from_pond_id' => $from_pond_id,
        'from_net_id'  => null,
        'to_net_id'    => $to_net_id,
        'quantity'     => $quantity
    ];

    $ch = curl_init("$apiBase/transfer-logs");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        "Content-Type: application/json",
        "Accept: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    $result = json_decode(curl_exec($ch), true);
    curl_close($ch);

    if (isset($result['transfer']['id'])) $success = "✅ Transfer successful!";
    else $error = "❌ Transfer failed. Response: " . json_encode($result);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Transfer Fingerlings</title>
<style>
body { font-family: Arial, sans-serif; padding: 40px; background: #f4f4f4; }
.container { background: #fff; padding: 25px; border-radius: 12px; max-width: 500px; margin: auto; box-shadow: 0 8px 20px rgba(0,0,0,0.1);}
label { display: block; margin-top: 12px; font-weight: bold;}
input, select, button { width: 100%; padding: 10px; margin-top: 6px; border-radius: 6px; border: 1px solid #ccc; }
button { background-color: #3c8dbc; color: white; border: none; cursor: pointer; margin-top: 15px;}
.success { color: green; }
.error { color: red; }
</style>
</head>
<body>
<div class="container">
<h2>Transfer Fingerlings</h2>

<?php if(isset($success)) echo "<p class='success'>$success</p>"; ?>
<?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>

<form method="POST">
    <label>From Pond:</label>
    <select name="from_pond_id" required>
        <option value="">-- Select Pond --</option>
        <?php foreach($assignedPonds as $assign): ?>
            <option value="<?= $assign['pond']['id'] ?>">
                <?= htmlspecialchars($assign['pond']['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label>To Pond / Net:</label>
    <select name="to_net_id" required>
        <option value="">-- Select Target Net --</option>
        <?php
        foreach($assignedPonds as $assign) {
            $pondId = $assign['pond']['id'];
            $netsResp = apiGet("$apiBase/nets?pond_id=$pondId", $token);
            $nets = $netsResp['data']['data'] ?? [];
            foreach($nets as $net) {
                echo "<option value='{$net['id']}'>"
                    . htmlspecialchars($assign['pond']['name']) . " / "
                    . htmlspecialchars($net['identifier']) . " (Qty: {$net['quantity']})"
                    . "</option>";
            }
        }
        ?>
    </select>

    <label>Quantity to Transfer:</label>
    <input type="number" name="quantity" min="1" required>

    <button type="submit">Confirm Transfer</button>
</form>
</div>
</body>
</html>
