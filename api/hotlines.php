<?php
header('Content-Type: application/json');
require '../includes/db.php';

$category = $_GET['category'] ?? '';
$city     = $_GET['city'] ?? '';
$barangay = $_GET['barangay'] ?? 'all';
$search   = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM hotlines WHERE 1=1";
$params = [];

if (!empty($category) && $category !== 'favorites') {
    $sql .= " AND category = ?";
    $params[] = $category;
}
if (!empty($city)) {
    $sql .= " AND (city = 'national' OR city = ?)";
    $params[] = $city;
}
if ($barangay !== 'all') {
    $sql .= " AND (barangay = 'all' OR barangay = ?)";
    $params[] = $barangay;
}
if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
echo json_encode(['success' => true, 'hotlines' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
