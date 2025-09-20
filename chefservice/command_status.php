<?php
require_once '../includes/auth.php';
checkPermission('make_commands');
require_once '../config/db.php';

// Get user data for the navbar
$user = $_SESSION['user'] ?? ['nom' => 'Admin'];

// Check user role to determine what orders to show
$is_admin = ($_SESSION['user']['role'] ?? '') === 'admin';

// Get orders
if ($is_admin) {
    // Admin can see all orders
    $stmt = $pdo->query("
        SELECT c.*, u.nom as user_name
        FROM commandes c
        LEFT JOIN users u ON c.id_user = u.id
        ORDER BY c.date_commande DESC
    ");
} else {
    // Regular users can only see their own orders
    $stmt = $pdo->prepare("
        SELECT c.*, u.nom as user_name
        FROM commandes c
        LEFT JOIN users u ON c.id_user = u.id
        WHERE c.id_user = ?
        ORDER BY c.date_commande DESC
    ");
    $stmt->execute([$_SESSION['user']['id']]);
}
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to get order details
function getOrderDetails($pdo, $order_id) {
    $stmt = $pdo->prepare("
        SELECT c.observation, cd.*, p.nom_produit, p.prix
        FROM commande_details cd
        JOIN produits p ON cd.id_produit = p.id
        JOIN commandes c ON c.id = cd.id_commande
        WHERE cd.id_commande = ?
    ");
    $stmt->execute([$order_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Update order status if form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_admin && isset($_POST['update_status'])) {
    $commande_id = $_POST['commande_id'];
    $new_status = $_POST['new_status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE commandes SET statut = ? WHERE id = ?");
        $stmt->execute([$new_status, $commande_id]);
        $success_message = "Statut de la commande mis à jour avec succès.";
        
        // Refresh the orders data
        $stmt = $pdo->query("
            SELECT c.*, u.nom as user_name
            FROM commandes c
            LEFT JOIN users u ON c.id_user = u.id
            ORDER BY c.date_commande DESC
        ");
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la mise à jour : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Statut des Commandes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: rgb(0, 0, 0);
            --secondary-color: #1a252f;
            --accent-color: #3498db;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #34495e;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            padding-top: 70px;
        }
        
        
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
        
        .container {
            max-width: 1400px;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
            margin-top: 150px;
            margin-bottom: 30px;
        }
        
        h3 {
            color: var(--dark-color);
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-color);
        }
        
        .table {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table thead th {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--secondary-color);
        }
        
        .table-bordered th,
        .table-bordered td {
            border-color: #dee2e6;
        }
        
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, 0.02);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }
        
        .badge {
            font-weight: 500;
            padding: 5px 8px;
        }
        
        .badge-en-attente {
            background-color: var(--warning-color);
        }
        
        .badge-en-cours {
            background-color: var(--accent-color);
        }
        
        .badge-terminee {
            background-color: var(--success-color);
        }
        
        .badge-annulee {
            background-color: var(--danger-color);
        }
        
        .accordion-button:not(.collapsed) {
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--dark-color);
        }
        
        .accordion-button:focus {
            box-shadow: none;
            border-color: rgba(0,0,0,.125);
        }
        .dropdown-item {
            color: white;
        }

        .dropdown-item:hover {
            color: black;
        }
        
        @media (max-width: 992px) {
            .container {
                padding: 20px;
            }
            
            .table-responsive {
                display: block;
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }
        
        @media (max-width: 768px) {
            body {
                padding-top: 60px;
            }
            
            .container {
                margin-top: 15px;
            }
        }
    </style>
</head>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Statut des Commandes</h3>
            <a href="make_command.php" class="btn btn-success">
                <i class="bi bi-plus-circle"></i> Nouvelle Commande
            </a>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?= $success_message ?></div>
    <?php elseif (isset($error_message)): ?>
        <div class="alert alert-danger"><?= $error_message ?></div>
    <?php endif; ?>

    <?php if (empty($commandes)): ?>
        <div class="alert alert-info">Aucune commande trouvée.</div>
    <?php else: ?>
        <div class="accordion" id="ordersAccordion">
            <?php foreach ($commandes as $commande): ?>
                <?php 
                $details = getOrderDetails($pdo, $commande['id']);
                $status_class = '';
                switch ($commande['statut']) {
                    case 'approuve': $status_class = 'badge-terminee'; break;
                    case 'en_attente': $status_class = 'badge-en-attente'; break;
                    case 'en_cours': $status_class = 'badge-en-cours'; break;
                    case 'refusee': $status_class = 'badge-annulee'; break;
                    default: $status_class = 'bg-secondary';
                }
                ?>
                <div class="accordion-item mb-3 border-0 shadow-sm">
                    <h2 class="accordion-header" id="heading<?= $commande['id'] ?>">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" 
                                data-bs-target="#collapse<?= $commande['id'] ?>" aria-expanded="false" 
                                aria-controls="collapse<?= $commande['id'] ?>">
                            <div class="d-flex justify-content-between w-100 pe-3">
                                <div>
                                    <span class="me-3">Commande #<?= $commande['id'] ?></span>
                                    <span class="me-3"><?= date('d/m/Y H:i', strtotime($commande['date_commande'])) ?></span>
                                    <?php if ($is_admin): ?>
                                        <span class="me-3"><?= htmlspecialchars($commande['user_name'] ?? 'Utilisateur inconnu') ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="badge <?= $status_class ?>">
                                    <?= ucfirst(str_replace('_', ' ', $commande['statut'])) ?>
                                </span>
                            </div>
                        </button>
                    </h2>
                    <div id="collapse<?= $commande['id'] ?>" class="accordion-collapse collapse" 
                         aria-labelledby="heading<?= $commande['id'] ?>" data-bs-parent="#ordersAccordion">
                        <div class="accordion-body">
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Produit</th>
                                            <th>Quantité</th>
                                            <th>Observation</th>
                                            <th>Prix</th>
                                            <th>Total Prix</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $total_commande = 0;
                                        foreach ($details as $detail): 
                                            $total = $detail['quantite'] * $detail['prix'];
                                            $total_commande += $total;
                                        ?>
                                            <tr>
                                                <td><?= htmlspecialchars($detail['nom_produit']) ?></td>
                                                <td><?= $detail['quantite_approve'] ? $detail['quantite_approve'] : $detail['quantite']  ?></td>
                                                 <td><?= htmlspecialchars($detail['observation'])  ?></td>
                                                <td><?= number_format($detail['prix'], 2, ',', ' ') ?> DA</td>
                                                <td><?= number_format( $total, 2, ',', ' ') ?> DA</td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="table-active">
                                            <td colspan="4" class="text-end"><strong>Total commande</strong></td>
                                            <td><strong><?= number_format($total_commande, 2, ',', ' ') ?> DA</strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                 
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>