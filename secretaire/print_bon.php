<?php
require_once '../includes/auth.php'; 
checkPermission( ['etat_impression','make_commands']);

require_once '../config/db.php'; 
// Récupérer l'ID depuis l'URL
$id_commande = $_GET['command_id'] ?? null;

if (!$id_commande) {
    die("Aucune commande sélectionnée.");
}

$stmt = $pdo->prepare("
    SELECT 
        c.id AS command_id, 
        c.date_commande, 
        c.observation,
        s.nom_service,
        cd.id_produit, 
        cd.quantite_approve AS quantite_approvee,
        cd.quantite AS quantite_accordee, 
        p.nom_produit,
        p.prix,c.id_user ,u.id, u.nom
    FROM commandes c
    JOIN commande_details cd ON c.id = cd.id_commande
    JOIN produits p ON cd.id_produit = p.id
    JOIN users u ON c.id_user = u.id
    LEFT JOIN services s ON c.id_service = s.id
    WHERE c.statut = 'approuve'
      AND c.id = ?
      AND (
          c.id_service IS NULL OR s.status = 'active'
      )
    GROUP BY p.nom_produit
    ORDER BY c.date_commande DESC
");

$stmt->execute([$id_commande]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($items)) {
    die("Aucune commande trouvée avec cet ID ou non approuvée.");
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bon Interne - Commande</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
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

    <?php if (isset($items)): ?>
        <div class="info">
            <div><div>Service: <?php echo htmlspecialchars($items[0]['nom_service']??'N/A'); ?></div>
            <div>Demendeur: <?php echo htmlspecialchars($items[0]['nom']??'N/A'); ?></div>
        </div>
            
            <div style="float: right;">A MASCARA, le <?php echo date('d/m/Y'); ?></div>
            <div style="clear: both;"></div>
        </div>

        <div class="title">BON INTERNE DE COMMANDE</div>

        <div class="small-text">(Commande - Supplément - Réintégration - Mutation - Réforme)<br>(à adresser au bureau des inventaires)</div>

        <table class="table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Quantité Accordée</th>
                    <th>Quantité Approuvée</th>
                    <th>Date de Commande</th>
                    <th>Total Prix</th>
                    <th>OBSERVATIONS</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $code = 1;
                foreach ($items as $item): 
                $total = $item['quantite_approvee'] * $item['prix'];

                ?>
                    <tr>
                        <td><?php echo str_pad($code++, 2, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo htmlspecialchars($item['quantite_accordee']); ?></td>
                        <td><?php echo htmlspecialchars($item['quantite_approvee']); ?></td>
                        <td><?php echo htmlspecialchars($item['date_commande']);?></td>
                        <td><?= number_format($total, 2, ',', ' ') ?> DA</td>
                        <td><?php echo htmlspecialchars($item['observation']);?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="footer">
            <div class="signature-box">
                Le Chef de Service Demandeur<br><br>
            </div>
            <div class="signature-box">
                L'Econome<br><br>
            </div>
            <div class="footer">
            <div class="signature-box">
                Le Magasinier(pour le Service)<br><br>
            </div>
            <div class="signature-box">
                Je soussigné M…<br><br>
                Certifie avoir pris ce jour…<br><br>
                   articles accordés dans la colonne 4 
            </div>
        </div>

        <div style="text-align:center;margin-top:30px;" id="no-print">
            <button onclick="printPage()" class=" btn btn-primary">Imprimer</button>
        </div>
    <?php else: ?>
        <div class="alert alert-danger">Aucune commande sélectionnée.</div>
    <?php endif; ?>

</body>
</html>
