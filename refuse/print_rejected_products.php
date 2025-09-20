<?php
require_once '../includes/auth.php';
checkPermission(['etat_reparation', 'report_repairr']);
require_once '../config/db.php';

$user_id = $_SESSION['user']['id'];
$user = $_SESSION['user'];

// Get filter value from GET parameter
$filter = $_GET['filter'] ?? 'non_reparable'; 

// Initialize date filter variables from GET parameters
$filter_date = isset($_GET['filter_date']) && $_GET['filter_date'] === 'on';
$date_debut = $filter_date ? $_GET['date_debut'] : null;
$date_fin = $filter_date ? $_GET['date_fin'] : null;

// Base query with clearer WHERE clause structure
$sql = "SELECT p.id AS product_id, p.nom_produit, p.categorie, r.date_reforme, r.numero_inventaire, r.id_service, r.id_produit
        FROM reforme r
        JOIN produits p ON r.id_produit = p.id
        WHERE (r.id_service IS NOT NULL OR r.id_service IS NULL)";

// Add date filter if applied
if ($filter_date && $date_debut && $date_fin) {
    $sql .= " AND r.date_reforme BETWEEN :date_debut AND :date_fin";
}

$sql .= " GROUP BY p.id, p.nom_produit, p.categorie,
                 r.numero_inventaire, r.id_service, r.date_reforme
          ORDER BY r.date_reforme DESC";
$stmt = $pdo->prepare($sql);

// Bind parameters if date filter is applied
if ($filter_date && $date_debut && $date_fin) {
    $stmt->bindParam(':date_debut', $date_debut);
    $stmt->bindParam(':date_fin', $date_fin);
}

// Execute with proper error handling
try {
    $stmt->execute(); // Removed the $params parameter
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle the error gracefully
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "Une erreur s'est produite lors de la récupération des données.";
    header("Location: my_product.php");
    exit();
} 
// Get current date for printing
$current_date = date('d/m/Y');
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Réforme - EPH Meslem Tayeb</title>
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
        
        /* Print-specific styles */
        @media print {
            @page {
                margin: 0;
            }
            body {
                margin: 1.6cm;
                font-size: 12px;
            }
            .no-print {
                display: none !important;
            }
            a[href]:after {
                content: none !important;
            }
            table tr {
                page-break-inside: avoid;
            }
            th {
                background-color: #f2f2f2 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        
        .badge-non-reparable {
            background-color: #6c757d;
            color: white;
        }
        
        .badge-rejected {
            background-color: #dc3545;
            color: white;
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
        <div>
            <?php 
            $title_map = [
                'all' => 'Réforme',
                'rejected' => 'Réforme',
                'non_reparable' => 'Réforme'
            ];
            echo $title_map[$filter];
            ?>
        </div>
        <div style="float: right;">Date: <?= $current_date ?></div>
        <div style="clear: both;"></div>
        <?php if ($filter_date && $date_debut && $date_fin): ?>
            <div class="filter-info">
                Période: du <?= date('d/m/Y', strtotime($date_debut)) ?> au <?= date('d/m/Y', strtotime($date_fin)) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="title">FICHE DES PRODUITS</div>
    <div class="small-text">(Liste de réforme)</div>

    <?php if (!empty($products)): ?>
        <table class="table table-bordered table-hover">
            <thead class="table">
                <tr>
                    <th>N d'inventaire</th>
                    <th>Nom Produit</th>
                    <th>Service</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= $product['numero_inventaire'] ?></td>
                        <td><?= htmlspecialchars($product['nom_produit']) ?></td>
                        <td>
                            <?php 
                            $sqll = "SELECT nom_service FROM services WHERE id=?";
                            $stmtt = $pdo->prepare($sqll);
                            $stmtt->execute([$product['id_service']]);
                            $service = $stmtt->fetch(PDO::FETCH_ASSOC);
                            echo $service ? htmlspecialchars($service['nom_service']) : 'N/A'; 
                            ?> 
                        </td>
                       
                        <td><?= $product['date_reforme'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info">Aucun produit trouvé.</div>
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
        <a href="refuse.php" class="btn btn-secondary">Retour</a>
    </div>
</body>
</html>