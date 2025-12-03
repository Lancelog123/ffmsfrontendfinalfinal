<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

$apiBase = "http://127.0.0.1:8000/api";
$pond_id = $_GET['pond_id'] ?? die("❌ No pond selected.");
$sanctumToken = $_SESSION['token'] ?? die("❌ No API token found.");
$user_id = $_SESSION['user_id'] ?? die("❌ No user ID found.");

// ----------------------
// Helper function: GET
// ----------------------
function apiGet($url, $token) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token"
    ]);
    $resp = curl_exec($ch);
    if ($resp === false) {
        throw new Exception(curl_error($ch));
    }
    curl_close($ch);
    return json_decode($resp, true);
}

// Fetch stocking and harvest logs
try {
    $stockings = apiGet("$apiBase/stocking-logs?pond_id=$pond_id", $sanctumToken)['data'] ?? [];
    $harvests = apiGet("$apiBase/harvest-logs?pond_id=$pond_id", $sanctumToken)['data'] ?? [];
} catch (Exception $e) {
    die("❌ Failed to fetch data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Grow-Out Pond <?= htmlspecialchars($pond_id) ?></title>
<style>
body { font-family: Arial; padding: 20px; background: #f4f4f4; }
table { border-collapse: collapse; width: 100%; background: #fff; margin-top: 10px; }
th, td { border: 1px solid #333; padding: 8px; text-align: left; }
th { background: #555; color: #fff; }
button { padding: 6px 12px; cursor: pointer; border: none; border-radius: 4px; }
.harvest-btn { background: #3c8dbc; color: white; }
.delete-btn { background: #f44336; color: white; }
.add-btn { background: #4CAF50; color: white; margin-top: 10px; }
.modal { display: none; position: fixed; top: 0; left: 0; 
        width: 100%; height: 100%; background: rgba(0,0,0,0.5);
        justify-content: center; align-items: center; }
.modal-content { background: #fff; padding: 20px; border-radius: 5px; width: 320px; }
label { margin-top: 10px; display: block; }
input { width: 100%; padding: 6px; margin-top: 5px; }
.message { margin-top: 10px; padding: 10px; border-radius: 5px; }
.success { background: #c8e6c9; color: #256029; }
.error { background: #ffcdd2; color: #c62828; }
</style>
</head>
<body>

<h2>Grow-Out Pond <?= htmlspecialchars($pond_id) ?></h2>

<h3>Stocking (Available)</h3>
<?php if (!empty($stockings) && is_array($stockings)): ?>
<table id="stockTable">
<tr><th>ID</th><th>Species</th><th>Qty</th><th>Date</th><th>Actions</th></tr>
<?php foreach ($stockings as $s): ?>
<tr data-id="<?= $s['id'] ?>">
<td><?= htmlspecialchars($s['id'] ?? '-') ?></td>
<td><?= htmlspecialchars($s['species'] ?? '-') ?></td>
<td class="stock-qty"><?= htmlspecialchars($s['quantity'] ?? '-') ?></td>
<td><?= htmlspecialchars($s['action_date'] ?? '-') ?></td>
<td>
    <button class="harvest-btn" 
            data-id="<?= $s['id'] ?? 0 ?>" 
            data-species="<?= htmlspecialchars($s['species'] ?? '') ?>" 
            data-qty="<?= $s['quantity'] ?? 0 ?>">Harvest</button>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php else: ?>
<p>No available stocking.</p>
<?php endif; ?>

<button class="add-btn" id="addStockBtn">➕ Add Stock</button>

<h3>Harvested Logs</h3>
<table id="harvestTable">
<tr><th>ID</th><th>Species</th><th>Size</th><th>Qty</th><th>Unit Price</th><th>Total</th><th>Buyer</th><th>Date</th></tr>
<?php foreach ($harvests as $h): ?>
<tr>
<td><?= htmlspecialchars($h['id'] ?? '-') ?></td>
<td><?= htmlspecialchars($h['species'] ?? '-') ?></td>
<td><?= htmlspecialchars($h['size_inch'] ?? '-') ?> in</td>
<td><?= htmlspecialchars($h['fish_qty'] ?? '-') ?></td>
<td><?= htmlspecialchars($h['price_per_unit'] ?? '-') ?></td>
<td><?= htmlspecialchars($h['total_amount'] ?? '-') ?></td>
<td><?= htmlspecialchars($h['buyer_name'] ?? '-') ?></td>
<td><?= htmlspecialchars($h['created_at'] ?? '-') ?></td>
</tr>
<?php endforeach; ?>
</table>

<!-- ADD STOCK MODAL -->
<div class="modal" id="addStockModal">
<div class="modal-content">
<h3>Add New Stock</h3>
<form id="addStockForm">
<input type="hidden" name="pond_id" value="<?= htmlspecialchars($pond_id) ?>">
<label>Species:</label>
<input type="text" name="species" required>
<label>Qty:</label>
<input type="number" name="quantity" min="1" required>
<label>Date:</label>
<input type="date" name="action_date" required>
<button type="submit">Save Stock</button>
<button type="button" id="closeAddStock">Cancel</button>
</form>
<div id="addStockMessage"></div>
</div>
</div>

<!-- HARVEST MODAL -->
<div class="modal" id="harvestModal">
<div class="modal-content">
<h3>Harvest Stock</h3>
<form id="harvestForm">
<input type="hidden" name="stocking_id" id="harvestStockId">
<input type="hidden" name="type" value="grow_out">
<label>Species:</label>
<input type="text" id="harvestSpecies" readonly>
<label>Quantity to Harvest:</label>
<input type="number" name="fish_qty" id="harvestQty" min="1" required>
<label>Size (inch):</label>
<input type="number" name="size_inch" step="0.1" required>
<label>Price per Unit:</label>
<input type="number" name="price_per_unit" step="0.01" required>
<label>Buyer Name:</label>
<input type="text" name="buyer_name">
<button type="submit">Save Harvest</button>
<button type="button" id="closeHarvest">Cancel</button>
</form>
<div id="harvestMessage"></div>
</div>
</div>

<script>
// ------------------- ADD STOCK MODAL -------------------
const addStockModal = document.getElementById("addStockModal");
document.getElementById("addStockBtn").addEventListener("click", () => addStockModal.style.display = "flex");
document.getElementById("closeAddStock").addEventListener("click", () => addStockModal.style.display = "none");

document.getElementById("addStockForm").addEventListener("submit", async function(e){
    e.preventDefault();
    const formData = Object.fromEntries(new FormData(this));
    formData.user_id = <?= $user_id ?>;
    formData.action_type = "grow_out";

    try {
        const response = await fetch("<?= $apiBase ?>/stocking-logs", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Authorization": "Bearer <?= $sanctumToken ?>"
            },
            body: JSON.stringify(formData)
        });
        const data = await response.json();
        const msg = document.getElementById("addStockMessage");

        if (data.log) {
            msg.innerHTML = `<div class="message success">Stock added successfully!</div>`;
            setTimeout(() => location.reload(), 800);
        } else if (data.errors) {
            msg.innerHTML = `<div class="message error">${JSON.stringify(data.errors)}</div>`;
        } else if (data.error) {
            msg.innerHTML = `<div class="message error">${data.error}</div>`;
        } else {
            msg.innerHTML = `<div class="message error">Unknown error occurred.</div>`;
        }
    } catch (err) {
        alert("Failed to connect to API: " + err.message);
    }
});

// ------------------- HARVEST MODAL -------------------
const harvestModal = document.getElementById("harvestModal");
const harvestForm = document.getElementById("harvestForm");
const harvestMessage = document.getElementById("harvestMessage");

document.querySelectorAll(".harvest-btn").forEach(btn => {
    btn.addEventListener("click", () => {
        harvestModal.style.display = "flex";
        document.getElementById("harvestStockId").value = btn.dataset.id;
        document.getElementById("harvestSpecies").value = btn.dataset.species;
        document.getElementById("harvestQty").max = btn.dataset.qty;
        harvestMessage.innerHTML = '';
    });
});

document.getElementById("closeHarvest").addEventListener("click", () => {
    harvestModal.style.display = "none";
});

harvestForm.addEventListener("submit", async function(e){
    e.preventDefault();
    const formData = Object.fromEntries(new FormData(this));
    formData.pond_id = <?= $pond_id ?>;
    formData.user_id = <?= $user_id ?>;
    formData.species = document.getElementById("harvestSpecies").value;

    try {
        const response = await fetch("<?= $apiBase ?>/harvest-logs", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Authorization": "Bearer <?= $sanctumToken ?>"
            },
            body: JSON.stringify(formData)
        });
        const data = await response.json();

        if (data.harvest) {
            harvestMessage.innerHTML = `<div class="message success">Harvest saved!</div>`;
            // Update stock quantity in table
            const stockRow = document.querySelector(`#stockTable tr[data-id='${formData.stocking_id}']`);
            if (stockRow) {
                const qtyCell = stockRow.querySelector(".stock-qty");
                qtyCell.textContent = Math.max(0, qtyCell.textContent - formData.fish_qty);
            }
            setTimeout(() => harvestModal.style.display = "none", 800);
        } else if (data.errors) {
            harvestMessage.innerHTML = `<div class="message error">${JSON.stringify(data.errors)}</div>`;
        } else if (data.error) {
            harvestMessage.innerHTML = `<div class="message error">${data.error}</div>`;
        } else {
            harvestMessage.innerHTML = `<div class="message error">Unknown error occurred.</div>`;
        }
    } catch (err) {
        alert("Failed to connect to API: " + err.message);
    }
});
</script>

</body>
</html>
