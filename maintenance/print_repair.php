<?php
require_once '../includes/auth.php';
checkPermission( ['manage_commands','etat_reparation']);

require_once '../config/db.php';

// Initialize filter variables from GET parameters
$filter_date = isset($_GET['filter_date']) && $_GET['filter_date'] === 'on';
$date_debut = $_GET['date_debut'] ?? null;
$date_fin = $_GET['date_fin'] ?? null;
$filter_status = $_GET['status'] ?? 'all';

// Base query
$sql = "
    SELECT 
        r.*, 
        e.nom_entreprise, 
        e.prix, 
        e.date_intervention,
        p.nom_produit,
        u.nom AS nom_user,
        s.nom_service
    FROM reparations r
    LEFT JOIN entreprises e ON r.id_entreprise = e.id
    LEFT JOIN produits p ON r.id_produit = p.id
    LEFT JOIN users u ON r.id_user = u.id
    LEFT JOIN services s ON r.id_service = s.id  
    WHERE 
        ((r.id_service IS NULL) OR
        (r.id_service IS NOT NULL AND s.status = 'active'))
";

// Add status filter
if ($filter_status !== 'all') {
    $sql .= " AND r.statut = :status";
}

// Add date filter if applied
if ($filter_date && $date_debut && $date_fin) {
    $date_debut .= ' 00:00:00';
    $date_fin .= ' 23:59:59';
    $sql .= " AND r.date_signalement BETWEEN :date_debut AND :date_fin";
}

$sql .= " ORDER BY r.date_signalement DESC";

$stmt = $pdo->prepare($sql);

// Bind parameters
if ($filter_status !== 'all') {
    $stmt->bindParam(':status', $filter_status);
}
if ($filter_date && $date_debut && $date_fin) {
    $stmt->bindParam(':date_debut', $date_debut);
    $stmt->bindParam(':date_fin', $date_fin);
}

$stmt->execute();
$reparations = $stmt->fetchAll(PDO::FETCH_ASSOC);


?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Etat des Réparations</title>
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
        .filter-info {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .badge {
            font-size: 12px;
            padding: 4px 8px;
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
<body>

    <div class="center header">
        <div>Etablissement Public Hospitalier</div>
        <div>"Meslem Tayeb" - MASCARA</div>
    </div>

    <div class="info">
        <div style="float: right;">A MASCARA, le <?php echo date('d/m/Y'); ?></div>
        <div style="clear: both;"></div>
    </div>

    <div class="title">ETAT DES REPARATIONS</div>

    <!-- Filter information -->
    <div class="filter-info">
        <strong>Filtres appliqués:</strong><br>
        Statut: <?php 
            $status_labels = [
                'all' => 'Tous',
                'en_attente' => 'En attente',
                'en_cours' => 'En cours',
                'terminee' => 'Terminée',
                'rejected' => 'Rejetée',
                'non_reperable' => 'Non réparable'
            ];
            echo htmlspecialchars($status_labels[$filter_status]);
        ?><br>
        <?php if ($filter_date && $date_debut && $date_fin): ?>
            Période: du <?php echo htmlspecialchars(substr($date_debut, 0, 10)); ?> 
            au <?php echo htmlspecialchars(substr($date_fin, 0, 10)); ?>
        <?php else: ?>
            Période: Toutes dates
        <?php endif; ?>
    </div>
<?php if (empty($reparations)): ?>
        <div class="alert alert-info">Aucune consultation de réclamations trouvée avec les critères sélectionnés.</div>
    <?php else: ?>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>N°</th>
                <th>N° Inventaire</th>
                <th>Produit</th>
                <th>Service</th>
                <th>Signaleur</th>
                <th>Description</th>
                <th>Date Signalement</th>
                <th>Statut</th>
                <th>Entreprise</th>
                <th>Prix</th>
                <th>Date Intervention</th>
                <th>Réformé</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $counter = 1;
            foreach ($reparations as $r): 
                $badge = [
                    'en_attente' => 'secondary',
                    'en_cours'   => 'primary',
                    'terminee'   => 'success',
                    'rejected'   => 'danger',
                    'non_reperable' => 'dark'
                ];
                
                $statut = $r['statut'] ?? 'en_attente';
                $badge_class = $badge[$statut] ?? 'light';
            ?>
                <tr>
                    <td><?php echo $counter++; ?></td>
                    <td><?php echo htmlspecialchars($r['numero_inventaire']); ?></td>
                    <td><?php echo htmlspecialchars($r['nom_produit'] ?? 'Unknown'); ?></td>
                    <td><?php echo htmlspecialchars($r['nom_service'] ?? 'Unknown'); ?></td>
                    <td><?php echo htmlspecialchars($r['nom_user'] ?? 'Unknown'); ?></td>
                    <td><?php echo nl2br(htmlspecialchars($r['description'])); ?></td>
                    <td><?php echo htmlspecialchars(substr($r['date_signalement'], 0, 10)); ?></td>
                    <td><span class="badge bg-<?php echo $badge_class; ?>"><?php echo $statut; ?></span></td>
                    <td><?php echo htmlspecialchars($r['nom_entreprise'] ?? '-'); ?></td>
                    <td><?php echo $r['prix'] ? htmlspecialchars($r['prix']) . ' DZD' : '-'; ?></td>
                    <td><?php echo $r['date_intervention'] ? htmlspecialchars(substr($r['date_intervention'], 0, 10)) : '-'; ?></td>
                    <td><?php echo $r['reforme'] ? 'Oui' : 'Non'; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">
        <div class="signature-box">
            Le Chef de Service<br><br>
            ________________________
        </div>
        <div class="signature-box">
            Le Responsable Maintenance<br><br>
            ________________________
        </div>
        <div class="signature-box">
            Le Directeur<br><br>
            ________________________
        </div>
         <?php endif; ?>
    </div>

    <div style="text-align:center;margin-top:30px;" id="no-print">
        <button onclick="printPage()" class="btn btn-primary">Imprimer</button>
        <a href="repair_requests.php?status=<?= $filter_status ?><?= $filter_date ? '&filter_date=on&date_debut='.htmlspecialchars(substr($date_debut, 0, 10)).'&date_fin='.htmlspecialchars(substr($date_fin, 0, 10)) : '' ?>" class="btn btn-secondary">Retour</a>
    </div>

</body>
</html>