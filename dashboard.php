<?php
require_once 'includes/auth.php'; 
require_once 'config/db.php';

$user = $_SESSION['user'];
$permissions = isset($user['permissions']) ? explode(',', $user['permissions']) : [];

$lowStockProducts = [];
$inactiveServices = [];
$inactiveFournisseurs = [];

function hasPermission($permissions, $permission) {
    return in_array($permission, $permissions);
}


if ($user = $_SESSION['user']) {
    try {
        // Get low stock products
        $stmt = $pdo->query("SELECT nom_produit, quantite, quantite_min FROM produits WHERE quantite < quantite_min AND inventaire = 'oui' ORDER BY (quantite/quantite_min) ASC");
        $lowStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get inactive services if user has permission
        if (hasPermission($permissions, 'manage_services')) {
            $stmt = $pdo->query("SELECT id, nom_service FROM services WHERE status = 'inactive'");
            $inactiveServices = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $hasInactiveServices = !empty($inactiveServices);
        }
        
        // Get inactive fournisseurs if user has permission
        if (hasPermission($permissions, 'manage_fournisseurs')) {
            $stmt = $pdo->query("SELECT id, nom AS nom_fournisseur FROM fournisseurs WHERE status = 'inactive'");
            $inactiveFournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $hasInactiveFournisseurs = !empty($inactiveFournisseurs);
        }
    } catch (PDOException $e) {
        $stockError = "Erreur lors du chargement des données: " . $e->getMessage();
    }
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord - Stock Hôpital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background-color: #e0f7fa;
            min-height: 100vh;
            overflow-x: hidden;
        }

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


        .dashboard-title {
            font-weight: bold;
            margin-bottom: 30px;
            animation: fadeInDown 0.8s ease-out;
        }

        .card-role {
            min-height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: fadeInUp 0.7s ease-in-out;
        }

        .card-role:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
        }

        .card a {
            text-decoration: none;
            color: inherit;
        }

        /* Stock alert table styles */
        .stock-alert {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-top: 30px;
            padding: 20px;
            animation: fadeIn 1s ease-out;
        }
        
        .stock-alert h4 {
            color: #dc3545;
            margin-bottom: 20px;
            border-bottom: 2px solid #dc3545;
            padding-bottom: 10px;
        }
        
        .alert-table {
            width: 100%;
        }
        
        .alert-table th {
            background-color: #f8f9fa;
            position: sticky;
            top: 0;
        }
        
        .low-stock {
            color: #dc3545;
            font-weight: bold;
        }
        
        .critical-stock {
            background-color: rgba(220, 53, 69, 0.1);
        }

        .dropdown-item {
            color: white;
        }

        .dropdown-item:hover {
            color: black;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

         .dashboard-card {
        border-radius: 12px;
        border: 1px solid rgba(0,0,0,0.05);
        transition: all 0.3s ease;
        overflow: hidden;
        box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        background-color: white;
    }
    
    .dashboard-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        border-color: rgba(0,0,0,0.1);
    }
    
    .dashboard-card .icon-wrapper {
        transition: all 0.3s ease;
    }
    
    .dashboard-card:hover .icon-wrapper {
        transform: scale(1.1);
    }
    
    .section-title {
        font-weight: 600;
        color: #495057;
        letter-spacing: 0.5px;
    }
    
    .welcome-header {
        box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        border: 1px solid rgba(0,0,0,0.03);
    }
    
    .stock-alert-section {
        border-radius: 12px;
    }
    
    .stock-alert-section .card-header {
        border-radius: 12px 12px 0 0 !important;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .col-md-3 {
            flex: 0 0 50%;
            max-width: 50%;
        }
    }
    
    @media (max-width: 576px) {
        .col-md-3 {
            flex: 0 0 100%;
            max-width: 100%;
        }
    }

/* service alert  Styles */

.alert-list {
    max-height: 200px;
    overflow-y: auto;
    scrollbar-width: thin;
}

.alert-list::-webkit-scrollbar {
    width: 5px;
}

.alert-list::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.alert-list::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 10px;
}

.alert-list::-webkit-scrollbar-thumb:hover {
    background: #aaa;
}

.alert-warning {
    background-color: rgba(255, 193, 7, 0.15);
    border-color: rgba(255, 193, 7, 0.3);
    color: #856404;
}

.alert-danger {
    background-color: rgba(220, 53, 69, 0.15);
    border-color: rgba(220, 53, 69, 0.3);
    color: #721c24;
}

.btn-outline-warning:hover {
    color: #fff;
}

.btn-outline-danger:hover {
    color: #fff;
}

/* Animation for alerts */
.fade-in {
    animation: fadeIn 0.5s ease-in-out;
}


    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-custom navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <i class="bi bi-hospital me-2 fs-4"></i> EPH Meslem Tayeb
        </a>        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarNav" aria-controls="navbarNav"
                aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
            <ul class="navbar-nav mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle me-1 fs-5"></i> <?= htmlspecialchars($user['nom']) ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end bg-dark border-0 shadow ">
                        <li><a class="dropdown-item  " href="update_profile.php"><i class="bi bi-gear me-2 "></i>Profil</a></li>
                        <li><hr class="dropdown-divider border-light"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Dashboard Content -->
<div class="container mt-5">
    <!-- Welcome Header with Improved Styling -->
    <div class="welcome-header text-center mb-5 p-4 rounded-3" style="background: linear-gradient(135deg, #f8f9fa, #e9ecef); border-left: 5px solid #3498db;">
        <h3 class="dashboard-title mb-2">Bienvenue, <span class="text-primary"><?= htmlspecialchars($user['nom']) ?></span></h3>
        <div class="badge bg-dark fs-6 p-2">
            <i class="bi bi-person-badge me-1"></i><?= $user['role'] ?? 'User' ?>
        </div>
    </div>

  <!-- Cards Grid with Improved Layout -->
<div class="row g-4 justify-content-center">
    <?php 
    // Define card colors and icons for different permissions
    $permissionStyles = [
        'manage_users' => ['color' => 'primary', 'icon' => '👤'],
        'manage_products' => ['color' => 'secondary', 'icon' => '📦'],
        'statique' => ['color' => 'secondary', 'icon' => '📊'],
        'manage_services' => ['color' => 'success', 'icon' => '🏥'],
        'manage_fournisseurs' => ['color' => 'info', 'icon' => '🏷️'],
        'manage_inventory' => ['color' => 'warning', 'icon' => '📋'],
        'manage_commands' => ['color' => 'info', 'icon' => '📑'],
        'make_commands' => ['color' => 'primary', 'icon' => '📋'],
        'etat_impression' => ['color' => 'danger', 'icon' => '🖨️'],
        'etat_reparation' => ['color' => 'info', 'icon' => '🛠️'],
        'report_repairr' => ['color' => 'danger', 'icon' => '📝'],
        'manage_consoumation' => ['color' => 'success', 'icon' => '📈'],
        'update_profile' => ['color' => 'dark', 'icon' => '⚙️']
    ];
    
    // Define the card order and grouping
    $cardGroups = [
        'Administration' => [
            'manage_users' => ['url' => 'admin/add_user.php', 'text' => 'Gérer les utilisateurs'],
            'manage_products' => [
                'url' => 'admin/display_products.php', 
                'text' => 'Gérer les produits',
                'required_permissions' => ['manage_products', 'statique'] 
            ],
            'manage_services' => ['url' => 'admin/manage_services.php', 'text' => 'Gérer les services'],
            'manage_fournisseurs' => ['url' => 'admin/manage_fournisseurs.php', 'text' => 'Gérer les fournisseurs'],
            'manage_inventory' => ['url' => 'admin/manage_inventory.php', 'text' => 'Gérer l\'inventaire'],
            'manage_commands' => ['url' => 'econom/manage_commands.php', 'text' => 'Gérer les commandes'],
            'manage_consoumation' => ['url' => 'admin/manage_consoumation.php', 'text' => 'Voir Consommation'],
        ],
        'Commandes' => [
            'make_commands' => ['url' => 'chefservice/command_status.php', 'text' => 'Statut des commandes'],
            'make_commands_2' => ['url' => 'chefservice/my_product.php', 'text' => 'Commandes approuvées']
        ],
        'Maintenance' => [
            'etat_reparation' => ['url' => 'maintenance/repair_requests.php', 'text' => 'Consultation des réclamations', 'required_permissions' => ['manage_commands', 'etat_reparation']],
            'report_repairr' => ['url' => 'chefservice/report_repair.php', 'text' => 'Demandes une réparation', 'required_permissions' => ['report_repairr', 'make_commands'] ],
            'etat_reparation_2' => ['url' => 'refuse/refuse.php', 'text' => 'Réforme']
        ],
        'Autres' => [
            'etat_impression' => ['url' => 'secretaire/command.php', 'text' => 'Imprimer bon de commande'],
            'update_profile' => ['url' => 'update_profile.php', 'text' => 'Mettre à jour le profil']
        ]
    ];
    
    // Render each card group
   foreach ($cardGroups as $groupTitle => $groupCards): 
    $hasPermissions = false;
    foreach ($groupCards as $perm => $card) {
        $actualPerm = preg_replace('/_\d+$/', '', $perm); 
        
        if ($perm === 'update_profile') {
            $hasPermissions = true;
            break;
        }
        // Check for multiple permissions
        if (isset($card['required_permissions'])) {
            foreach ($card['required_permissions'] as $requiredPerm) {
                if (hasPermission($permissions, $requiredPerm)) {
                    $hasPermissions = true;
                    break 2;
                }
            }
        }
        // Normal single permission check (using cleaned permission key)
        elseif (strpos($actualPerm, '_') !== false && hasPermission($permissions, $actualPerm)) {
            $hasPermissions = true;
            break;
        }
    }
    
    if ($hasPermissions):
?>
<div class="col-12 mb-4">
    <h5 class="section-title mb-3 ps-2 border-start border-3 border-primary">
        <i class="bi bi-collection me-2"></i><?= $groupTitle ?>
    </h5>
    <div class="row g-3">
        <?php foreach ($groupCards as $perm => $card): 
            $actualPerm = preg_replace('/_\d+$/', '', $perm); 
            
            // Handle special cases
            if ($perm === 'update_profile') {
                $hasPerm = true;
            }
            // Handle cards with multiple permission requirements
            elseif (isset($card['required_permissions'])) {
                $hasPerm = false;
                foreach ($card['required_permissions'] as $requiredPerm) {
                    if (hasPermission($permissions, $requiredPerm)) {
                        $hasPerm = true;
                        break;
                    }
                }
            }
            // Normal single permission check (using cleaned permission key)
            else {
                $hasPerm = hasPermission($permissions, $actualPerm);
            }
            
            if ($hasPerm):
                $style = $permissionStyles[$actualPerm] ?? ['color' => 'dark', 'icon' => '📋'];
        ?>
        <div class="col-md-3 col-sm-6">
            <a href="<?= $card['url'] ?>" class="card dashboard-card text-decoration-none h-100">
                <div class="card-body text-center p-4">
                    <div class="icon-wrapper mb-3 rounded-circle bg-<?= $style['color'] ?> bg-opacity-10 p-3 d-inline-block">
                        <span class="display-5"><?= $style['icon'] ?></span>
                    </div>
                    <h5 class="card-title text-<?= $style['color'] ?> mb-0"><?= $card['text'] ?></h5>
                </div>
                <div class="card-footer bg-transparent border-top-0 text-end">
                    <span class="badge bg-<?= $style['color'] ?>">Accéder <i class="bi bi-arrow-right"></i></span>
                </div>
            </a>
        </div>
        <?php endif; endforeach; ?>
    </div>
</div>
<?php endif; endforeach; ?>

</div>

<!-- Inactive Items Alerts  -->
<?php if ((hasPermission($permissions, 'manage_services') && $hasInactiveServices) || 
          (hasPermission($permissions, 'manage_fournisseurs') && $hasInactiveFournisseurs)): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0 overflow-hidden">
            <div class="card-header bg-white border-0">
                <h5 class="mb-0 d-flex align-items-center">
                    <i class="bi bi-exclamation-diamond-fill text-warning me-2"></i>
                    <span>Alertes d'Inactivité</span>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="row g-0">
                    <?php if (hasPermission($permissions, 'manage_services') && $hasInactiveServices): ?>
                    <div class="col-lg-6 border-end">
                        <div class="p-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-warning bg-opacity-10 rounded p-2 me-3">
                                    <i class="bi bi-hospital text-warning fs-3"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1 text-warning">Services Inactifs</h6>
                                    <span class="text-muted small"><?= count($inactiveServices) ?> service(s) nécessite(nt) votre attention</span>
                                </div>
                            </div>
                            
                            <div class="alert-list">
                                <?php foreach ($inactiveServices as $service): ?>
                                <div class="alert alert-warning alert-dismissible fade show mb-2 py-2 px-3 d-flex align-items-center">
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                    <span class="flex-grow-1"><?= htmlspecialchars($service['nom_service']) ?></span>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="text-end mt-3">
                                <a href="admin/manage_services.php" class="btn btn-sm btn-outline-warning">
                                    <i class="bi bi-arrow-right-circle me-1"></i> Gérer les services
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (hasPermission($permissions, 'manage_fournisseurs') && $hasInactiveFournisseurs): ?>
                    <div class="col-lg-6">
                        <div class="p-4">
                            <div class="d-flex align-items-center mb-3">
                                <div class="bg-danger bg-opacity-10 rounded p-2 me-3">
                                    <i class="bi bi-truck text-danger fs-3"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1 text-danger">Fournisseurs Inactifs</h6>
                                    <span class="text-muted small"><?= count($inactiveFournisseurs) ?> fournisseur(s) nécessite(nt) votre attention</span>
                                </div>
                            </div>
                            
                            <div class="alert-list">
                                <?php foreach ($inactiveFournisseurs as $fournisseur): ?>
                                <div class="alert alert-danger alert-dismissible fade show mb-2 py-2 px-3 d-flex align-items-center">
                                    <i class="bi bi-exclamation-octagon-fill me-2"></i>
                                    <span class="flex-grow-1"><?= htmlspecialchars($fournisseur['nom_fournisseur']) ?></span>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="text-end mt-3">
                                <a href="admin/manage_fournisseurs.php" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-arrow-right-circle me-1"></i> Gérer les fournisseurs
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

    <!-- Low Stock Alert Section -->
    <?php if (hasPermission($permissions, 'manage_products') || hasPermission($permissions, 'statique')): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card stock-alert-section border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h4 class="mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i>
                        Alertes de Stock
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($lowStockProducts)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Produit</th>
                                    <th class="text-end">Quantité Actuelle</th>
                                    <th class="text-end">Quantité Minimum</th>
                                    <th class="text-center">Niveau d'Alerte</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowStockProducts as $product): 
                                    $percentage = ($product['quantite'] / $product['quantite_min']) * 100;
                                    $isCritical = $percentage < 50;
                                ?>
                                <tr class="<?= $isCritical ? 'table-danger' : 'table-warning' ?>">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="me-3">
                                                <i class="bi bi-<?= $isCritical ? 'exclamation-octagon' : 'exclamation-triangle' ?>-fill fs-5"></i>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($product['nom_produit']) ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-end"><?= htmlspecialchars($product['quantite']) ?></td>
                                    <td class="text-end"><?= htmlspecialchars($product['quantite_min']) ?></td>
                                    <td class="text-center">
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar bg-<?= $isCritical ? 'danger' : 'warning' ?>" 
                                                 role="progressbar" 
                                                 style="width: <?= min(100, $percentage) ?>%" 
                                                 aria-valuenow="<?= $percentage ?>" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                                <?= round($percentage) ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php elseif (isset($stockError)): ?>
                    <div class="alert alert-danger d-flex align-items-center">
                        <i class="bi bi-exclamation-octagon-fill me-2 fs-4"></i>
                        <div><?= $stockError ?></div>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-success d-flex align-items-center">
                        <i class="bi bi-check-circle-fill me-2 fs-4"></i>
                        <div>Aucun produit en stock faible actuellement</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>


    

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


