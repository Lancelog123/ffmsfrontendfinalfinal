<?php
session_start();

// Only workers can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'worker') {
    header("Location: login.php");
    exit();
}

// API base and token
$apiBase = "http://127.0.0.1:8000/api";
$token = $_SESSION['token'] ?? '';

// Check pond_id
if (!isset($_GET['pond_id'])) die("❌ No pond selected.");
$pond_id = intval($_GET['pond_id']);

// Helper function for API GET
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

// Fetch nets for this pond
// Fetch all nets for this pond (paginated)
$netsData = apiGet("$apiBase/nets?pond_id=$pond_id", $token);

// Get the actual nets array
$nets = $netsData['data']['data'] ?? [];

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Nets for Pond <?= $pond_id ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Poppins', sans-serif; background: #f5f5f5; padding: 20px; }
h2 { margin-bottom: 20px; color: #333; text-align: center; }
button { cursor: pointer; border: none; border-radius: 6px; font-weight: 500; padding: 8px 12px; transition: all 0.2s; }
.add-btn { background-color: #007BFF; color: white; margin-bottom: 20px; display: inline-block; }
.add-btn:hover { background-color: #0056b3; }
.stock-btn { background-color: #28a745; color: white; margin-right: 5px; }
.stock-btn:hover { background-color: #218838; }
.harvest-btn { background-color: #ffc107; color: white; }
.harvest-btn:hover { background-color: #e0a800; }
table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
th, td { padding: 12px; text-align: left; }
th { background-color: #007BFF; color: #fff; }
td { border-bottom: 1px solid #eee; }
tr:last-child td { border-bottom: none; }
.modal { display: none; position: fixed; z-index: 999; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); justify-content: center; align-items: center; }
.modal-content { background: #fff; padding: 20px; border-radius: 10px; width: 400px; max-width: 90%; position: relative; box-shadow: 0 8px 20px rgba(0,0,0,0.2); animation: fadeIn 0.3s ease; }
.modal-content h3 { margin-bottom: 15px; color: #333; }
.close { position: absolute; top: 10px; right: 15px; font-size: 28px; font-weight: bold; cursor: pointer; color: #aaa; transition: color 0.2s; }
.close:hover { color: #000; }
.modal-content input, .modal-content select, .modal-content button { width: 100%; margin-bottom: 10px; padding: 8px; border-radius: 5px; border: 1px solid #ccc; font-size: 14px; }
.modal-content button { background: #007BFF; color: #fff; border: none; cursor: pointer; transition: background 0.2s; }
.modal-content button:hover { background: #0056b3; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
.message { margin-top: 10px; padding: 10px; border-radius: 5px; }
.success { background: #c8e6c9; color: #256029; }
.error { background: #ffcdd2; color: #c62828; }
</style>
</head>
<body>

<h2>Nets for Pond <?= $pond_id ?></h2>

<button class="add-btn" id="openAddNet">➕ Add Net</button>

<table>
<tr>
    <th>ID</th>
    <th>Identifier</th>
    <th>Quantity</th>
    <th>Actions</th>
</tr>
<?php foreach ($nets as $net): ?>
<tr data-net-id="<?= $net['id'] ?>" data-net-identifier="<?= htmlspecialchars($net['identifier']) ?>" data-net-quantity="<?= $net['quantity'] ?>">
    <td><?= $net['id'] ?></td>
    <td><?= htmlspecialchars($net['identifier']) ?></td>
    <td><?= $net['quantity'] ?></td>
    <td>
        <button class="stock-btn">Stock</button>
        <button class="harvest-btn">Harvest</button>
    </td>
</tr>
<?php endforeach; ?>
</table>

<!-- Add Net Modal -->
<div class="modal" id="addNetModal">
    <div class="modal-content">
        <span class="close" id="closeAddNet">&times;</span>
        <h3>Add Net</h3>
        <form id="addNetForm">
            <label>Identifier:</label>
            <input type="text" name="identifier" required>
            <label>Quantity:</label>
            <input type="number" name="quantity" min="0" value="0" required>
            <button type="submit">Save Net</button>
        </form>
        <div id="addNetMessage"></div>
    </div>
</div>

<!-- Stock Modal -->
<div class="modal" id="stockModal">
    <div class="modal-content">
        <span class="close" id="closeStock">&times;</span>
        <h3>Stock Net</h3>
        <form id="stockForm">
            <input type="hidden" name="net_id" id="stockNetId">
            <input type="hidden" name="pond_id" value="<?= $pond_id ?>">
            <input type="hidden" name="user_id" value="<?= $_SESSION['user_id'] ?>">
            <label>Species:</label>
            <input type="text" name="species" id="stockSpecies" required>
            <label>Quantity:</label>
            <input type="number" name="quantity" min="1" required>
            <label>Hapa Name (optional):</label>
            <input type="text" name="hapa_name">
            <button type="submit">Save Stock</button>
        </form>
        <div id="stockMessage"></div>
    </div>
</div>

<!-- Harvest Modal -->
<div class="modal" id="harvestModal">
    <div class="modal-content">
        <span class="close" id="closeHarvest">&times;</span>
        <h3>Harvest Net</h3>
        <form id="harvestForm">
            <input type="hidden" name="net_id" id="harvestNetId">
            <input type="hidden" name="pond_id" value="<?= $pond_id ?>">
            <input type="hidden" name="type" id="harvestType">
            <label>Species:</label>
            <input type="text" name="species" id="harvestSpecies" readonly>
            <label>Quantity (max):</label>
            <input type="number" name="fish_qty" id="harvestQty" min="1" required>
            <label>Size (inch):</label>
            <input type="number" step="0.1" name="size_inch" required>
            <label>Price/unit:</label>
            <input type="number" step="0.01" name="price_per_unit" min="0" required>
            <label>Buyer (optional):</label>
            <input type="text" name="buyer_name">
            <div>Total Amount: <span id="harvestTotal">0</span></div>
            <button type="submit">Save Harvest</button>
        </form>
        <div id="harvestMessage"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const token = "<?= $token ?>";

    // --- Add Net ---
    const addModal = document.getElementById('addNetModal');
    const openAddBtn = document.getElementById('openAddNet');
    const closeAddBtn = document.getElementById('closeAddNet');
    if(openAddBtn && closeAddBtn && addModal) {
        openAddBtn.onclick = () => addModal.style.display = 'flex';
        closeAddBtn.onclick = () => addModal.style.display = 'none';
    }

    document.getElementById('addNetForm').onsubmit = async e => {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(e.target).entries());
        data.pond_id = <?= $pond_id ?>;
        const res = await fetch('<?= $apiBase ?>/nets', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + token },
            body: JSON.stringify(data)
        });
        const result = await res.json();
        const msg = document.getElementById('addNetMessage');
        if(result.net) msg.innerHTML = '<div class="message success">✅ Net added!</div>';
        else if(result.errors) msg.innerHTML = '<div class="message error">' + JSON.stringify(result.errors) + '</div>';
        else msg.innerHTML = '<div class="message error">❌ Failed</div>';
        setTimeout(()=>location.reload(),1000);
    };

    // --- Stock ---
    const stockModal = document.getElementById('stockModal');
    const stockForm = document.getElementById('stockForm');
    const stockMsg = document.getElementById('stockMessage');
    const closeStockBtn = document.getElementById('closeStock');
    if(closeStockBtn && stockModal) closeStockBtn.onclick = () => stockModal.style.display = 'none';

    document.querySelectorAll('.stock-btn').forEach(btn => {
    btn.onclick = () => {
        const row = btn.closest('tr');
        if(!row) return;
        stockForm.net_id.value = row.dataset.netId || '';
        stockForm.species.value = ''; // <-- let user enter species
        stockForm.quantity.value = 1;
        stockForm.hapa_name.value = '';
        stockMsg.innerHTML = '';
        stockModal.style.display = 'flex';
    };
});


    stockForm.onsubmit = async e => {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(stockForm).entries());
        data.action_type = 'stock';
        data.action_date = new Date().toISOString().slice(0,10);
        const res = await fetch('<?= $apiBase ?>/stocking-logs', {
            method:'POST',
            headers:{ 'Content-Type':'application/json', 'Authorization':'Bearer '+token },
            body: JSON.stringify(data)
        });
        const result = await res.json();
        if(result.log) stockMsg.innerHTML=`<div class="message success">✅ Stocked ${result.log.quantity} ${result.log.species}</div>`;
        else if(result.errors) stockMsg.innerHTML=`<div class="message error">${JSON.stringify(result.errors)}</div>`;
        else stockMsg.innerHTML=`<div class="message error">❌ ${result.message||'Failed'}</div>`;
        setTimeout(()=>location.reload(),1000);
    };

    // --- Harvest ---
    const harvestModal = document.getElementById('harvestModal');
    const harvestForm = document.getElementById('harvestForm');
    const harvestMsg = document.getElementById('harvestMessage');
    const harvestTotal = document.getElementById('harvestTotal');
    const harvestSpecies = document.getElementById('harvestSpecies');
    const harvestType = document.getElementById('harvestType');
    const closeHarvestBtn = document.getElementById('closeHarvest');
    if(closeHarvestBtn && harvestModal) closeHarvestBtn.onclick = () => harvestModal.style.display = 'none';

    document.querySelectorAll('.harvest-btn').forEach(btn => {
        btn.onclick = () => {
            const row = btn.closest('tr');
            if(!row) return;
            harvestForm.net_id.value = row.dataset.netId || '';
            harvestSpecies.value = row.dataset.netIdentifier || '';
            harvestForm.fish_qty.max = row.dataset.netQuantity || 0;
            harvestForm.fish_qty.value = row.dataset.netQuantity || 0;
            harvestForm.price_per_unit.value = 0;
            harvestType.value = 'fingerlings';
            harvestTotal.innerText = '0';
            harvestMsg.innerHTML = '';
            harvestModal.style.display = 'flex';
        };
    });

    function updateTotal() {
        const qty = parseFloat(harvestForm.fish_qty.value)||0;
        const price = parseFloat(harvestForm.price_per_unit.value)||0;
        harvestTotal.innerText = (qty*price).toFixed(2);
    }
    harvestForm.fish_qty.addEventListener('input', updateTotal);
    harvestForm.price_per_unit.addEventListener('input', updateTotal);

    harvestForm.onsubmit = async e => {
        e.preventDefault();
        const data = Object.fromEntries(new FormData(harvestForm).entries());
        data.type = harvestType.value;
        const res = await fetch('<?= $apiBase ?>/harvest-logs', {
            method:'POST',
            headers:{ 'Content-Type':'application/json', 'Authorization':'Bearer '+token },
            body: JSON.stringify(data)
        });
        const result = await res.json();
        if(result.harvest) harvestMsg.innerHTML=`<div class="message success">✅ Harvested ${result.harvest.fish_qty} fish! Total: ${result.harvest.total_amount}</div>`;
        else if(result.errors) harvestMsg.innerHTML=`<div class="message error">${JSON.stringify(result.errors)}</div>`;
        else harvestMsg.innerHTML='<div class="message error">❌ Failed</div>';
        setTimeout(()=>location.reload(),1000);
    };
});
</script>

</body>
</html>
