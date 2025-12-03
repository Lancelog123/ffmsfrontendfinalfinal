<?php
session_start();

// Only allow admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// --- Database connection ---
$host = '127.0.0.1';
$db   = 'ffms_f';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
$pdo = new PDO($dsn, $user, $pass, $options);

// --- Get selected pond ---
$selectedPond = isset($_GET['pond_id']) ? intval($_GET['pond_id']) : 0;

// --- Fetch all ponds ---
$ponds = $pdo->query("SELECT * FROM ponds")->fetchAll();

// --- Fetch data ---
$wherePond = $selectedPond ? "WHERE pond_id = $selectedPond" : "";

$harvests  = $pdo->query("SELECT * FROM harvest_logs $wherePond")->fetchAll();
$stockings = $pdo->query("SELECT * FROM stocking_logs $wherePond")->fetchAll();
$supplies  = $pdo->query("SELECT * FROM pond_supplies $wherePond")->fetchAll();
$users     = $pdo->query("SELECT * FROM users")->fetchAll();
$waterParams = $pdo->query("SELECT wp.*, p.name AS pond_name, YEAR(wp.created_at) as year FROM water_parameters wp JOIN ponds p ON wp.pond_id = p.id " . ($selectedPond ? "WHERE wp.pond_id = $selectedPond" : "") . " ORDER BY wp.created_at DESC")->fetchAll();

// --- Compute summary cards ---
$totalWorkers = count(array_filter($users, fn($u) => $u['role'] === 'worker'));
$activePonds  = $selectedPond ? 1 : count($ponds);

// Remaining fish
$remainingFish = 0;
$stockedPerPond = [];
foreach ($stockings as $s) {
    $pid = $s['pond_id'] ?? 0;
    $qty = floatval($s['quantity'] ?? 0);
    $stockedPerPond[$pid] = ($stockedPerPond[$pid] ?? 0) + $qty;
}
$harvestedPerPond = [];
foreach ($harvests as $h) {
    $pid = $h['pond_id'] ?? 0;
    $qty = floatval($h['fish_qty'] ?? 0);
    $harvestedPerPond[$pid] = ($harvestedPerPond[$pid] ?? 0) + $qty;
}
foreach ($stockedPerPond as $pid => $stockedQty) {
    $harvestedQty = $harvestedPerPond[$pid] ?? 0;
    $remainingFish += max(0, $stockedQty - $harvestedQty);
}

// Total Sales
$totalSales = array_sum(array_map(fn($h) => floatval($h['total_amount'] ?? 0), $harvests));

// Expenses calculation
$totalExpenses = 0;
$monthlyExpenses = [];
$yearlyExpenses = [];
foreach ($supplies as $s) {
    $quantity = floatval($s['quantity'] ?? 0);
    $unitPrice = floatval($s['unit_price'] ?? 0);
    $amount = $quantity * $unitPrice;

    $created = $s['created_at'] ?? null;
    if (!$created) continue;

    $date = DateTime::createFromFormat('Y-m-d H:i:s', $created) ?: DateTime::createFromFormat('m/d/Y H:i', $created);
    if (!$date) continue;

    $month = $date->format('Y-m');
    $year  = $date->format('Y');

    $totalExpenses += $amount;
    $monthlyExpenses[$month] = ($monthlyExpenses[$month] ?? 0) + $amount;
    $yearlyExpenses[$year] = ($yearlyExpenses[$year] ?? 0) + $amount;
}

// Monthly & Yearly Sales & Harvest
$monthlySales = $monthlyHarvest = [];
$yearlySales = $yearlyHarvest = [];
foreach ($harvests as $h) {
    $created = $h['created_at'] ?? null;
    if (!$created) continue;
    $date = DateTime::createFromFormat('Y-m-d H:i:s', $created) ?: DateTime::createFromFormat('m/d/Y H:i', $created);
    if (!$date) continue;
    $month = $date->format('Y-m');
    $year  = $date->format('Y');
    $totalAmount = floatval($h['total_amount'] ?? 0);
    $fishQty = floatval($h['fish_qty'] ?? 0);
    $monthlySales[$month] = ($monthlySales[$month] ?? 0) + $totalAmount;
    $monthlyHarvest[$month] = ($monthlyHarvest[$month] ?? 0) + $fishQty;
    $yearlySales[$year] = ($yearlySales[$year] ?? 0) + $totalAmount;
    $yearlyHarvest[$year] = ($yearlyHarvest[$year] ?? 0) + $fishQty;
}

// --- Forecast & Moving Average ---
$allMonths = array_unique(array_merge(array_keys($monthlySales), array_keys($monthlyExpenses)));
sort($allMonths);
$alignedMonthlySales = $alignedMonthlyExpenses = $alignedMonthlyHarvest = [];
foreach ($allMonths as $m) {
    $alignedMonthlySales[] = $monthlySales[$m] ?? 0;
    $alignedMonthlyExpenses[] = $monthlyExpenses[$m] ?? 0;
    $alignedMonthlyHarvest[] = $monthlyHarvest[$m] ?? 0;
}
$windowSize = 3; 
$movingAverageHarvest = [];
$monthsCount = count($alignedMonthlyHarvest);
for ($i = 0; $i < $monthsCount; $i++) {
    if ($i < $windowSize - 1) $movingAverageHarvest[] = null;
    else $movingAverageHarvest[] = array_sum(array_slice($alignedMonthlyHarvest,$i-$windowSize+1,$windowSize))/3;
}
$last3Months = array_slice($alignedMonthlyHarvest, -3);
$forecastNext = array_sum($last3Months)/3;
$lastMonthLabel = end($allMonths);
$nextMonthLabel = date('Y-m', strtotime($lastMonthLabel . ' +1 month'));
$allMonths[] = $nextMonthLabel;
$alignedMonthlyHarvest[] = null;
$movingAverageHarvest[] = $forecastNext;

// Yearly forecast
$allYears = array_unique(array_merge(array_keys($yearlySales), array_keys($yearlyExpenses)));
sort($allYears);
$alignedYearlySales = $alignedYearlyExpenses = $alignedYearlyHarvest = [];
foreach ($allYears as $y) {
    $alignedYearlySales[] = $yearlySales[$y] ?? 0;
    $alignedYearlyExpenses[] = $yearlyExpenses[$y] ?? 0;
    $alignedYearlyHarvest[] = $yearlyHarvest[$y] ?? 0;
}
// Straight-line prediction
$predictedYears = $allYears;
$predictedSalesValues = $alignedYearlySales;
$n = count($alignedYearlySales);
if ($n >= 2) {
    $past = $alignedYearlySales[$n-2];
    $present = $alignedYearlySales[$n-1];
    $nextYear = intval(end($allYears)) + 1;
    $predictedYears[] = strval($nextYear);
    $predictedSalesValues[] = $present + ($present - $past);
}

// --- Prescriptive Analytics ---
$selectedMonth = $_GET['selected_month'] ?? '';
$selectedWeek = $_GET['selected_week'] ?? '';
$selectedYear = $_GET['selected_year'] ?? '';

// Month names mapping
$monthNames = [
    '1' => 'January', '2' => 'February', '3' => 'March', '4' => 'April',
    '5' => 'May', '6' => 'June', '7' => 'July', '8' => 'August',
    '9' => 'September', '10' => 'October', '11' => 'November', '12' => 'December'
];

// Get unique months, weeks, and years for filters
$uniqueMonths = [];
$uniqueWeeks = [];
$uniqueYears = [];
foreach ($waterParams as $wp) {
    if (isset($wp['month']) && $wp['month'] !== '') {
        // Check if it's a number and convert to month name
        if (is_numeric($wp['month']) && isset($monthNames[$wp['month']])) {
            $uniqueMonths[$wp['month']] = $monthNames[$wp['month']];
        } else {
            // Already a month name
            $uniqueMonths[$wp['month']] = $wp['month'];
        }
    }
    if (isset($wp['week']) && $wp['week'] !== '') {
        $uniqueWeeks[] = $wp['week'];
    }
    if (isset($wp['year']) && $wp['year'] !== '') {
        $uniqueYears[] = $wp['year'];
    }
}
$uniqueMonths = array_unique($uniqueMonths);
$uniqueWeeks = array_unique($uniqueWeeks);
$uniqueYears = array_unique($uniqueYears);
asort($uniqueMonths);
sort($uniqueWeeks);
rsort($uniqueYears); // Most recent year first

$advice = [];
foreach ($waterParams as $wp) {
    // Normalize month for comparison
    $wpMonth = $wp['month'] ?? '';
    if (is_numeric($wpMonth) && isset($monthNames[$wpMonth])) {
        $wpMonthName = $monthNames[$wpMonth];
    } else {
        $wpMonthName = $wpMonth;
    }
    
   
    if ($selectedMonth !== '' && $wpMonthName !== $selectedMonth) continue;
    if ($selectedWeek !== '' && (!isset($wp['week']) || $wp['week'] != $selectedWeek)) continue;
    if ($selectedYear !== '' && (!isset($wp['year']) || $wp['year'] != $selectedYear)) continue;
    
    $alerts = [];
    $severity = 0; 
    
    if ($wp['ph'] < 6.5) {
        $alerts[] = "pH too low ({$wp['ph']}) - add lime";
        $severity += 25;
    }
    if ($wp['ph'] > 8.5) {
        $alerts[] = "pH too high ({$wp['ph']}) - consider acidifying";
        $severity += 25;
    }
    if ($wp['do'] < 6) {
        $alerts[] = "Low DO ({$wp['do']}) - increase aeration";
        $severity += 30;
    }
    if ($wp['temperature'] > 32) {
        $alerts[] = "High temp ({$wp['temperature']}°C) - provide shade/cooling";
        $severity += 20;
    }
    if ($wp['nitrate'] !== null && $wp['nitrate'] > 50) {
        $alerts[] = "High nitrate ({$wp['nitrate']}) - partial water exchange";
        $severity += 25;
    }
    if (!empty($alerts)) {
        $advice[] = [
            'pond' => $wp['pond_name'],
            'week' => $wp['week'],
            'month' => $wpMonthName,
            'month_display' => $wpMonthName,
            'year' => $wp['year'] ?? '',
            'alerts' => $alerts,
            'severity' => min($severity, 100)
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard | FFMS</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { font-family: Arial,sans-serif; display:flex; margin:0; background:#f4f4f4; }
.sidebar { width:220px; background:#fff; height:100vh; position:fixed; top:0; left:0; display:flex; flex-direction:column; align-items:center; padding-top:20px; border-top-right-radius:15px; border-bottom-right-radius:15px; box-shadow:2px 0 15px rgba(0,0,0,0.2);}
.sidebar a { color:#333; text-decoration:none; width:90%; padding:12px 0; text-align:center; margin:4px 0; border-radius:8px; font-weight:bold; transition:0.2s; }
.sidebar a:hover, .sidebar a.active { background:#007bff; color:#fff; }
main { margin-left:220px; padding:20px; width:100%; display:flex; flex-direction:column; align-items:center;}
header { background:#007bff; color:#fff; padding:16px; text-align:center; font-size:20px; font-weight:bold; width:100%; border-radius:10px; margin-bottom:20px;}
.cards { display:flex; flex-wrap:wrap; gap:15px; justify-content:center; margin-bottom:20px; width:100%; }
.card { background:white; border-radius:10px; box-shadow:0 2px 6px rgba(0,0,0,0.1); flex:1; min-width:160px; max-width:200px; padding:12px; text-align:center; }
.card h3 { margin:0; font-size:14px; color:#333;}
.card p { font-size:18px; font-weight:bold; color:#007bff; margin-top:6px;}
.chart-grid { display:flex; flex-wrap:wrap; gap:15px; justify-content:center; width:100%; }
.chart-container { background:white; border-radius:10px; padding:12px; flex:1; min-width:300px; max-width:500px; box-shadow:0 2px 6px rgba(0,0,0,0.1); text-align:center; }
.chart-container canvas { height:200px !important; }
.full-width { flex:0 0 100%; max-width:600px; margin:0 auto; }
.chart-container h3 { font-size:14px; margin-bottom:8px; color:#007bff; }

.filter-section {
    background:white;
    padding:15px;
    border-radius:10px;
    margin-bottom:20px;
    box-shadow:0 2px 6px rgba(0,0,0,0.1);
    width:100%;
    max-width:1200px;
}
.filter-grid {
    display:flex;
    gap:15px;
    flex-wrap:wrap;
}
.filter-group {
    flex:1;
    min-width:200px;
}
.filter-group label {
    display:block;
    font-weight:600;
    color:#333;
    margin-bottom:5px;
    font-size:13px;
}
select {
    width:100%;
    padding:8px;
    border:1px solid #ddd;
    border-radius:5px;
    font-size:14px;
}

.gauge-grid { 
    display:grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap:20px;
    margin-top:20px;
    width:100%;
    max-width:1200px;
}
.gauge-card { 
    background:white; 
    border-radius:10px; 
    padding:20px;
    box-shadow:0 2px 6px rgba(0,0,0,0.1);
    text-align:center;
}
.gauge-title { 
    font-weight:bold; 
    margin-bottom:10px; 
    color:#007bff;
    font-size:14px;
}
.gauge-canvas-wrapper { 
    position:relative; 
    height:120px; 
    margin-bottom:10px;
}
.gauge-value { 
    position:absolute; 
    bottom:10px; 
    left:50%; 
    transform:translateX(-50%); 
    font-size:24px; 
    font-weight:bold;
}
.gauge-alerts { 
    font-size:11px; 
    color:#f44336;
    text-align:left; 
    line-height:1.4;
}
.empty-state {
    background:white;
    padding:30px;
    border-radius:10px;
    text-align:center;
    color:#666;
    box-shadow:0 2px 6px rgba(0,0,0,0.1);
}
</style>
</head>
<body>
<div class="sidebar">
<a href="analytics.php" class="active">Dashboard</a>
<a href="pond.php">Create Pond</a>
<a href="admin_supplies.php">Inventory</a>
<a href="activitylog.php">Activity Log</a>
<a href="admin_reports.php">Reports</a>
<a href="approval.php">Approval</a>
<a href="addtask.php">Task</a>
</div>

<main>
<header>Fish Farm Dashboard (Admin)</header>

<!-- Filter Section -->
<div class="filter-section">
    <h3 style="margin-bottom:10px; color:#333; font-weight:bold;">Filters</h3>
    <form method="GET" id="filterForm">
        <div class="filter-grid">
            <div class="filter-group">
                <label>Pond</label>
                <select name="pond_id" onchange="this.form.submit()">
                    <option value="0">All Ponds</option>
                    <?php foreach ($ponds as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $selectedPond==$p['id']?'selected':'' ?>><?= htmlspecialchars($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Year (Water Parameters)</label>
                <select name="selected_year" onchange="this.form.submit()">
                    <option value="">All Years</option>
                    <?php foreach ($uniqueYears as $y): ?>
                    <option value="<?= htmlspecialchars($y) ?>" <?= $selectedYear==$y?'selected':'' ?>><?= htmlspecialchars($y) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Month (Water Parameters)</label>
                <select name="selected_month" onchange="this.form.submit()">
                    <option value="">All Months</option>
                    <?php foreach ($uniqueMonths as $monthNum => $monthName): ?>
                    <option value="<?= htmlspecialchars($monthName) ?>" <?= $selectedMonth===$monthName?'selected':'' ?>><?= htmlspecialchars($monthName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Week (Water Parameters)</label>
                <select name="selected_week" onchange="this.form.submit()">
                    <option value="">All Weeks</option>
                    <?php foreach ($uniqueWeeks as $w): ?>
                    <option value="<?= htmlspecialchars($w) ?>" <?= $selectedWeek==$w?'selected':'' ?>>Week <?= htmlspecialchars($w) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <!-- Debug info - remove after testing -->
     
    </form>
</div>

<div class="cards">
    <div class="card"><h3>Active Ponds</h3><p><?= $activePonds ?></p></div>
    <div class="card"><h3>Total Workers</h3><p><?= $totalWorkers ?></p></div>
</div>

<div class="chart-grid">
    <div class="chart-container"><h3>Monthly Sales</h3><canvas id="monthlySalesChart"></canvas></div>
    <div class="chart-container"><h3>Yearly Sales</h3><canvas id="yearlySalesChart"></canvas></div>
    <div class="chart-container"><h3>Monthly Harvested Fish</h3><canvas id="monthlyHarvestChart"></canvas></div>
    <div class="chart-container"><h3>Yearly Harvested Fish</h3><canvas id="yearlyHarvestChart"></canvas></div>
    <div class="chart-container"><h3>Monthly Sales vs Expenses</h3><canvas id="monthlySalesExpensesChart"></canvas></div>
    <div class="chart-container"><h3>Yearly Sales vs Expenses</h3><canvas id="yearlySalesExpensesChart"></canvas></div>
</div>

<h3 style="margin-top:30px; color:#007bff;">Prescriptive Analytics / Water Parameters</h3>
<?php if (empty($advice)): ?>
<div class="empty-state">
    <p>No water quality issues detected for the selected filters.</p>
</div>
<?php else: ?>
<div class="gauge-grid">
<?php foreach($advice as $index => $a): ?>
<div class="gauge-card">
  <div class="gauge-title">
    <?= htmlspecialchars($a['pond']) ?><br>
    Week <?= htmlspecialchars($a['week']) ?> / <?= htmlspecialchars($a['month_display']) ?> <?= htmlspecialchars($a['year']) ?>
  </div>
  <div class="gauge-canvas-wrapper">
    <canvas id="gauge<?= $index ?>"></canvas>
    <div class="gauge-value" id="gaugeValue<?= $index ?>"></div>
  </div>
  <div class="gauge-alerts">
    <?php foreach($a['alerts'] as $alert): ?>
      • <?= htmlspecialchars($alert) ?><br>
    <?php endforeach; ?>
  </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

</main>

<script>
const months = <?= json_encode($allMonths) ?>;
const monthlySales = <?= json_encode($alignedMonthlySales) ?>;
const monthlyExpenses = <?= json_encode($alignedMonthlyExpenses) ?>;
const monthlyHarvest = <?= json_encode($alignedMonthlyHarvest) ?>;
const movingAverageHarvest = <?= json_encode($movingAverageHarvest) ?>;
const yearlyExpenses = <?= json_encode($alignedYearlyExpenses) ?>;

const years = <?= json_encode($allYears) ?>;
const yearlySales = <?= json_encode($alignedYearlySales) ?>;
const yearlyHarvest = <?= json_encode($alignedYearlyHarvest) ?>;
const predictedYears = <?= json_encode($predictedYears) ?>;
const predictedSalesValues = <?= json_encode($predictedSalesValues) ?>;

// --- Charts ---
new Chart(document.getElementById('monthlySalesChart'), { type:'bar', data:{ labels:months, datasets:[{ label:'Sales', data:monthlySales, backgroundColor:'#4caf50' }] }, options:{ responsive:true, maintainAspectRatio:false, scales:{ y:{ beginAtZero:true } } } });
new Chart(document.getElementById('yearlySalesChart'), { type:'line', data:{ labels:predictedYears, datasets:[{ label:'Actual Sales', data:yearlySales, borderColor:'#2196f3', backgroundColor:'rgba(33,150,243,0.2)', fill:true, tension:0.3 }, { label:'Predicted Sales', data:predictedSalesValues, borderColor:'#ff5722', borderDash:[10,5], fill:false, tension:0.3 }] }, options:{ responsive:true, maintainAspectRatio:false, scales:{ y:{ beginAtZero:true } } } });
new Chart(document.getElementById('monthlyHarvestChart'), { type:'line', data:{ labels:months, datasets:[{ label:'Actual Harvest', data:monthlyHarvest, borderColor:'#ff9800', backgroundColor:'rgba(255,152,0,0.2)', fill:true, tension:0.3 }, { label:'3-Month Moving Avg', data:movingAverageHarvest, borderColor:'#2196f3', fill:false, tension:0.3 }] }, options:{ responsive:true, maintainAspectRatio:false, scales:{ y:{ beginAtZero:true } } } });
new Chart(document.getElementById('yearlyHarvestChart'), { type:'bar', data:{ labels:years, datasets:[{ label:'Yearly Harvest', data:yearlyHarvest, backgroundColor:'#ff9800' }] }, options:{ responsive:true, maintainAspectRatio:false, scales:{ y:{ beginAtZero:true } } } });
new Chart(document.getElementById('monthlySalesExpensesChart'), { type:'bar', data:{ labels:months, datasets:[{ label:'Sales', data:monthlySales, backgroundColor:'#4caf50' },{ label:'Expenses', data:monthlyExpenses, backgroundColor:'#f44336' }] }, options:{ responsive:true, maintainAspectRatio:false, scales:{ y:{ beginAtZero:true } } } });
new Chart(document.getElementById('yearlySalesExpensesChart'), { type:'bar', data:{ labels:years, datasets:[{ label:'Sales', data:yearlySales, backgroundColor:'#2196f3' },{ label:'Expenses', data:yearlyExpenses, backgroundColor:'#ff9800' }] }, options:{ responsive:true, maintainAspectRatio:false, scales:{ y:{ beginAtZero:true } } } });

// --- Gauge Charts ---
<?php foreach($advice as $index => $a): 
  $severity = $a['severity'];
  $remaining = 100 - $severity;
  // Color based on severity
  if ($severity < 30) {
    $color = '#4caf50'; // green
  } elseif ($severity < 60) {
    $color = '#ff9800'; // orange
  } else {
    $color = '#f44336'; // red
  }
?>
document.getElementById('gaugeValue<?= $index ?>').textContent = '<?= $severity ?>%';
document.getElementById('gaugeValue<?= $index ?>').style.color = '<?= $color ?>';

new Chart(document.getElementById('gauge<?= $index ?>'), {
  type: 'doughnut',
  data: {
    datasets: [{
      data: [<?= $severity ?>, <?= $remaining ?>],
      backgroundColor: ['<?= $color ?>', '#e0e0e0'],
      borderWidth: 0
    }]
  },
  options: {
    rotation: -90,
    circumference: 180,
    cutout: '75%',
    responsive: true,
    maintainAspectRatio: false,
    plugins: { 
      legend: { display: false },
      tooltip: { enabled: false }
    }
  }
});
<?php endforeach; ?>
</script>

</body>
</html>