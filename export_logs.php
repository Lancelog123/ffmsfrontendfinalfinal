<?php
session_start();
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['worker', 'admin'])) {
    header("Location: login.php");
    exit();
}

include "dbconnection.php";

// Get filters
$filterCategory = $_GET['filter'] ?? 'all';
$filterMonth = $_GET['month'] ?? '';
$filterYear = $_GET['year'] ?? '';
$filterWorker = $_GET['worker'] ?? '';

// --- STOCKING LOGS ---
$stockingQuery = "
    SELECT s.id, p.name AS pond_name, s.species, s.quantity AS qty, s.action_date AS date,
           u.fullname AS worker_name, 'Stocking' AS category
    FROM stocking_logs s
    JOIN ponds p ON s.pond_id = p.id
    JOIN users u ON s.user_id = u.id
    WHERE 1=1
";
if ($filterMonth) $stockingQuery .= " AND MONTH(s.action_date) = :month";
if ($filterYear) $stockingQuery .= " AND YEAR(s.action_date) = :year";
if ($filterWorker) $stockingQuery .= " AND s.user_id = :worker";

$stockingStmt = $conn->prepare($stockingQuery);
if ($filterMonth) $stockingStmt->bindValue(':month', $filterMonth);
if ($filterYear) $stockingStmt->bindValue(':year', $filterYear);
if ($filterWorker) $stockingStmt->bindValue(':worker', $filterWorker);
$stockingStmt->execute();
$stockings = $stockingStmt->fetchAll(PDO::FETCH_ASSOC);

// --- HARVEST LOGS ---
$harvestQuery = "
    SELECT h.id, p.name AS pond_name, h.species, h.fish_qty AS qty, h.created_at AS date,
           'N/A' AS worker_name, 'Harvest' AS category
    FROM harvest_logs h
    JOIN ponds p ON h.pond_id = p.id
    WHERE 1=1
";
if ($filterMonth) $harvestQuery .= " AND MONTH(h.created_at) = :month";
if ($filterYear) $harvestQuery .= " AND YEAR(h.created_at) = :year";

$harvestStmt = $conn->prepare($harvestQuery);
if ($filterMonth) $harvestStmt->bindValue(':month', $filterMonth);
if ($filterYear) $harvestStmt->bindValue(':year', $filterYear);
$harvestStmt->execute();
$harvests = $harvestStmt->fetchAll(PDO::FETCH_ASSOC);

// --- TRANSFER LOGS ---
$transferQuery = "
    SELECT t.id, p.name AS pond_name, 'N/A' AS species, t.quantity AS qty, t.created_at AS date,
           u.fullname AS worker_name, 'Transfer' AS category
    FROM transfer_logs t
    JOIN ponds p ON t.from_pond_id = p.id
    JOIN users u ON t.user_id = u.id
    WHERE 1=1
";
if ($filterMonth) $transferQuery .= " AND MONTH(t.created_at) = :month";
if ($filterYear) $transferQuery .= " AND YEAR(t.created_at) = :year";
if ($filterWorker) $transferQuery .= " AND t.user_id = :worker";

$transferStmt = $conn->prepare($transferQuery);
if ($filterMonth) $transferStmt->bindValue(':month', $filterMonth);
if ($filterYear) $transferStmt->bindValue(':year', $filterYear);
if ($filterWorker) $transferStmt->bindValue(':worker', $filterWorker);
$transferStmt->execute();
$transfers = $transferStmt->fetchAll(PDO::FETCH_ASSOC);

// --- Combine all ---
$allLogs = array_merge($stockings, $harvests, $transfers);

// --- Filter category ---
if ($filterCategory !== 'all') {
    $allLogs = array_filter($allLogs, fn($log) => strtolower($log['category']) === strtolower($filterCategory));
}

// --- Sort by date ---
usort($allLogs, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));

// --- Export to Excel-compatible CSV ---
header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename="activity_logs.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Pond', 'Species', 'Quantity', 'Date', 'Worker', 'Category']);

foreach ($allLogs as $row) {
    fputcsv($output, [
        $row['id'],
        $row['pond_name'],
        $row['species'],
        $row['qty'],
        $row['date'],
        $row['worker_name'],
        $row['category']
    ]);
}

fclose($output);
exit;
?>
