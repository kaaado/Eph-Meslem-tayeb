<?php
require_once '../includes/auth.php';
checkPermission('make_commands');
require_once '../config/db.php';

$user_id = $_SESSION['user']['id'];
$user = $_SESSION['user'];

// Initialize filter variables from GET parameters
$filter_date = isset($_GET['filter_date']) && $_GET['filter_date'] === 'on';
$date_debut = $filter_date ? $_GET['date_debut'] : null;
$date_fin = $filter_date ? $_GET['date_fin'] : null;
$filter_service = isset($_GET['filter_service']) && $_GET['filter_service'] === 'on';
$service_id = $filter_service ? $_GET['service_id'] : null;

// Function to get inventory items for a product with quantity limit
function getInventoryItems($pdo, $productId, $quantity, $commandId) {
    $productId = (int)$productId;
    $quantity = (int)$quantity;
    $commandId = (int)$commandId;

    if ($productId <= 0 || $quantity <= 0 || $commandId <= 0) {
        return [];
    }

    $pdo->beginTransaction();

    try {

        $stmt = $pdo->prepare("
            SELECT id, inventory_number, availablilaty AS availability, command_id  
            FROM product_inventory_items 
            WHERE product_id = ? 
              AND  command_id = ?
            ORDER BY id
            LIMIT $quantity
          
        ");
        $stmt->execute([$productId, $commandId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);



            $pdo->commit();
            return $items;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in getInventoryItems: " . $e->getMessage());
        return [];
    }
}

// Base query - modified to include inventaire field
$sql = "SELECT p.id AS product_id, p.nom_produit, p.categorie, p.inventaire,
        cd.id_commande, SUM(cd.quantite_approve) AS total_quantite, 
        c.date_commande, c.id_service,
        s.nom_service
        FROM commandes c
        JOIN commande_details cd ON c.id = cd.id_commande
        JOIN produits p ON cd.id_produit = p.id
        LEFT JOIN services s ON c.id_service = s.id
        WHERE c.statut = 'approuve'";


// Add date filter if applied
if ($filter_date && $date_debut && $date_fin) {
    $sql .= " AND c.date_commande BETWEEN ? AND ?";
}

// Add service filter if applied
if ($filter_service && $service_id) {
    $sql .= " AND c.id_service = ?";
}

$sql .= " GROUP BY cd.id_commande, p.id, p.nom_produit, p.categorie, p.inventaire, c.date_commande, c.id_service, s.nom_service";

$stmt = $pdo->prepare($sql);

// Bind parameters
$params = [];
if ($filter_date && $date_debut && $date_fin) {
    $params[] = $date_debut;
    $params[] = $date_fin;
}
if ($filter_service && $service_id) {
    $params[] = $service_id;
}

$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current date
$current_date = date('d/m/Y');

// Get service name if filtered by service
$service_name = null;
if ($filter_service && $service_id) {
    $service_name = $pdo->query("SELECT nom_service FROM services WHERE id = " . (int)$service_id)->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Commandes Approuvées - EPH Meslem Tayeb</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .center {
            text-align: center;
            font-weight: bold;
            font-size: 20px;
        }
        .info {
            margin-top: 20px;
            font-size: 14px;
        }
        .title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin-top: 30px;
        }
        .small-text {
            text-align: center;
            font-size: 12px;
            margin-top: 5px;
        }
        .filter-info {
            text-align: center;
            font-size: 14px;
            margin-top: 10px;
        }
        .footer {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
        }
        .signature-box {
            width: 30%;
            text-align: center;
        }
        .no-print {
            text-align: center;
            margin-top: 20px;
        }
        .inventory-table {
            width: 100%;
            margin-top: 10px;
            font-size: 12px;
        }
        .inventory-number {
            font-family: monospace;
        }
        .badge-available {
            background-color: #28a745;
            color: white;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 12px;
        }
        .badge-used {
            background-color: #ffc107;
            color: #212529;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 12px;
        }
        .inventory-details {
            background-color: #f8f9fa;
            padding: 5px;
        }
        .inventory-header {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        /* Print-specific styles */
        @media print {
            @page {
                margin: 0;
            }
            body {
                margin: 1.6cm;
            }
            .no-print {
                display: none !important;
            }
            /* Hide URL in print */
            a[href]:after {
                content: none !important;
            }
            /* Prevent page breaks inside table rows */
            table tr {
                page-break-inside: avoid;
            }
        }
    </style>
   
    <script>
        function printPage() {
            window.print();
        }
    </script>
</head>
<body onload="printPage()">
    <div class="center">
        <div>Etablissement Public Hospitalier</div>
        <div>"Meslem Tayeb" - MASCARA</div>
    </div>

    <div class="info">
        <div>Commandes Approuvées - Quantité Totale par Produit</div>
        <div style="float: right;">Date: <?= $current_date ?></div>
        <div style="clear: both;"></div>
        <div>Chef de Service: <?= htmlspecialchars($user['nom']) ?></div>
        <?php if ($filter_date && $date_debut && $date_fin): ?>
            <div class="filter-info">
                Période: du <?= date('d/m/Y', strtotime($date_debut)) ?> au <?= date('d/m/Y', strtotime($date_fin)) ?>
            </div>
        <?php endif; ?>
        <?php if ($filter_service && $service_name): ?>
            <div class="filter-info">
                Service: <?= htmlspecialchars($service_name) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="title">RÉCAPITULATIF DES COMMANDES APPROUVÉES</div>
    <div class="small-text">(Quantités totales approuvées par produit)</div>

    <?php if (!empty($products)): ?>
        <table class="table table-bordered mt-4">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Service</th>
                    <th>Produit</th>
                    <th>Catégorie</th>
                    <th>Quantité Approuvée</th>
                    <?php if ($filter_date): ?>
                        <th>Date Commande</th>
                    <?php endif; ?>
                    <th>Inventaire</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <?php 
                    $inventoryItems = [];
                    if ($product['inventaire'] === 'oui') {
                        $inventoryItems = getInventoryItems($pdo, $product['product_id'], $product['total_quantite'], $product['id_commande']);
                    }
                    
                  
                    ?>
                    <tr>
                        <td>Commande #<?= $product['id_commande'] ?></td>
                        <td><?= htmlspecialchars($product['nom_service'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($product['nom_produit']) ?></td>
                        <td><?= htmlspecialchars($product['categorie']) ?></td>
                        <td><?= $product['total_quantite'] ?></td>
                        <?php if ($filter_date): ?>
                            <td><?= $product['date_commande'] ?></td>
                        <?php endif; ?>
                        <td>
                            <?php if ($product['inventaire'] === 'oui'): ?>
                                <span class="badge bg-primary">Oui</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Non</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    
                    <?php if ($product['inventaire'] === 'oui' && !empty($inventoryItems)): ?>
                        <tr>
                            <td colspan="<?= $filter_date ? 7 : 6 ?>">
                                <div class="inventory-details">
                                    <div class="inventory-header">
                                        Numéros d'Inventaire pour <?= htmlspecialchars($product['nom_produit']) ?>:
                                    </div>
                                    <table class="inventory-table">
                                        <thead>
                                            <tr>
                                                <th>Numéro d'Inventaire</th>
                                                <!-- <th>Statut</th> -->
                                                <th>Produit</th>
                                                <th>Catégorie</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($inventoryItems as $item): ?>
                                                <tr>
                                                    <td class="inventory-number"><?= htmlspecialchars($item['inventory_number']) ?></td>
                                                    <!-- <td>
                                                        <span class="<?= $item['availability'] === 'available' ? 'badge-available' : 'badge-used' ?>">
                                                            <?= $item['availability'] === 'available' ? 'Disponible' : 'Used (Commande #'.($item['command_id'] ?? 'N/A').')' ?>
                                                        </span>
                                                    </td> -->
                                                    <td><?= htmlspecialchars($product['nom_produit']) ?></td>
                                                    <td><?= htmlspecialchars($product['categorie']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info">Aucune commande approuvée pour le moment.</div>
    <?php endif; ?>

    <div class="footer d-flex justify-content-end">
        <div class="signature-box">
            Responsable<br><br>
            ____________________<br>
            <?= htmlspecialchars($user['nom']) ?>
        </div>
    </div>
    <div class="no-print" id="no-print">
        <button onclick="printPage()" class="btn btn-primary">Imprimer</button>
        <a href="my_product.php?<?= $filter_date ? 'filter_date=on&date_debut='.$date_debut.'&date_fin='.$date_fin : '' ?><?= $filter_service ? ($filter_date ? '&' : '') . 'filter_service=on&service_id='.$service_id : '' ?>" class="btn btn-secondary">Retour</a>
    </div>
</body>
</html>