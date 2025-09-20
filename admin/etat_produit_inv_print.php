<?php
require_once '../includes/auth.php'; 
checkPermission('manage_inventory');
require_once '../config/db.php'; 
    
// Get filtered products and filter parameters from session
$filtered_products = $_SESSION['filtered_products'] ?? [];
$filter_service = $_SESSION['filter_service'] ?? false;
$filter_date = $_SESSION['filter_date'] ?? false;
$date_debut = $_SESSION['date_debut'] ?? null;
$date_fin = $_SESSION['date_fin'] ?? null;
$service_name = $_SESSION['service_name'] ?? null;

// Redirect to manage_inventory.php if no filtered products
if (empty($filtered_products)) {
    header('Location: manage_inventory.php');
    exit;
}

// Get current date and user for the printout
$current_date = date('d/m/Y');
$user = $_SESSION['user'];

// Get all inventory items for filtered products that have inventaire = 'oui'
$inventory_items = [];
$product_ids = [];

// First collect all product IDs that have inventaire = 'oui'
foreach ($filtered_products as $product) {
    if (isset($product['inventaire']) && $product['inventaire'] === 'oui') {
        $product_ids[] = $product['id'];
    }
}

// If we have products with inventory, fetch all their items at once
if (!empty($product_ids)) {
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
    
    $stmt = $pdo->prepare("
        SELECT pii.*, p.nom_produit, p.categorie 
        FROM product_inventory_items pii
        JOIN produits p ON pii.product_id = p.id
        WHERE pii.product_id IN ($placeholders)
        ORDER BY p.nom_produit, pii.inventory_number
    ");
    $stmt->execute($product_ids);
    $inventory_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche d'Inventaire - EPH Meslem Tayeb</title>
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
        .badge-available {
            background-color: #28a745;
        }
        .badge-used {
            background-color: #dc3545;
        }
        .badge-reserved {
            background-color: #ffc107;
            color: #212529;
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
            // Hide elements you don't want to print
            document.getElementById("no-print").style.display = 'none';
            
            // Print the page
            window.print();
            
            // After printing, restore the original state of the page
            setTimeout(function() {
                document.getElementById("no-print").style.display = 'block';
            }, 500);
        }
    </script>
</head>
<body onload="window.print()">
    <div class="center">
        <div>Etablissement Public Hospitalier</div>
        <div>"Meslem Tayeb" - MASCARA</div>
    </div>

    <div class="info">
        <div>Inventaire: Liste des Produits Filtrés</div>
        <div style="float: right;">Date: <?= $current_date ?></div>
        <div style="clear: both;"></div>
    </div>

    <div class="title">FICHE D'INVENTAIRE - DÉTAIL</div>
    <div class="small-text">(Informations détaillées des produits)</div>

    <div class="filter-info">
        <?php if ($filter_service && $service_name): ?>
            <div>Service: <?= htmlspecialchars($service_name) ?></div>
        <?php endif; ?>
        <?php if ($filter_date && $date_debut && $date_fin): ?>
            <div>Période: du <?= htmlspecialchars(date('d/m/Y', strtotime($date_debut))) ?> au <?= htmlspecialchars(date('d/m/Y', strtotime($date_fin))) ?></div>
        <?php endif; ?>
    </div>

    <?php if (!empty($inventory_items)): ?>
        <table class="table table-bordered mt-4">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Numéro d'inventaire</th>
                    <th>Produit</th>
                    <th>Catégorie</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inventory_items as $item): ?>
                    <tr>
                        <td>Commande #<?= htmlspecialchars($item['command_id']) ?></td>
                        <td><?= htmlspecialchars($item['inventory_number']) ?></td>
                        <td><?= htmlspecialchars($item['nom_produit']) ?></td>
                        <td><?= htmlspecialchars($item['categorie']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info">Aucun numéro d'inventaire trouvé pour les produits filtrés.</div>
    <?php endif; ?>

    <div class="footer">
        <div class="signature-box">
            econome<br><br>
            ____________________<br>
            <?= htmlspecialchars($user['nom']) ?>
        </div>
    </div>

    <div class="no-print" id="no-print">
        <button onclick="printPage()" class="btn btn-primary">Imprimer</button>
        <a href="manage_inventory.php" class="btn btn-secondary">Retour</a>
    </div>
</body>
</html>