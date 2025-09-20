<?php
require_once '../includes/auth.php';
checkPermission('manage_services');
require_once '../config/db.php';

// Get active services
$stmt_services = $pdo->query("SELECT s.*, u.nom AS chef_nom, u.email AS chef_email 
                             FROM services s
                             LEFT JOIN users u ON s.id_chef_service = u.id
                             WHERE s.status = 'active'");
$services = $stmt_services->fetchAll(PDO::FETCH_ASSOC);

// Get current date and user
$current_date = date('d/m/Y');
$user = $_SESSION['user'] ?? ['nom' => 'Admin'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Services - EPH Meslem Tayeb</title>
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
            /* Hide URL in print */
            a[href]:after {
                content: none !important;
            }
            /* Prevent page breaks inside table rows */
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
        <div>Liste des Services Actifs</div>
        <div style="float: right;">Date: <?= $current_date ?></div>
        <div style="clear: both;"></div>
    </div>

    <div class="title">FICHE DES SERVICES</div>
    <div class="small-text">(Liste complète des services enregistrés)</div>

    <?php if (!empty($services)): ?>
        <table class="table table-bordered mt-4">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom du Service</th>
                    <th>Chef de Service</th>
                    <th>Email du Chef</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td><?= $service['id'] ?></td>
                        <td><?= htmlspecialchars($service['nom_service']) ?></td>
                        <td><?= $service['chef_nom'] ? htmlspecialchars($service['chef_nom']) : 'Aucun' ?></td>
                        <td><?= $service['chef_email'] ? htmlspecialchars($service['chef_email']) : 'Aucun' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-info">Aucun service actif enregistré pour le moment.</div>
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
        <a href="manage_services.php" class="btn btn-secondary">Retour</a>
    </div>
</body>
</html>