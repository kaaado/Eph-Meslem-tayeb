<?php
require_once '../includes/auth.php'; 
checkPermission('etat_impression');

require_once '../config/db.php'; 

$user = $_SESSION['user'];

// Fetch all approved commands
$stmt = $pdo->query("
    SELECT 
        c.id AS command_id,c.id_user , u.nom,
        c.date_commande, 
        s.nom_service,
        cd.id_produit, 
        cd.quantite_approve, 
        p.nom_produit,
        p.prix
    FROM commandes c
    JOIN commande_details cd ON c.id = cd.id_commande
    JOIN produits p ON cd.id_produit = p.id
    JOIN users u ON c.id_user = u.id
    LEFT JOIN services s ON c.id_service = s.id
    WHERE c.statut = 'approuve'
      AND (
          c.id_service IS NULL    
          OR s.status = 'active'   
      )
    ORDER BY c.date_commande DESC
");
$commands = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des Commandes</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"></head>
<style>
     :root {
            --primary-color:rgb(0, 0, 0);
            --secondary-color:rgb(0, 0, 0);
            --accent-color: #3498db;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #34495e;
        }
        
     /* Custom Navbar */
        .navbar-custom {
            background-color: var(--primary-color);
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }
        
        .navbar-custom .navbar-brand {
            font-weight: 600;
            color: white;
            transition: all 0.3s;
        }
        
        .navbar-custom .navbar-brand:hover {
            color: var(--light-color);
        }
        
        .navbar-custom .nav-link {
            color: rgba(255,255,255,0.8);
            font-weight: 500;
            padding: 0.5rem 1rem;
            transition: all 0.3s;
        }
        
        .navbar-custom .nav-link:hover,
        .navbar-custom .nav-link:focus {
            color: white;
        }
        
        .navbar-custom .dropdown-menu {
            background-color: var(--secondary-color);
            border: none;
        }
        
        .navbar-custom .dropdown-item {
            color: rgba(255,255,255,0.8);
            transition: all 0.2s;
        }
        
        .navbar-custom .dropdown-item:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .navbar-custom .dropdown-divider {
            border-color: rgba(255,255,255,0.1);
        }
        
        .navbar-custom .text-danger {
            color: #ff6b6b !important;
        }
        
        .navbar-custom .text-danger:hover {
            color: #ff8787 !important;
        }
        
        /* Main Content */
       .container {
            max-width: 1400px;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
            margin-top: 150px;
            margin-bottom: 30px;
        }
        .dropdown-item {
            color: white;
        }

        .dropdown-item:hover {
            color: black;
        }
</style>
<body>
<nav class="navbar navbar-expand-lg navbar-custom navbar-dark">
<div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="../dashboard.php">
            <i class="bi bi-hospital me-2 fs-4"></i> EPH Meslem Tayeb
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarNav" aria-controls="navbarNav"
                aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav mb-2 mb-lg-0 align-items-lg-center">
            <li class="nav-item">
                    <a href="../dashboard.php" class="btn btn-outline-light ms-3">Tableau de bord</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle me-1 fs-5"></i> <?= htmlspecialchars($user['nom']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end bg-dark border-0 shadow">
                        <li><a class="dropdown-item" href="../update_profile.php"><i class="bi bi-gear me-2"></i>Profil</a></li>
                        <li><hr class="dropdown-divider border-light"></li>
                        <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
<div class="container">
    <h3>Liste des Commandes Approuvées</h3>

    <?php if (empty($commands)): ?>
        <div class="alert alert-info">Aucune commande approuvée pour le moment.</div>
    <?php else: ?>
        <table class="table table-bordered">Q
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Service</th>
                    <th>Demendeur</th>
                    <th>Nom de Produit</th>
                    <!-- <th>Quantite</th> -->
                    <th>Date de Commande</th>
                    <th>Total Prix</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($commands as $command): 
                        $total = $command['quantite_approve'] * $command['prix'];
                   ?> 
                   <tr>
                        <td>Commande #<?= $command['command_id'] ?></td>
                        <td><?= htmlspecialchars($command['nom_service']??'N/A') ?></td>
                        <td><?= htmlspecialchars($command['nom']??'N/A') ?></td>
                         <td><?= htmlspecialchars($command['nom_produit']) ?></td> 
                        <!-- <td><?= $command['quantite_approve'] ?></td> -->
                        <td><?= $command['date_commande'] ?></td>
                        <td><?= number_format($total, 2, ',', ' ') ?> DA</td>
                        <td>
                            <a href="print_bon.php?command_id=<?= $command['command_id'] ?>" class="btn btn-primary">Voir & Imprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
