<?php
require_once '../includes/auth.php'; 
checkPermission('manage_inventory');

require_once '../config/db.php';

// Get product ID from URL
$product_id = $_GET['product_id'] ?? null;
$commandId = (int)$_GET['command_id']; 

if (!isset($_GET['command_id'])) {
    header('Location: manage_inventory.php');
    exit;
}
if (!$product_id) {
    header('Location: manage_inventory.php');
    exit;
}

// Get product details
$stmt_product = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
$stmt_product->execute([$product_id]);
$product = $stmt_product->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    header('Location: manage_inventory.php');
    exit;
}

// Get inventory items for this product
$stmt_items = $pdo->prepare("
    SELECT * FROM product_inventory_items 
    WHERE product_id = ? AND (command_id = ? AND availablilaty = 'used')
    ORDER BY inventory_number
");
$stmt_items->execute([$product_id, $commandId]);
$items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

// Get current date and user for the printout
$current_date = date('d/m/Y');
$user = $_SESSION['user'] ?? ['nom' => 'Admin'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche d'Inventaire - <?= htmlspecialchars($product['nom_produit']) ?> - EPH Meslem Tayeb</title>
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
        .product-info {
            margin: 20px 0;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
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
        .badge-printed {
            background-color: grey;
            color: white;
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
            window.print();
        }
    </script>
</head>
<body onload="window.print()">
    <div class="center">
        <div>Etablissement Public Hospitalier</div>
        <div>"Meslem Tayeb" - MASCARA</div>
    </div>

    <div class="info">
        <div>Inventaire: Détails des numéros d'inventaire</div>
        <div style="float: right;">Date: <?= $current_date ?></div>
        <div style="clear: both;"></div>
    </div>

    <div class="title">FICHE D'INVENTAIRE - PRODUIT</div>
    <div class="small-text">(Numéros d'inventaire pour ce produit)</div>

    <div class="product-info">
        <div><strong>Nom:</strong> <?= htmlspecialchars($product['nom_produit']) ?></div>
        <div><strong>Catégorie:</strong> <?= htmlspecialchars($product['categorie']) ?></div>
    </div>

    <?php if (!empty($items)): ?>
        <table class="table table-bordered mt-4">
            <thead>
                <tr>
                    <th>#</th>  
                    <th>Numéro d'inventaire</th>
                    <th>Date de création</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                     <td>Commande #<?= $item['command_id'] ?></td>

                        <td><?= htmlspecialchars($item['inventory_number']) ?></td>
                       
                        <td><?= date('d/m/Y', strtotime($item['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-warning">Aucun numéro d'inventaire trouvé pour ce produit.</div>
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