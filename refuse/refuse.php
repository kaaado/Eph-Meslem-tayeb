<?php
require_once '../includes/auth.php';
checkPermission(['etat_reparation', 'report_repairr']);
require_once '../config/db.php';

date_default_timezone_set('Africa/Algiers'); 
$user_id = $_SESSION['user']['id'];
$user = $_SESSION['user'];

// Get filter value from GET parameter
$filter = $_GET['filter'] ?? 'non_reparable'; 

// Initialize date filter variables
$filter_date = false;
$date_debut = null;
$date_fin = null;

// Check if date filter is applied
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter'])) {
    $filter_date = isset($_POST['filter_date']) && $_POST['filter_date'] === 'on';
    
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
}
// Base query with clearer WHERE clause structure
$sql = "SELECT p.id AS product_id, p.nom_produit, p.categorie, r.date_reforme, r.numero_inventaire, r.id_service, r.id_produit
        FROM reforme r
        JOIN produits p ON r.id_produit = p.id
        WHERE (r.id_service IS NOT NULL OR r.id_service IS NULL)";

// Add date filter if applied
if ($filter_date && $date_debut && $date_fin) {
    $sql .= " AND r.date_reforme BETWEEN :date_debut AND :date_fin";
}

$sql .= " GROUP BY p.id, p.nom_produit, p.categorie,
                 r.numero_inventaire, r.id_service, r.date_reforme
          ORDER BY r.date_reforme DESC";
$stmt = $pdo->prepare($sql);

// Bind parameters if date filter is applied
if ($filter_date && $date_debut && $date_fin) {
    $stmt->bindParam(':date_debut', $date_debut);
    $stmt->bindParam(':date_fin', $date_fin);
}

$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
$_SESSION['rejected_filter'] = $filter;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Réforme</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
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
    
    .badge-non-reparable {
        background-color:#000;
        color: white;
    }
    
    .badge-rejected {
        background-color: #dc3545;
        color: white;
    }
    
    .filter-buttons {
        margin-bottom: 20px;
        display: flex;
        gap: 10px;
    }

    .filter-btn {
        transition: all 0.2s ease;
    }

    .filter-btn:hover {
        transform: scale(1.05);
    }
    
    .active-filter {
        font-weight: bold;
        border-width: 2px;
    }
    
    .filter-card {
        margin-bottom: 20px;
        border-left: 4px solid var(--accent-color);
    }
</style>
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
        <h2 class="py-2">Réforme</h2>
        <div>
           <a href="print_rejected_products.php?<?= $filter_date ? 'filter_date=on&date_debut='.$date_debut.'&date_fin='.$date_fin : '' ?>" class="btn btn-primary">
    <i class="bi bi-printer"></i> Imprimer la liste
</a>
        </div>
    </div>

    <!-- Date Filter Form -->
    <form action="refuse.php" method="POST" class="card filter-card p-4 mb-4">
        <h5 class="mb-3 d-flex align-items-center">
            <i class="bi bi-funnel me-2"></i> Filtres
        </h5>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="filter_date" name="filter_date" <?= $filter_date ? 'checked' : '' ?>>
                    <label class="form-check-label" for="filter_date">
                        <i class="bi bi-calendar-range me-1"></i> Filtrer par Date
                    </label>
                </div>
            </div>
            
            <!-- Date Range Filters -->
          <div class="col-md-4" id="date-filters" style="<?= $filter_date ? '' : 'display:none;' ?>">
    <div class="mb-3">
        <label class="form-label fw-semibold">Date début</label>
        <input type="date" name="date_debut" class="form-control" 
               value="<?= $date_debut ? htmlspecialchars(substr($date_debut, 0, 10)) : '' ?>" 
               id="date_debut"
               onchange="updateDateConstraints()">
    </div>
</div>
<div class="col-md-4" id="date-filters-end" style="<?= $filter_date ? '' : 'display:none;' ?>">
    <div>
        <label class="form-label fw-semibold">Date fin</label>
        <input type="date" name="date_fin" class="form-control" 
               value="<?= $date_fin ? htmlspecialchars(substr($date_fin, 0, 10)) : '' ?>"
               id="date_fin"
               onchange="updateDateConstraints()">
    </div>
</div>
        <div class="mt-3">
            <button type="submit" name="filter" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Appliquer les Filtres
            </button>
            <?php if ($filter_date): ?>
                <a href="refuse.php" class="btn btn-outline-secondary ms-2">
                    <i class="bi bi-x-circle me-1"></i> Réinitialiser
                </a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($products)): ?>
        <div class="alert alert-warning">Aucun produit trouvé avec les critères sélectionnés.</div>
    <?php else: ?>
        <!-- Table displaying the products -->
        <table class="table table-bordered table-hover">
            <thead class="table-dark">
                <tr>
                   <th>N d'inventaire</th>
                    <th>Nom Produit</th>
                    <th>Service</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= $product['numero_inventaire'] ?></td>
                        <td><?= $product['nom_produit'] ?></td>
                        <td>
    <?php 
    $sqll = "SELECT nom_service FROM services WHERE id=?";
    $stmtt = $pdo->prepare($sqll);
    $stmtt->execute([$product['id_service']]);
    $service = $stmtt->fetch(PDO::FETCH_ASSOC);
    echo $service ? $service['nom_service'] : 'N/A'; 
    ?> 
</td>
                        
                        <td><?= $product['date_reforme'] ?></td>
                    </tr>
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
</script>
</body>
</html>