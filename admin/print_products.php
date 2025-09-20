<?php
require_once '../includes/auth.php';
checkPermission(['manage_products','statique']);
require_once '../config/db.php';

// Initialize all variables
$filter_date = isset($_GET['filter_date']) && $_GET['filter_date'] === 'on';
$filter_fournisseur = isset($_GET['filter_fournisseur']) && $_GET['filter_fournisseur'] === 'on';
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : null;
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : null;
$fournisseur_id = $_GET['fournisseur_id'] ?? null;
$search_term = isset($_GET['search_term']) ? strtolower(trim($_GET['search_term'])) : null;
$filter_description = '';

// Validate dates
if ($filter_date) {
    if (!strtotime($date_debut) || !strtotime($date_fin)) {
        $filter_date = false;
        $date_debut = null;
        $date_fin = null;
    } else {
        // Format dates for display
        $display_date_debut = date('d/m/Y', strtotime($date_debut));
        $display_date_fin = date('d/m/Y', strtotime($date_fin));
        $filter_description .= "\n Filtre date: du $display_date_debut au $display_date_fin ";
    }
}

$query = "SELECT * FROM produits";
$params = [];
$conditions = [];

// Add date filter to query if valid
if ($filter_date && $date_debut && $date_fin) {
    $date_debut_formatted = date('Y-m-d 00:00:00', strtotime($date_debut));
    $date_fin_formatted = date('Y-m-d 23:59:59', strtotime($date_fin));
    
    $conditions[] = "date_ajout >= ? AND date_ajout <= ?";
    $params[] = $date_debut_formatted;
    $params[] = $date_fin_formatted;
}

// Add supplier filter
if ($filter_fournisseur && $fournisseur_id) {
    $conditions[] = "id_fournisseur = ?";
    $params[] = $fournisseur_id;
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY date_ajout DESC";

// Get filtered products
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Apply search filter if provided
if (!empty($search_term)) {
    $produits = array_filter($produits, function($p) use ($search_term) {
        return strpos(strtolower($p['nom_produit']), $search_term) !== false || 
               strpos(strtolower($p['description']), $search_term) !== false ||
               strpos(strtolower($p['categorie']), $search_term) !== false;
    });
    
    $filter_description .= "\n Recherche: " . htmlspecialchars($search_term) . " ";
}

// Get suppliers data
$stmt_fournisseur = $pdo->query("SELECT * FROM fournisseurs");
$fournisseurs = $stmt_fournisseur->fetchAll(PDO::FETCH_ASSOC);

// Add supplier info to filter description if applicable
if ($filter_fournisseur && $fournisseur_id) {
    $selected_fournisseur = array_filter($fournisseurs, function($f) use ($fournisseur_id) {
        return $f['id'] == $fournisseur_id;
    });
    
    if (!empty($selected_fournisseur)) {
        $selected_fournisseur = reset($selected_fournisseur);
        $filter_description .= "\n Fournisseur: " . htmlspecialchars($selected_fournisseur['nom']);
        
        if (isset($selected_fournisseur['status']) && strtolower($selected_fournisseur['status']) == 'inactive') {
            $filter_description .= ' <span class="badge-inactif">inactif</span>';
        }
        
$filter_description = trim($filter_description);
    }
}

// Get current date and user
$current_date = date('d/m/Y');
$user = $_SESSION['user'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Produits - EPH Meslem Tayeb</title>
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
        .alert-stock {
            background-color: #fff3cd !important;
        }
        .badge-inactif {
            background-color: #f8d7da;
            color: #721c24;
            padding: 2px 4px;
            border-radius: 4px;
            font-size: 0.8em;
            margin-left: 5px;
            display: inline-block;
        }
        .filter-info {
            margin: 10px 0;
            padding: 8px;
            background-color: #f8f9fa;
            border-left: 4px solid #6c757d;
            font-size: 14px;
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
        <div>Gestion des Produits</div>
        <div style="float: right;">Date: <?= $current_date ?></div>
        <div style="clear: both;"></div>
    </div>

    <div class="title">LISTE DES PRODUITS</div>
    <div class="small-text">(Détail des produits en stock)</div>

    <?php if ($filter_description): ?>
    <div class="filter-info">
        <strong>Filtres appliqués:</strong> <?= nl2br($filter_description) ?>
    </div>
<?php endif; ?>

    <?php if (!empty($produits)): ?>
        <table class="table table-bordered mt-4">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Catégorie</th>
                    <th>Quantité</th>
                    <th>Min</th>
                    <th>Prix (DA)</th>
                    <th>Description</th>
                    <th>Fournisseur</th>
                    <th>Date Ajout</th>
                    <th>Inventaire</th>
                    <th>État Stock</th>
                </tr>
            </thead>
            <tbody>
                <?php $i=1 ?>
                <?php foreach ($produits as $p):  
                $alerte_stock = ($p['quantite'] <= $p['quantite_min']);
                ?>
                    <tr class="<?= $alerte_stock ? 'alert-stock' : '' ?>">
                        <td><?= $i++; ?></td>
                        <td><?= htmlspecialchars($p['nom_produit']) ?></td>
                        <td><?= htmlspecialchars($p['categorie']) ?></td>
                        <td><?= $p['quantite'] ?></td>
                        <td><?= $p['quantite_min'] ?></td>
                        <td><?= number_format($p['prix'], 2, ',', ' ') ?></td>
                        <td><?= htmlspecialchars($p['description']) ?></td>
                        <td>
                            <?php
                            $f = array_filter($fournisseurs, function($x) use ($p) {
                                return $x['id'] == $p['id_fournisseur'];
                            });
                            if ($f) {
                                $fournisseur = array_values($f)[0];
                                echo htmlspecialchars($fournisseur['nom']);

                                if (isset($fournisseur['status']) && strtolower($fournisseur['status']) == 'inactive') {
                                    echo ' <span class="badge-inactif">inactif</span>';
                                }
                            } else {
                                echo 'Inconnu';
                            }
                            ?>
                        </td>
                        <td><?= date('d/m/Y', strtotime($p['date_ajout'])) ?></td>
                        <td><?= htmlspecialchars($p['inventaire']) === 'oui' ? 'Oui' : 'Non' ?></td>
                        <td><?= $alerte_stock ? 'Stock faible' : 'OK' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info">Aucun produit trouvé avec les critères sélectionnés.</div>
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
        <a href="display_products.php" class="btn btn-secondary">Retour</a>
    </div>
</body>
</html>