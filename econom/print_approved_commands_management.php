<?php
require_once '../includes/auth.php';
checkPermission('manage_commands');
require_once '../config/db.php';

// Get approved commands data
$stmt = $pdo->prepare("SELECT p.id AS product_id, p.nom_produit, p.categorie, 
                      c.id_user AS demandeur_id, u.nom AS demandeur_nom,
                      cd.quantite_approve
                      FROM commandes c
                      JOIN commande_details cd ON c.id = cd.id_commande
                      JOIN produits p ON cd.id_produit = p.id
                      JOIN users u ON c.id_user = u.id
                      WHERE c.statut = 'approuve' 
                      ");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current date and user
$current_date = date('d/m/Y');
$user = $_SESSION['user'] ?? ['nom' => 'Admin'];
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
        <div>Gestion des Commandes Approuvées</div>
        <div style="float: right;">Date: <?= $current_date ?></div>
        <div style="clear: both;"></div>
    </div>

    <div class="title">RÉCAPITULATIF DES COMMANDES APPROUVÉES</div>
    <div class="small-text">(Détail des commandes approuvées par demandeur)</div>

    <?php if (!empty($products)): ?>
        <table class="table table-bordered mt-4">
            <thead>
                <tr>
                    <th>ID Produit</th>
                    <th>Nom Produit</th>
                    <th>Demandeur</th>
                    <th>Catégorie</th>
                    <th>Quantité Approuvée</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= $product['product_id'] ?></td>
                        <td><?= htmlspecialchars($product['nom_produit']) ?></td>
                        <td><?= htmlspecialchars($product['demandeur_nom']) ?></td>
                        <td><?= htmlspecialchars($product['categorie']) ?></td>
                        <td><?= $product['quantite_approve'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info">Aucune commande approuvée pour le moment.</div>
    <?php endif; ?>

   <div class="footer d-flex justify-content-end">
        <div class="signature-box ">
            Responsable<br><br>
            ____________________<br>
            <?= htmlspecialchars($user['nom']) ?>
        </div>
        
    </div>
    <div class="no-print" id="no-print">
        <button onclick="printPage()" class="btn btn-primary">Imprimer</button>
        <a href="product_approve.php" class="btn btn-secondary">Retour</a>
    </div>
</body>
</html>