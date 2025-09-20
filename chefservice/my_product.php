<?php
require_once '../includes/auth.php';
checkPermission('make_commands');
require_once '../config/db.php';

$user_id = $_SESSION['user']['id'];
$user = $_SESSION['user'];

// Initialize filter variables
$filter_date = false;
$date_debut = null;
$date_fin = null;
$filter_service = false;
$service_id = null;

// Check if filter is applied
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter'])) {
    $filter_date = isset($_POST['filter_date']) && $_POST['filter_date'] === 'on';
    $filter_service = isset($_POST['filter_service']) && $_POST['filter_service'] === 'on';
    
     if ($filter_date) {
        // Get dates directly from form (they're already in YYYY-MM-DD format)
        $date_debut = $_POST['date_debut'] ?? null;
        $date_fin = $_POST['date_fin'] ?? null;
        
        // Validate dates
        if ($date_debut && $date_fin) {
            // Add time component for proper comparison
            $date_debut .= ' 00:00:00';
            $date_fin .= ' 23:59:59';
            
            // Verify dates are in correct order
            if (strtotime($date_debut) > strtotime($date_fin)) {
                // Swap dates if they're in wrong order
                $temp = $date_debut;
                $date_debut = $date_fin;
                $date_fin = $temp;
            }
        } else {
            $filter_date = false;
        }
    }
    
    if ($filter_service) {
        $service_id = $_POST['service_id'];
    }
}

// Get all services for the dropdown
$services = $pdo->query("SELECT id, nom_service FROM services WHERE status='active'")->fetchAll(PDO::FETCH_ASSOC);

// Base query - modified to include inventaire field
$sql = "SELECT p.id AS product_id, p.nom_produit, p.categorie, p.inventaire,
        cd.id_commande, SUM(cd.quantite_approve) AS total_quantite, 
        c.date_commande, c.id_service,
        s.nom_service
        FROM commandes c
        JOIN commande_details cd ON c.id = cd.id_commande
        JOIN produits p ON cd.id_produit = p.id
        LEFT JOIN services s ON c.id_service = s.id
        WHERE c.statut = 'approuve'";


// Add date filter if applied
if ($filter_date && $date_debut && $date_fin) {
    $sql .= " AND c.date_commande BETWEEN ? AND ?";
}

// Add service filter if applied
if ($filter_service && $service_id) {
    $sql .= " AND c.id_service = ?";
}

$sql .= " GROUP BY cd.id_commande, p.id, p.nom_produit, p.categorie, p.inventaire, c.date_commande, c.id_service, s.nom_service";

$stmt = $pdo->prepare($sql);

// Bind parameters
$params = [];
if ($filter_date && $date_debut && $date_fin) {
    $params[] = $date_debut;
    $params[] = $date_fin;
}
if ($filter_service && $service_id) {
    $params[] = $service_id;
}

$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to get inventory items for a product with quantity limit
function getInventoryItems($pdo, $productId, $quantity, $commandId) {
    $productId = (int)$productId;
    $quantity = (int)$quantity;
    $commandId = (int)$commandId;

    if ($productId <= 0 || $quantity <= 0 || $commandId <= 0) {
        return [];
    }

    $pdo->beginTransaction();

    try {

        $stmt = $pdo->prepare("
            SELECT id, inventory_number, availablilaty AS availability, status,product_id,command_id  
            FROM product_inventory_items 
            WHERE product_id = ? 
              AND  command_id = ?
            ORDER BY id
            LIMIT $quantity
          
        ");
        $stmt->execute([$productId, $commandId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);



            $pdo->commit();
            return $items;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error in getInventoryItems: " . $e->getMessage());
        return [];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gérer les Commandes Approuvées</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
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
        .dropdown-item {
            color: white;
        }

        .dropdown-item:hover {
            color: black;
        }
        
        .filter-card {
            margin-bottom: 20px;
            border-left: 4px solid var(--accent-color);
        }
        
        .table-bordered {
            border: 1px solid #dee2e6;
        }
        
        .table-bordered th,
        .table-bordered td {
            border: 1px solid #dee2e6;
        }
        
        .table-bordered thead th {
            background-color: var(--primary-color);
            color: white;
        }

        .inventory-row {
            background-color: #f8f9fa;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .inventory-row:hover {
            background-color: #e9ecef;
        }

        .inventory-details {
            display: none;
            background-color: #f8f9fa;
            padding: 0;
            overflow: hidden;
             overflow-x: hidden;
        }

        .inventory-details.show {
            display: table-row;
            animation: fadeIn 0.3s ease-in-out;
        }

        .inventory-details td {
            padding: 2px 8px !important;
        }

        .inventory-details-content {
            padding: 15px;
            width: 100%;
            background-color: #f1f3f5;
            border-left: 4px solid var(--accent-color);
            border-bottom: 1px solid #dee2e6;
        }

        .inventory-table {
            width: 100%;
            background-color: white;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin-bottom: 0;
            overflow-x: hidden;
        }

        .inventory-table th {
            background-color: #e9ecef;
            font-weight: 500;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeOut {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(-10px); }
        }

        .rotate-icon {
            transition: transform 0.3s ease;
        }

        .rotate-icon.rotated {
            transform: rotate(180deg);
        }

        .inventory-number {
            font-family: monospace;
            font-size: 1.1em;
            color: var(--dark-color);
        }
        
        .badge-available {
            background-color: var(--success-color);
            color: white;
        }
        
        .badge-used {
            background-color: var(--warning-color);
            color: var(--dark-color);
        }
        
        .badge-unavailable {
            background-color: var(--danger-color);
            color: white;
        }
        
        .inventory-count {
            font-size: 0.85rem;
            color: #6c757d;
            margin-left: 5px;
        }
        
        .inventory-item-row {
            transition: all 0.2s ease;
        }
        
        .inventory-item-row:hover {
            transform: translateX(5px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .inventory-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        
        .inventory-summary {
            display: flex;
            gap: 15px;
        }
        
        .inventory-summary-item {
            display: flex;
            align-items: center;
            font-size: 0.9rem;
        }
        
        .inventory-summary-badge {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 5px;
        }
    </style>
</head>
<body class="bg-light">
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
        <h2>Commandes Approuvées - Quantité Totale par Produit</h2>
        <div>
           <a href="print_approved_commands.php?<?= $filter_date ? 'filter_date=on&date_debut='.$date_debut.'&date_fin='.$date_fin : '' ?><?= $filter_service ? ($filter_date ? '&' : '') . 'filter_service=on&service_id='.$service_id : '' ?>" class="btn btn-primary">
    <i class="bi bi-printer"></i> Imprimer le récapitulatif
</a>
        </div>
    </div>

    <!-- Filter Form -->
    <form action="my_product.php" method="POST" class="card filter-card p-4 mb-4">
        <h5 class="mb-3 d-flex align-items-center">
            <i class="bi bi-funnel me-2"></i> Filtres
        </h5>
        <div class="row g-1">
            <!-- Date Filter -->
            <div class="col-md-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="filter_date" name="filter_date" <?= $filter_date ? 'checked' : '' ?>>
                    <label class="form-check-label" for="filter_date">
                        <i class="bi bi-calendar-range me-1"></i> Filtrer par Date
                    </label>
                </div>
                <!-- Service Filter -->
            <div class="col-md-6">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="filter_service" name="filter_service" <?= $filter_service ? 'checked' : '' ?>>
                    <label class="form-check-label" for="filter_service">
                        <i class="bi bi-building "></i> Filtrer par Service
                    </label>
                </div>
            </div>
            
            </div>
            
            
            <!-- Date Range Filters -->
            <div class="col-md-4" id="date-filters" style="<?= $filter_date ? '' : 'display:none;' ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Date début</label>
                    <input type="date" name="date_debut" class="form-control" 
                           value="<?= $date_debut ?>" 
                           id="date_debut"
                           onchange="updateDateConstraints()"
                           max="<?= $date_fin ?>">
                </div>
            </div>
            <div class="col-md-4" id="date-filters-end" style="<?= $filter_date ? '' : 'display:none;' ?>">
                <div>
                    <label class="form-label fw-semibold">Date fin</label>
                    <input type="date" name="date_fin" class="form-control" 
                           value="<?= $date_fin ?>"
                           id="date_fin"
                           onchange="updateDateConstraints()"
                           min="<?= $date_debut ?>">
                </div>
            </div>
            
            
            <div class="col-md-4" id="service-filters" style="<?= $filter_service ? '' : 'display:none;' ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Service</label>
                    <select name="service_id" class="form-select" id="service_id">
                        <option value="">Tous les services</option>
                        <?php foreach ($services as $service): ?>
                            <option value="<?= $service['id'] ?>" <?= $filter_service && $service_id == $service['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($service['nom_service']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="mt-3">
            <button type="submit" name="filter" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Appliquer les Filtres
            </button>
            <?php if ($filter_date || $filter_service): ?>
                <a href="my_product.php" class="btn btn-outline-secondary ms-2">
                    <i class="bi bi-x-circle me-1"></i> Réinitialiser
                </a>
            <?php endif; ?>
        </div>
    </form>
  <?php
// Check if any product has inventaire = 'oui'
$show_inventaire_column = false;
foreach ($products as $prod) {
    if (isset($prod['inventaire']) && $prod['inventaire'] === 'oui') {
        $show_inventaire_column = true;
        break;
    }
}
?>   
    <?php if (empty($products)): ?>
        <div class="alert alert-warning">Aucun produit approuvé pour l'instant.</div>
    <?php else: ?>
        <!-- Table displaying the total quantity of products -->
        <table class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Service</th>
                    <th>Nom Produit</th>
                    <th>Catégorie</th>
                    <th>Quantité Totale Demandée</th>
                    <?php if ($filter_date): ?>
                        <th>Date Commande</th>
                    <?php endif; ?>
                    <th>Inventaire</th>
                    <?php if ($show_inventaire_column): ?>
                <th>Actions</th>
            <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <?php 
                    $inventoryItems = [];
                    if ($product['inventaire'] === 'oui') {
$inventoryItems = getInventoryItems($pdo, $product['product_id'], $product['total_quantite'], $product['id_commande']);
        
    }
$usedCount = 0;
foreach ($inventoryItems as $item) {
    if ($item['availability'] === 'used') {
    
        $usedCount++;
    }
}
                    ?>
                    <tr class="<?= $product['inventaire'] === 'oui' ? 'inventory-row' : '' ?>" 
    <?= $product['inventaire'] === 'oui' ? 'onclick="toggleInventoryDetails('.$product['product_id'].', '.$product['id_commande'].', this)"' : '' ?>>

                        <td>Commande #<?= $product['id_commande'] ?></td>
                        <td><?= $product['nom_service'] ?? 'N/A' ?></td>
                        <td><?= $product['nom_produit'] ?></td>
                        <td><?= $product['categorie'] ?></td>
                        <td><?= $product['total_quantite'] ?></td>
                        <?php if ($filter_date): ?>
                            <td><?= $product['date_commande'] ?></td>
                        <?php endif; ?>
                        <td>
                            <?php if ($product['inventaire'] === 'oui'): ?>
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-primary">
                                        <i class="bi bi-box-seam me-1"></i> Oui
                                    </span>
                                   
                                    <i class="bi bi-chevron-down rotate-icon ms-auto"></i>
                                </div>
                            <?php else: ?>
                                <span class="badge bg-secondary">Non</span>
                            <?php endif; ?>
                        </td>
    


            <td> 
               
    <?php if ($product['inventaire'] === 'oui'): ?>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-primary" 
                    onclick="printProductInventory(<?= $product['product_id'] ?>,<?=$product['id_commande']?>, '<?= htmlspecialchars($product['nom_produit']) ?>')">
                <i class="bi bi-printer me-1"></i> Inventaire
            </button>
            <a href="../secretaire/print_bon.php?command_id=<?= $product['id_commande'] ?>" class="btn btn-sm btn-success">
                <i class="bi bi-file-earmark-text me-1"></i> Bon Commande
            </a>
        </div>
    <?php else: ?>
        <a href="../secretaire/print_bon.php?command_id=<?= $product['id_commande'] ?>" class="btn btn-sm btn-success">
            <i class="bi bi-file-earmark-text me-1"></i> Bon Commande
        </a>
    <?php endif; ?>

       </td> 

 
    
                    </tr>
                    
                    <?php if ($product['inventaire'] === 'oui'): ?>
                        <tr class="inventory-details overflow-hidden" id="inventory-details-<?= $product['product_id'] ?>-<?= $product['id_commande'] ?>">
                            <?php
if ($filter_date && $show_inventaire_column) {
    $colspan = 8;
} elseif ($filter_date || $show_inventaire_column) {
    $colspan = 7;
} else {
    $colspan = 6;
}
?>
<td colspan="<?= $colspan ?>">

                                <div class="inventory-details-content">
                                    <div class="inventory-header">
                                        <h6 class="mb-0 d-flex align-items-center">
                                            <i class="bi bi-upc-scan me-2"></i> 
                                            Numéros d'Inventaire pour <?= htmlspecialchars($product['nom_produit']) ?>
                                        </h6>
                                        
                                        
                                    </div>
                                    
                                    <div class="table-responsive mt-3">
                                        <table class="inventory-table table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Numéro d'Inventaire</th>
                                                    <!-- <th>Statut</th> -->
                                                    <th>Produit</th>
                                                    <th>Catégorie</th>
                                                    <th>Statut</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                          <tbody id="inventory-items-<?= $product['product_id'] ?>-<?= $product['id_commande'] ?>">
    <?php if (!empty($inventoryItems)): ?>
        <?php foreach ($inventoryItems as $item): ?>
            <tr class="inventory-item-row" <?= $item['availability'] === 'available' ? 'style="background-color: #e8f5e9;"' : '' ?>>
                <td class="inventory-number">
                    <i class="bi bi-upc me-2"></i>
                    <?= htmlspecialchars($item['inventory_number']) ?>
                </td>
                <td><?= htmlspecialchars($product['nom_produit']) ?></td>
                <td><?= htmlspecialchars($product['categorie']) ?></td>
<td>
    <?php
    // Define status classes and texts
    $statusClasses = [
        'available' => 'bg-success',
        'used' => 'bg-danger',
        'reserved' => 'bg-warning',
        'printed' => 'bg-secondary'
    ];
    
    $statusTexts = [
        'available' => 'Non imprimé',
        'used' => 'Non imprimé',
        'reserved' => 'Réservé',
        'printed' => 'Imprimé'
    ];
    
    $status = $item['status'] ?? 'available'; // Default to available if status not set
    $class = $statusClasses[$status] ?? 'bg-secondary';
    $text = $statusTexts[$status] ?? $status;
    ?>
    
    <span class="badge <?= $class ?>">
        <?= htmlspecialchars($text) ?>
    </span>
</td>                <td>
    <button class="btn btn-sm btn-outline-primary" 
            onclick="markAsPrinted(<?= $item['product_id'] ?? 'null' ?>, <?= $item['inventory_number'] ?? 'null' ?>, this); return false;">
        <i class="bi bi-upc-scan"></i> Sticker
    </button>
</td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="3" class="text-center text-muted py-3">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Aucun numéro d'inventaire trouvé pour ce produit
            </td>
        </tr>
    <?php endif; ?>
</tbody>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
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

    // Toggle date filters
    document.getElementById('filter_date').addEventListener('change', function() {
        var dateFilters = document.getElementById('date-filters');
        var dateFiltersEnd = document.getElementById('date-filters-end');
        if (this.checked) {
            dateFilters.style.display = '';
            dateFiltersEnd.style.display = '';
            dateFilters.querySelectorAll('input').forEach(input => input.required = true);
            updateDateConstraints(); 
        } else {
            dateFilters.style.display = 'none';
            dateFiltersEnd.style.display = 'none';
            dateFilters.querySelectorAll('input').forEach(input => input.required = false);
        }
    });

    // Toggle service filter
    document.getElementById('filter_service').addEventListener('change', function() {
        var serviceFilters = document.getElementById('service-filters');
        if (this.checked) {
            serviceFilters.style.display = '';
            serviceFilters.querySelectorAll('select').forEach(select => select.required = true);
        } else {
            serviceFilters.style.display = 'none';
            serviceFilters.querySelectorAll('select').forEach(select => select.required = false);
        }
    });

    function toggleInventoryDetails(productId, commandId, row) {
    const detailsRow = document.getElementById('inventory-details-' + productId + '-' + commandId);
    const icon = row.querySelector('.rotate-icon');
    
    if (detailsRow.classList.contains('show')) {
        detailsRow.style.animation = 'fadeOut 0.3s ease-in-out';
        setTimeout(() => {
            detailsRow.classList.remove('show');
            detailsRow.style.animation = '';
        }, 300);
    } else {
        detailsRow.classList.add('show');
    }

    if (icon) {
        icon.classList.toggle('rotated');
    }
}

    function printProductInventory(productId,command_id, productName) {
    window.open(`product_inventory_print.php?product_id=${productId}&command_id=${command_id}`, '_blank');
}

function markAsPrinted(itemId, inventory_number, element) {
    // First update the status in database
    fetch('../admin/update_inventory_status.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            item_id: itemId, 
            inventory_number: inventory_number,
            status: 'printed'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update UI to show printed status
            const row = element.closest('tr');
            if (row) {
                const badge = row.querySelector('.badge');
                if (badge) {
                    badge.classList.remove('bg-success');
                    badge.classList.add('bg-secondary');
                    badge.textContent = 'imprimé';
                }
            }
            
            window.open(`print_sticker.php?id=${inventory_number}`, '_blank');
        } else {
            alert('Error updating status: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating status');
    });
    
    return false;
}
</script>
</body>
</html>