<?php
require_once '../includes/auth.php'; 
checkPermission('manage_consoumation');
require_once '../config/db.php'; 

// Get user data for the navbar
$user = $_SESSION['user'] ?? ['nom' => 'Admin'];

// Récupérer les produits
$stmt_product = $pdo->query("SELECT * FROM produits");
$produits = $stmt_product->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les services
$stmt_service = $pdo->query("SELECT * FROM services WHERE status = 'active'");  
$services = $stmt_service->fetchAll(PDO::FETCH_ASSOC);

// Filtrage des produits
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter'])) {
    $filter_date = isset($_POST['filter_date']) && $_POST['filter_date'] === 'on';
    $filter_service = isset($_POST['filter_service']) && $_POST['filter_service'] === 'on';
    $filtered_products = [];
    $history_by_product = [];
    $history_by_service = [];
    $total_global = 0;
    $total_quantity_global = 0;

    // Check if at least one filter criterion is selected
    if (!$filter_date && !$filter_service) {
        $error_message = "Veuillez sélectionner au moins un critère de filtrage (Date ou Service).";
    } else {
        $conditions = [];
        $params = [];

        if ($filter_date) {
            $date_debut = $_POST['date_debut'] ?? null;
            $date_fin = $_POST['date_fin'] ?? null;
            
            // Validate dates
            if ($date_debut && $date_fin) {
                // Verify dates are in correct order
                if (strtotime($date_debut) > strtotime($date_fin)) {
                    // Swap dates if they're in wrong order
                    list($date_debut, $date_fin) = array($date_fin, $date_debut);
                }
                
                // Add date conditions to query
                $conditions[] = "c.date_commande BETWEEN ? AND ?";
                $params[] = $date_debut . ' 00:00:00';
                $params[] = $date_fin . ' 23:59:59';
            } else {
                $error_message = "Veuillez spécifier une plage de dates valide.";
                $filter_date = false;
            }
        }
        
        // Filter by service
        if ($filter_service) {
            $service_id = $_POST['service_id'];
            $conditions[] = "c.id_service = ?";
            $params[] = $service_id;
        }

        // Always include the statut condition
        $conditions[] = "c.statut = ?";
        $params[] = 'approuve';

        // Build the WHERE clause
        $where_clause = "WHERE " . implode(" AND ", $conditions);

        // Query for filtered products
        $query = "
            SELECT 
                p.id, 
                p.nom_produit, 
                p.prix,
                s.nom_service AS service_name,
                cd.quantite AS quntite_accorde,
                cd.quantite_approve,
                (cd.quantite_approve * p.prix) AS total_price,
                c.date_commande,cd.id_commande AS id_commande,
                c.observation   
            FROM commandes c
            JOIN commande_details cd ON c.id = cd.id_commande
            JOIN produits p ON cd.id_produit = p.id
            LEFT JOIN services s ON c.id_service = s.id  
            $where_clause
            ORDER BY p.nom_produit, s.nom_service
        ";

        $stmt_filtered = $pdo->prepare($query);
        $stmt_filtered->execute($params);
        $filtered_products = $stmt_filtered->fetchAll(PDO::FETCH_ASSOC);

        // Calculate totals by product and by service
        if (!empty($filtered_products)) {
            foreach ($filtered_products as $product) {
                $prod_id = $product['id'];
                $service_name = $product['service_name']??'N/A';
                
                // By product
                if (!isset($history_by_product[$prod_id])) {
                    $history_by_product[$prod_id] = [
                        'nom_produit' => $product['nom_produit'],
                        'total_quantity' => 0,
                        'total_price' => 0,
                        'services' => []
                    ];
                }
                $history_by_product[$prod_id]['total_quantity'] += $product['quantite_approve'];
                $history_by_product[$prod_id]['total_price'] += $product['total_price'];
                
                // By service
                if (!isset($history_by_service[$service_name])) {
                    $history_by_service[$service_name] = [
                        'total_quantity' => 0,
                        'total_price' => 0,
                        'products' => []
                    ];
                }
                $history_by_service[$service_name]['total_quantity'] += $product['quantite_approve'];
                $history_by_service[$service_name]['total_price'] += $product['total_price'];
                
                // Global totals
                $total_quantity_global += $product['quantite_approve'];
                $total_global += $product['total_price'];
            }
        }
    }
}

// Store data in session for printing
$_SESSION['filtered_products'] = $filtered_products ?? [];
$_SESSION['history_by_service'] = $history_by_service ?? [];
$_SESSION['total_global'] = $total_global ?? 0;
$_SESSION['total_quantity_global'] = $total_quantity_global ?? 0;
$_SESSION['filter_service'] = $filter_service ?? false;
$_SESSION['filter_date'] = $filter_date ?? false;
$_SESSION['date_debut'] = $_POST['date_debut'] ?? ''; 
$_SESSION['date_fin'] = $_POST['date_fin'] ?? '';
$_SESSION['service_name'] = $service_name ?? 'N/A';

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion de Consoumation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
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
            --font-primary: 'Poppins', sans-serif;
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
            font-family: var(--font-primary);
        }
        
        .navbar-custom .navbar-brand {
            font-weight: 600;
            color: white;
            transition: all 0.3s;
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
            transform: translateY(-2px);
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
            transform: translateX(5px);
        }
        
       .main-container {
            max-width: 1800px;
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-top: 30px;
            margin-bottom: 30px;
        }
        
        .page-title {
            color: var(--dark-color);
            font-weight: 600;
            margin-bottom: 1.5rem;
            position: relative;
            padding-bottom: 0.5rem;
        }
        
        .page-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--accent-color);
            border-radius: 3px;
        }
        
        .section-title {
            color: var(--secondary-color);
            font-weight: 500;
            margin: 1.5rem 0 1rem;
        }
        
        .card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .summary-card {
            border-left: 4px solid var(--accent-color);
            margin-bottom: 20px;
        }
        
        .table {
            font-size: 0.9rem;
        }
        
        .table thead th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 500;
            border: none;
        }
        
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(248, 249, 250, 0.5);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }
        
        .btn {
            font-weight: 500;
            border-radius: 6px;
            padding: 8px 16px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            border-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn-outline-light:hover {
            transform: translateY(-2px);
        }
        
        .badge {
            font-weight: 500;
            padding: 5px 8px;
            border-radius: 50px;
        }
        
        .alert {
            border-radius: 8px;
        }
        
        .form-control, .form-select {
            border-radius: 6px;
            padding: 8px 12px;
            border: 1px solid #ddd;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        
        .form-check-input:checked {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .total-row {
            font-weight: 600;
            background-color: rgba(52, 152, 219, 0.1) !important;
        }
        
        .history-btn {
            transition: all 0.3s;
        }
        
        .history-btn:hover {
            transform: scale(1.05);
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(231, 76, 60, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(231, 76, 60, 0);
            }
        }
        
        .text-truncate {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        /* New styles for collapsible rows */
        .history-row {
            cursor: pointer;
            transition: background-color 0.3s;
        }
        
        .history-row:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }
        
        .history-details {
            display: none;
            background-color: #f8f9fa;
        }
        
        .history-details.show {
            display: table-row;
        }
        
        .history-details-content {
            padding: 15px;
            background-color: #f1f3f5;
            border-left: 4px solid var(--accent-color);
        }
        
        .history-table {
            width: 100%;
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .rotate-icon {
            transition: transform 0.3s ease;
        }
        
        .rotate-icon.rotated {
            transform: rotate(180deg);
        }
        
        @media (max-width: 768px) {
            .container {
                margin-top: 120px;
                padding: 20px;
            }
            
            .btn {
                width: 100%;
                margin-bottom: 10px;
            }
            
            .table-responsive {
                border: none;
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

<div class="container main-container">
    
         <h1 class="page-title">
            <i class="bi bi-box-seam me-2"></i>Gestion de Consommations
        </h1>
         <div class="d-flex justify-content-between align-items-center mb-4">
              <h3 class="section-title">
                <i class="bi bi-list-check me-2"></i>Filtrer les Consommations
            </h3>
        <?php if (isset($filtered_products) && count($filtered_products) > 0): ?>
            <a href="print_consommation.php" class="btn btn-primary">
                <i class="bi bi-printer me-1"></i> Imprimer Fiche
            </a>
        <?php endif; ?>
   </div>
    <!-- Formulaire de filtrage -->
    <form action="manage_consoumation.php" method="POST" class="mt-4 mb-5 card p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Critères de filtrage</label>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="filter_date" name="filter_date" <?= isset($filter_date) && $filter_date ? 'checked' : '' ?>>
                    <label class="form-check-label" for="filter_date">
                        <i class="bi bi-calendar-range me-1"></i> Filtrer par Date
                    </label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="filter_service" name="filter_service" <?= isset($filter_service) && $filter_service ? 'checked' : '' ?>>
                    <label class="form-check-label" for="filter_service">
                        <i class="bi bi-building me-1"></i> Filtrer par Service
                    </label>
                </div>
            </div>

            <!-- Date Range Filters -->
            <div class="col-md-4" id="date-filters" style="<?= isset($filter_date) && $filter_date ? '' : 'display:none;' ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Date début</label>
                    <input type="date" name="date_debut" class="form-control" 
                           <?= isset($date_debut) ? "value='$date_debut'" : '' ?>
                           id="date_debut"
                           onchange="updateDateConstraints()"
                           max="<?= isset($date_fin) ? $date_fin : '' ?>">
                </div>
                <div>
                    <label class="form-label fw-semibold">Date fin</label>
                    <input type="date" name="date_fin" class="form-control" 
                           <?= isset($date_fin) ? "value='$date_fin'" : '' ?>
                           id="date_fin"
                           onchange="updateDateConstraints()"
                           min="<?= isset($date_debut) ? $date_debut : '' ?>">
                </div>
            </div>
            
            <!-- Service Filter -->
            <div class="col-md-4" id="service-filters" style="<?= isset($filter_service) && $filter_service ? '' : 'display:none;' ?>">
                <label class="form-label fw-semibold">Choisir un Service</label>
                <select name="service_id" class="form-select">
                    <option value="">-- Choisir un service --</option>
                    <?php foreach ($services as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= isset($service_id) && $service_id == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['nom_service']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" name="filter" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Appliquer les Filtres
            </button>
        </div>
    </form>

    <!-- Afficher les messages d'erreur -->
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= $error_message ?>
        </div>
    <?php endif; ?>

    <!-- Afficher les produits filtrés -->
    <?php if (isset($filtered_products) && count($filtered_products) > 0): ?>
        <div class="row mb-4 g-4">
            <div class="col-md-6">
                <div class="card summary-card h-100">
                    <div class="card-body">
                        <h5 class="card-title d-flex align-items-center">
                            <i class="bi bi-box-seam me-2"></i> Total Global
                        </h5>
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="mb-1"><strong>Quantité Approvée:</strong></p>
                                <h4 class="text-primary"><?= $total_quantity_global ?></h4>
                            </div>
                            <div>
                                <p class="mb-1"><strong>Prix Total:</strong></p>
                                <h4 class="text-success"><?= number_format($total_global, 2) ?> DA</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title d-flex align-items-center">
                            <i class="bi bi-info-circle me-2"></i> Statistiques
                        </h5>
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="mb-1"><strong>Produits:</strong></p>
                                <h4 class="text-dark"><?= count(array_unique(array_column($filtered_products, 'id'))) ?></h4>
                            </div>
                            <div>
                                <p class="mb-1"><strong>Services:</strong></p>
                                <h4 class="text-dark"><?= count($history_by_service) ?></h4>
                            </div>
                            <div>
                                <p class="mb-1"><strong>Commandes:</strong></p>
                                <h4 class="text-dark"><?= count($filtered_products) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
       
       <h5 class="mb-3 d-flex align-items-center">
            <i class="bi bi-table me-2"></i> Détails des Consommations
        </h5>
        <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Produit</th>
                        <th>Services</th>
                        <th>Q. Demandée</th>
                        <th>Q. Approuvée</th>
                        <th>Observation</th>
                        <th>Prix Unitaire</th>
                        <th>Total</th>
                        <th>Historique</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Group products by ID to remove duplicates
                    $grouped_products = [];
                    foreach ($filtered_products as $prod) {
                        if (!isset($grouped_products[$prod['id']])) {
                            $grouped_products[$prod['id']] = [
                                'id' => $prod['id'],
                                'id_commande' => $prod['id_commande'],
                                'nom_produit' => $prod['nom_produit'],
                                'prix' => $prod['prix'],
                                'quntite_accorde' => 0,
                                'total_quantity' => 0,
                                'total_price' => 0,
                                'observation' => $prod['observation'],
                                'count' => 0,
                                'services' => []
                            ];
                        }
                        $grouped_products[$prod['id']]['quntite_accorde'] += $prod['quntite_accorde'];
                        $grouped_products[$prod['id']]['total_quantity'] += $prod['quantite_approve'];
                        $grouped_products[$prod['id']]['total_price'] += $prod['total_price'];
                        $grouped_products[$prod['id']]['count']++;
                        $grouped_products[$prod['id']]['services'][] = $prod['service_name']??'N/A';
                    }
                    
                    foreach ($grouped_products as $prod): 
                        $unique_services = array_unique($prod['services']);
                    ?>
                        <tr class="history-row" onclick="toggleHistoryDetails(<?= $prod['id'] ?>, this)">
                            <td><?= $prod['id'] ?></td>
                            <td><?= htmlspecialchars($prod['nom_produit']) ?></td>
                            <td>
                                <span class="text-truncate" title="<?= htmlspecialchars(implode(', ', $unique_services)) ?>">
                                    <?= htmlspecialchars(implode(', ', $unique_services)) ?>
                                </span>
                            </td>
                            
                            <td><?= $prod['quntite_accorde'] ?></td>
                            <td>
                                <?= $prod['total_quantity'] ?>
                                <?php if ($prod['quntite_accorde'] != $prod['total_quantity']): ?>
                                    <i class="bi bi-exclamation-triangle-fill text-warning ms-1" title="Quantité différente de la demande"></i>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($prod['observation'])): ?>
                                    <span class="text-truncate" title="<?= htmlspecialchars($prod['observation']) ?>">
                                        <?= htmlspecialchars($prod['observation']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Aucune</span>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format($prod['prix'], 2) ?> DA</td>
                            <td><?= number_format($prod['total_price'], 2) ?> DA</td>
                            <td class="text-center">
                                <span class="badge <?= $prod['count'] > 1 ? 'bg-danger pulse' : 'bg-primary' ?>">
                                    <?= $prod['count'] ?>
                                    <i class="bi bi-chevron-down rotate-icon ms-1"></i>
                                </span>
                            </td>
                        </tr>
                        
                        <!-- History details row -->
                        <tr class="history-details" id="history-details-<?= $prod['id'] ?>">
                            <td colspan="9">
                                <div class="history-details-content">
                                    <h6 class="mb-3 d-flex align-items-center">
                                        <i class="bi bi-clock-history me-2"></i>
                                        Historique de consommation pour <?= htmlspecialchars($prod['nom_produit']) ?>
                                    </h6>
                                    <div class="table-responsive">
                                        <table class="history-table table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Service</th>
                                                    <th>Date</th>
                                                    <th>Q. Demandée</th>
                                                    <th>Q. Approuvée</th>
                                                    <th>Observation</th>
                                                    <th>Prix Unitaire</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                // Filter products for this specific product ID
                                                $product_history = array_filter($filtered_products, function($p) use ($prod) {
                                                    return $p['id'] == $prod['id'];
                                                });
                                                
                                                // Sort by date (newest first)
                                                usort($product_history, function($a, $b) {
                                                    return strtotime($b['date_commande']) - strtotime($a['date_commande']);
                                                });
                                                
                                                if (empty($product_history)): ?>
                                                    <tr>
                                                        <td colspan="7" class="text-center py-3 text-muted">Aucun historique trouvé</td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php foreach ($product_history as $entry): ?>
                                                        <tr>
                                                            <td>Commande #<?= $entry['id_commande'] ?></td>

                                                            <td><?= htmlspecialchars($entry['service_name']??'N/A') ?></td>
                                                            <td>
                                                                <?= date('d M Y', strtotime($entry['date_commande'])) ?>
                                                            </td>
                                                            <td><?= $entry['quntite_accorde'] ?></td>
                                                            <td>
                                                                <?= $entry['quantite_approve'] ?>
                                                                <?php if ($entry['quntite_accorde'] != $entry['quantite_approve']): ?>
                                                                    <i class="bi bi-exclamation-triangle-fill text-warning ms-1" title="Quantité différente de la demande"></i>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <?php if (!empty($entry['observation'])): ?>
                                                                    <span class="text-truncate" title="<?= htmlspecialchars($entry['observation']) ?>">
                                                                        <?= htmlspecialchars($entry['observation']) ?>
                                                                    </span>
                                                                <?php else: ?>
                                                                    <span class="text-muted">Aucune</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td><?= number_format($entry['prix'], 2) ?> DA</td>
                                                            <td><?= number_format($entry['total_price'], 2) ?> DA</td>
                                                        
                                                        </tr>
                                                    <?php endforeach; ?>
                                                    <tr class="table-primary">
                                                        <td colspan="4"><strong>Total pour ce produit:</strong></td>
                                                        <td><?= $prod['total_quantity'] ?></td>
                                                        <td colspan="2"></td>
                                                        <td><?= number_format($prod['total_price'], 2) ?> DA</td>
                                                      
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="3" class="text-end"><strong>Total Général:</strong></td>
                        <td><strong><?= $total_quantity_global ?></strong></td>
                        <td colspan="3"></td>
                        <td><strong><?= number_format($total_global, 2) ?> DA</strong></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h5 class="mb-3 mt-5 d-flex align-items-center">
            <i class="bi bi-building me-2"></i> Historique par Service
        </h5>
        <div class="table-responsive mb-5">
            <table class="table table-striped table-hover table-bordered">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Quantité Approuvée</th>
                        <th>Prix Total</th>
                        <th>% du Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history_by_service as $service_name => $service): ?>
                        <tr>
                            <td><?= htmlspecialchars($service_name??'N/A') ?></td>
                            <td><?= $service['total_quantity'] ?></td>
                            <td><?= number_format($service['total_price'], 2) ?> DA</td>
                            <td>
                                <?= $total_global > 0 ? number_format(($service['total_price'] / $total_global) * 100, 1) : 0 ?>%
                                <div class="progress mt-1" style="height: 5px;">
                                    <div class="progress-bar bg-primary" role="progressbar" 
                                         style="width: <?= $total_global > 0 ? ($service['total_price'] / $total_global) * 100 : 0 ?>%" 
                                         aria-valuenow="<?= $total_global > 0 ? ($service['total_price'] / $total_global) * 100 : 0 ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif (isset($filter_date) || isset($filter_service)): ?>
        <div class="alert alert-info d-flex align-items-center">
            <i class="bi bi-info-circle-fill me-2"></i>
            Aucun produit trouvé avec les critères sélectionnés.
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function updateDateConstraints() {
        const dateDebut = document.getElementById('date_debut');
        const dateFin = document.getElementById('date_fin');
        
        if (dateDebut && dateFin) {
            // Set max on start date to be the end date (if set)
            if (dateFin.value) {
                dateDebut.max = dateFin.value;
            }
            
            // Set min on end date to be the start date (if set)
            if (dateDebut.value) {
                dateFin.min = dateDebut.value;
            }
            
            // If start date is after end date, reset end date
            if (dateDebut.value && dateFin.value && dateDebut.value > dateFin.value) {
                dateFin.value = dateDebut.value;
            }
        }
    }

    document.getElementById('filter_date').addEventListener('change', function() {
        var dateFilters = document.getElementById('date-filters');
        if (this.checked) {
            dateFilters.style.display = '';
            dateFilters.querySelectorAll('input').forEach(input => input.required = true);
            updateDateConstraints(); 
        } else {
            dateFilters.style.display = 'none';
            dateFilters.querySelectorAll('input').forEach(input => input.required = false);
        }
    });

    document.getElementById('filter_service').addEventListener('change', function() {
        var serviceFilters = document.getElementById('service-filters');
        if (this.checked) {
            serviceFilters.style.display = '';
            serviceFilters.querySelector('select').required = true;
        } else {
            serviceFilters.style.display = 'none';
            serviceFilters.querySelector('select').required = false;
        }
    });

    function toggleHistoryDetails(productId, row) {
        const detailsRow = document.getElementById('history-details-' + productId);
        const icon = row.querySelector('.rotate-icon');
        
        if (detailsRow.classList.contains('show')) {
            detailsRow.classList.remove('show');
        } else {
            detailsRow.classList.add('show');
        }

        if (icon) {
            icon.classList.toggle('rotated');
        }
    }
</script>
</body>
</html>