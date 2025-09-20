<?php
require_once '../includes/auth.php'; 
checkPermission('manage_consoumation');
require_once '../config/db.php'; 

// Get filtered data from session
$filtered_products = $_SESSION['filtered_products'] ?? [];
$history_by_service = $_SESSION['history_by_service'] ?? [];
$total_global = $_SESSION['total_global'] ?? 0;
$total_quantity_global = $_SESSION['total_quantity_global'] ?? 0;
$filter_service = $_SESSION['filter_service'] ?? false;
$filter_date = $_SESSION['filter_date'] ?? false;
$date_debut = $_SESSION['date_debut'] ?? null;
$date_fin = $_SESSION['date_fin'] ?? null;
$service_name = $_SESSION['service_name'] ?? null;

// Redirect if no filtered products
if (empty($filtered_products)) {
    header('Location: manage_consoumation.php');
    exit;
}

// Get current date and user
$current_date = date('d/m/Y');
$user = $_SESSION['user'] ?? ['nom' => 'Admin'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiche de Consommation - EPH Meslem Tayeb</title>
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
        .total-row {
            font-weight: bold;
            background-color: #f8f9fa;
        }
        .inventory-table {
            width: 100%;
            margin-top: 10px;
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
        <div>Consommation: Rapport des Produits Consommés</div>
        <div style="float: right;">Date: <?= $current_date ?></div>
        <div style="clear: both;"></div>
    </div>

    <div class="title">FICHE DE CONSOMMATION</div>
    <div class="small-text">(Détail des produits consommés)</div>

    <div class="filter-info">
        <?php if ($filter_service && $service_name): ?>
            <div>Service: <?= htmlspecialchars($service_name) ?></div>
        <?php endif; ?>
        <?php if ($filter_date && $date_debut && $date_fin): ?>
            <div>Période: du <?= htmlspecialchars(date('d/m/Y', strtotime($date_debut))) ?> au <?= htmlspecialchars(date('d/m/Y', strtotime($date_fin))) ?></div>
        <?php endif; ?>
    </div>

    <?php if (!empty($filtered_products)): ?>
        <!-- Summary Card -->
        <div class="card mb-4" style="border-left: 4px solid #3498db;">
            <div class="card-body">
                <h5 class="card-title">Résumé Global</h5>
                <p class="card-text">
                    <strong>Quantité Totale Approuvée:</strong> <?= $total_quantity_global ?><br>
                    <strong>Coût Total:</strong> <?= number_format($total_global, 2) ?> DA
                </p>
            </div>
        </div>

        <!-- Products Table -->
        <h5>Détail par Produit</h5>
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Produit</th>
                    <th>Services</th>
                    <th>Quantité Demandée</th>
                    <th>Quantité Approuvée</th>
                    <th>Prix Unitaire</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $grouped_products = [];
                foreach ($filtered_products as $prod) {
                    if (!isset($grouped_products[$prod['id']])) {
                        $grouped_products[$prod['id']] = [
                            'id' => $prod['id'],
                            'id_commande'=>$prod['id_commande'],
                            'nom_produit' => $prod['nom_produit'],
                            'prix' => $prod['prix'],
                            'quntite_accorde' => 0,
                            'total_quantity' => 0,
                            'total_price' => 0,
                            'services' => [],
                            'history' => []
                        ];
                    }
                    $grouped_products[$prod['id']]['quntite_accorde'] += $prod['quntite_accorde'];
                    $grouped_products[$prod['id']]['total_quantity'] += $prod['quantite_approve'];
                    $grouped_products[$prod['id']]['total_price'] += $prod['total_price'];
                    $grouped_products[$prod['id']]['services'][] = $prod['service_name'];
                    $grouped_products[$prod['id']]['history'][] = $prod;
                }
                
                foreach ($grouped_products as $prod): 
                    $unique_services = array_unique($prod['services']);
                ?>
                    <tr>
                        <td><?= $prod['id'] ?></td>
                        <td><?= htmlspecialchars($prod['nom_produit']) ?></td>
                        <td><?= htmlspecialchars(implode(', ', $unique_services)) ?></td>
                        <td><?= $prod['quntite_accorde'] ?></td>
                        <td><?= $prod['total_quantity'] ?></td>
                        <td><?= number_format($prod['prix'], 2) ?> DA</td>
                        <td><?= number_format($prod['total_price'], 2) ?> DA</td>
                    </tr>
                    
                    <!-- History details row -->
                    <tr>
                        <td colspan="7">
                            <div class="inventory-details">
                                <div class="inventory-header">
                                    Historique de consommation pour <?= htmlspecialchars($prod['nom_produit']) ?>:
                                </div>
                                <table class="inventory-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Service</th>
                                            <th>Date Commande</th>
                                            <th>Q. Demandée</th>
                                            <th>Q. Approuvée</th>
                                            <th>Observation</th>
                                            <th>Prix Unitaire</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prod['history'] as $entry): ?>
                                            <tr>
                                                <td>Commande #<?= $entry['id_commande'] ?></td>
                                                <td><?= htmlspecialchars($entry['service_name'] ?? 'N/A') ?></td>
                                                <td><?= date('d/m/Y', strtotime($entry['date_commande'])) ?></td>
                                                <td><?= $entry['quntite_accorde'] ?></td>
                                                <td><?= $entry['quantite_approve'] ?></td>
                                                <td><?= !empty($entry['observation']) ? htmlspecialchars($entry['observation']) : 'Aucune' ?></td>
                                                <td><?= number_format($entry['prix'], 2) ?> DA</td>
                                                <td><?= number_format($entry['total_price'], 2) ?> DA</td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="3"><strong>Total Général</strong></td>
                    <td></td>
                    <td><strong><?= $total_quantity_global ?></strong></td>
                    <td></td>
                    <td><strong><?= number_format($total_global, 2) ?> DA</strong></td>
                </tr>
            </tbody>
        </table>

        <!-- By Service Table -->
        <h5 class="mt-4">Répartition par Service</h5>
        <table class="table table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Service</th>
                    <th>Quantité Approuvée</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history_by_service as $service_name => $service): ?>
                    <tr>
                        <td><?= htmlspecialchars($service_name) ?></td>
                        <td><?= $service['total_quantity'] ?></td>
                        <td><?= number_format($service['total_price'], 2) ?> DA</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-danger">Aucune donnée de consommation trouvée.</div>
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
        <a href="manage_consoumation.php" class="btn btn-secondary">Retour</a>
    </div>
</body>
</html>