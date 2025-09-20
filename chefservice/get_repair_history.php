<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_GET['product_id'])) {
    echo json_encode([]);
    exit;
}

$product_id = $_GET['product_id'];

$stmt = $pdo->prepare("
    SELECT 
        r.*,
        s.nom_service AS service_name,
        u.nom AS user_name
    FROM reparations r
    LEFT JOIN services s ON r.id_service = s.id
    LEFT JOIN users u ON r.id_user = u.id
    WHERE r.id_produit = ? 
    ORDER BY r.date_signalement DESC
");
$stmt->execute([$product_id]);
$repairs = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($repairs);