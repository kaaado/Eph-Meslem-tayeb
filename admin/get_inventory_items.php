<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_GET['product_id'])) {
    echo json_encode(['error' => 'Product ID missing']);
    exit;
}
if (!isset($_GET['command_id'])) {
    echo json_encode(['error' => 'Command ID missing']);
    exit;
}
$productId = (int)$_GET['product_id'];
$commandId = (int)$_GET['command_id']; 
try {
    $stmt = $pdo->prepare("
    SELECT id, inventory_number, status, availablilaty
    FROM product_inventory_items 
    WHERE product_id = ? AND command_id = ?
    ORDER BY inventory_number
");
    $stmt->execute([$productId, $commandId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['items' => $items]);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>