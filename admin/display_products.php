<?php
require_once '../includes/auth.php';
checkPermission(['manage_products','statique']);
require_once '../config/db.php';

$user = $_SESSION['user'] ?? ['nom' => 'Admin'];
$permissions = isset($user['permissions']) ? explode(',', $user['permissions']) : [];

function hasPermission($permissions, $permission) {
    return in_array($permission, $permissions);
}

// Delete product
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM produits WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: display_products.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la suppression du produit : " . $e->getMessage();
    }
}

// Get suppliers
$stmt_fournisseur = $pdo->query("SELECT * FROM fournisseurs");
$fournisseurs = $stmt_fournisseur->fetchAll(PDO::FETCH_ASSOC);

// Initialize filter variables
$filter_date = false;
$filter_fournisseur = false;
$date_debut = null;
$date_fin = null;
$fournisseur_id = null;

// Handle filtering
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter'])) {
    $filter_date = isset($_POST['filter_date']) && $_POST['filter_date'] === 'on';
    $filter_fournisseur = isset($_POST['filter_fournisseur']) && $_POST['filter_fournisseur'] === 'on';
    
    if ($filter_date) {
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
    
    if ($filter_fournisseur) {
        $fournisseur_id = $_POST['fournisseur_id'] ?? null;
        if (empty($fournisseur_id)) {
            $filter_fournisseur = false;
        }
    }
}

// Build query to get products with filters
$query = "SELECT * FROM produits";
$params = [];
$conditions = [];

if ($filter_date) {
    $conditions[] = "date_ajout >= ? AND date_ajout <= ?";
    $params[] = $date_debut;
    $params[] = $date_fin;
}

if ($filter_fournisseur) {
    $conditions[] = "id_fournisseur = ? ";
    $params[] = $fournisseur_id;
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY date_ajout DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Produits | EPH Meslem Tayeb</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="product.js"></script>

    <style>
        :root {
            --primary-color: #000000; /* Dark navigation */
            --secondary-color: #1a252f;
            --accent-color: #3498db;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --border-radius: 8px;
            --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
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
        
        .btn {
            border-radius: 6px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-sm {
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
        }
        
        .table {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.03);
        }
        
        .table thead {
            background-color: var(--dark-color);
            color: white;
        }
        
        .table th {
            font-weight: 500;
            padding: 1rem;
            vertical-align: middle;
        }
        
        .table td {
            padding: 0.75rem 1rem;
            vertical-align: middle;
        }
        
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, 0.02);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.05);
        }
        
        .table-warning {
            background-color: rgba(255, 193, 7, 0.1) !important;
        }
        
        .badge {
            font-weight: 500;
            padding: 5px 8px;
            border-radius: 4px;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .history-btn {
            padding: 0.5rem;
            min-width: 60px;
            position: relative;
        }
        
        .history-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            font-size: 0.65rem;
        }
        
        .stock-alert {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        .modal-content {
            border-radius: var(--border-radius);
        }
        
        .modal-header {
            background-color: var(--dark-color);
            color: white;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .history-table th {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .badge-inactive {
            background-color: #f8d7da;
            color: #721c24;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.8em;
            margin-left: 5px;
        }
        
        .badge-inactif {
            background-color: #f8d7da;
            color: #721c24;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.8em;
            margin-left: 5px;
            display: inline-block;
        }
        
        /* Search box styles */
        .search-container {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .search-box {
            padding: 0.75rem 1.25rem;
            padding-left: 3rem;
            border-radius: 50px;
            border: 1px solid #ddd;
            width: 100%;
            max-width: 400px;
            transition: all 0.3s;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .search-box:focus {
            border-color: var(--accent-color);
            box-shadow: 0 2px 15px rgba(52, 152, 219, 0.2);
            outline: none;
        }
        
        .search-icon {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        .no-results {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
            display: none;
        }
        
        .no-results i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #adb5bd;
        }
        
        @media (max-width: 992px) {
            .main-container {
                padding: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .table-responsive {
                display: block;
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            .search-box {
                max-width: 100%;
            }
        }
        .search-highlight {
    border-color: var(--accent-color) !important;
    animation: pulse-border 1.5s ease;
}

@keyframes pulse-border {
    0% { box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.5); }
    50% { box-shadow: 0 0 0 6px rgba(52, 152, 219, 0.2); }
    100% { box-shadow: 0 0 0 3px rgba(52, 152, 219, 0); }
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
                        <a href="../dashboard.php" class="btn btn-outline-light ms-3">
                            <i class="bi bi-speedometer2 me-1"></i> Tableau de bord
                        </a>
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
            <i class="bi bi-box-seam me-2"></i>Gestion des Produits
        </h1>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <h3 class="section-title mb-0">
                <i class="bi bi-list-check me-2"></i>Tous les Produits
            </h3>
            <div class="d-flex gap-2 flex-wrap">
        <a href="print_products.php?<?php 
    echo http_build_query([
        'filter_date' => $filter_date ? 'on' : 'off',
        'filter_fournisseur' => $filter_fournisseur ? 'on' : 'off',
        'date_debut' => $filter_date ? substr($date_debut, 0, 10) : '', // Only date part (YYYY-MM-DD)
        'date_fin' => $filter_date ? substr($date_fin, 0, 10) : '',     // Only date part (YYYY-MM-DD)
        'fournisseur_id' => $fournisseur_id,
        'search_term' => isset($_GET['search_term']) ? $_GET['search_term'] : (isset($_POST['search_term']) ? $_POST['search_term'] : '')
    ]);
?>" class="btn btn-primary">
    <i class="bi bi-printer me-1"></i> Imprimer
</a>
                <?php if (hasPermission($permissions, 'manage_products')): ?>
                    <a href="add_product.php" class="btn btn-success">
                        <i class="bi bi-plus-lg me-1"></i> Ajouter
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filter Form -->
        <form action="display_products.php" method="POST" class="mb-4 card p-4">
            <h5 class="mb-3 d-flex align-items-center">
                <i class="bi bi-funnel me-2"></i> Filtres
            </h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Critères de filtrage</label>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="filter_date" name="filter_date" <?= $filter_date ? 'checked' : '' ?>>
                        <label class="form-check-label" for="filter_date">
                            <i class="bi bi-calendar-range me-1"></i> Filtrer par Date
                        </label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="filter_fournisseur" name="filter_fournisseur" <?= $filter_fournisseur ? 'checked' : '' ?>>
                        <label class="form-check-label" for="filter_fournisseur">
                            <i class="bi bi-building me-1"></i> Filtrer par Fournisseur
                        </label>
                    </div>
                </div>

                <!-- Date Range Filters -->
<div class="col-md-4" id="date-filters" style="<?= $filter_date ? '' : 'display:none;' ?>">
    <div class="mb-3">
        <label class="form-label fw-semibold">Date début</label>
        <input type="date" name="date_debut" class="form-control" 
               value="<?= $filter_date && isset($_POST['date_debut']) ? htmlspecialchars(substr($_POST['date_debut'], 0, 10)) : '' ?>" 
               id="date_debut"
               onchange="updateDateConstraints()"
               max="<?= $date_fin ?>">
    </div>
</div>
<div class="col-md-4" id="date-filters-end" style="<?= $filter_date ? '' : 'display:none;' ?>">
    <div>
        <label class="form-label fw-semibold">Date fin</label>
        <input type="date" name="date_fin" class="form-control" 
               value="<?= $filter_date && isset($_POST['date_fin']) ? htmlspecialchars(substr($_POST['date_fin'], 0, 10)) : '' ?>"
               id="date_fin"
               onchange="updateDateConstraints()"
               min="<?= $date_debut ?>">
    </div>
</div>
            
                
                <!-- Supplier Filter -->
                <div class="col-md-4" id="fournisseur-filters" style="<?= $filter_fournisseur ? '' : 'display:none;' ?>">
    <label class="form-label fw-semibold">Choisir un Fournisseur</label>
    <select name="fournisseur_id" class="form-select">
        <option value="">-- Choisir un fournisseur --</option>
        <?php foreach ($fournisseurs as $f): ?>
            <?php if (!isset($f['status']) || strtolower($f['status']) !== 'inactive'): ?>
                <option value="<?= $f['id'] ?>" <?= $filter_fournisseur && $fournisseur_id == $f['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($f['nom']) ?>
                </option>
            <?php endif; ?>
        <?php endforeach; ?>
    </select>
</div>
            </div>

            <div class="mt-4">
                <button type="submit" name="filter" class="btn btn-primary me-2">
                    <i class="bi bi-funnel me-1"></i> Appliquer les Filtres
                </button>
                <?php if ($filter_date || $filter_fournisseur): ?>
                    <a href="display_products.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i> Réinitialiser
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Search Box -->
        <div class="search-container">
            <i class="bi bi-search search-icon"></i>
            <input type="text" id="searchInput" class="search-box" placeholder="Rechercher par nom de produit..." autocomplete="off">
        </div>

        <?php if ($filter_date || $filter_fournisseur): ?>
            <div class="alert alert-info mb-4">
                <i class="bi bi-info-circle-fill me-2"></i>
                Affichage des produits filtrés:
                <?php if ($filter_date): ?>
                    <strong>Date:</strong> du <?= date('d/m/Y', strtotime($date_debut)) ?> au <?= date('d/m/Y', strtotime($date_fin)) ?>
                <?php endif; ?>
                <?php if ($filter_date && $filter_fournisseur): ?> | <?php endif; ?>
                <?php if ($filter_fournisseur): ?>
                    <strong>Fournisseur:</strong> 
                    <?php 
                        $selected_fournisseur = array_filter($fournisseurs, function($f) use ($fournisseur_id) {
                            return $f['id'] == $fournisseur_id;
                        });
                        $selected_fournisseur = reset($selected_fournisseur);
                        echo htmlspecialchars($selected_fournisseur['nom']);
                        if (isset($selected_fournisseur['status']) && strtolower($selected_fournisseur['status']) == 'inactive') {
                            echo ' <span class="badge-inactif">inactif</span>';
                        }
                    ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-striped table-hover" id="productsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Quantité</th>
                        <th>Min</th>
                        <th>Prix</th>
                        <th>Description</th>
                        <th>Fournisseur</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Inventaire</th>
                        <?php if (hasPermission($permissions, 'manage_products')): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                        <th>Historique</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($produits)): ?>
                        <tr>
                            <td colspan="13" class="text-center py-4">
                                <i class="bi bi-exclamation-circle fs-4 text-muted"></i>
                                <p class="mt-2">Aucun produit trouvé avec les critères sélectionnés</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $i=1 ?>
                        <?php foreach ($produits as $p): ?>
                            <?php 
                            $alerte_stock = ($p['quantite'] <= $p['quantite_min']);
                            $prix_history = json_decode($p['prix_history'] ?? '[]', true);
                            $date_history = json_decode($p['date_history'] ?? '[]', true);
                            $four_history = json_decode($p['four_history'] ?? '[]', true);
                            $history_count = count($prix_history);
                            ?>
                            <tr class="<?= $alerte_stock ? 'table-warning' : '' ?>" data-product-name="<?= htmlspecialchars(strtolower($p['nom_produit'])) ?>">
                                <td><?= $i++; ?></td>
                                <td><?= htmlspecialchars($p['nom_produit']) ?></td>
                                <td><?= htmlspecialchars($p['categorie'])?? 'N/A' ?></td>
                                <td class="<?= $alerte_stock ? 'fw-bold text-danger' : '' ?>">
                                    <?= $p['quantite'] ?>
                                </td>
                                <td><?= $p['quantite_min'] ?></td>
                                <td><?= number_format($p['prix'], 2, ',', ' ') ?> DA</td>
                                <td class="text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($p['description']) ?? 'N/A' ?>">
                                    <?= htmlspecialchars($p['description']) ?? 'N/A' ?>
                                </td>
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
                                <td>
                                    <?php if ($alerte_stock): ?>
                                        <span class="badge bg-danger stock-alert">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Alerte
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle-fill me-1"></i> OK
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $p['inventaire'] === 'oui' ? 'primary' : 'secondary' ?>">
                                        <?= $p['inventaire'] === 'oui' ? 'Oui' : 'Non' ?>
                                    </span>
                                </td>
                                <?php if (hasPermission($permissions, 'manage_products')): ?>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="add_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-primary">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="display_products.php?delete_id=<?= $p['id'] ?>" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <?php if ($history_count > 0): ?>
                                        <button type="button" class="btn btn-sm btn-<?= $history_count > 1 ? 'warning' : 'info' ?> history-btn position-relative"
                                                data-bs-toggle="modal" data-bs-target="#historyModal"
                                                data-product-name="<?= htmlspecialchars($p['nom_produit']) ?>"
                                                data-prix-history="<?= htmlspecialchars($p['prix_history']) ?>"
                                                data-date-history="<?= htmlspecialchars($p['date_history']) ?>"
                                                data-quantite-history="<?= htmlspecialchars($p['quantite_history']) ?>"
                                                data-four-history="<?= htmlspecialchars($p['four_history']) ?>"
                                                data-fournisseurs='<?= json_encode($fournisseurs) ?>'>
                                            <i class="bi bi-clock-history"></i>
                                            <span class="history-badge badge bg-<?= $history_count > 1 ? 'danger' : 'primary' ?> rounded-pill">
                                                <?= $history_count ?>
                                            </span>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- No results message -->
        <div class="no-results" id="noResults">
            <i class="bi bi-search"></i>
            <h5>Aucun produit trouvé</h5>
            <p class="text-muted">Essayez un autre terme de recherche</p>
        </div>
    </div>

    <!-- History Modal -->
    <div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="historyModalLabel">Historique des modifications</h5>
                    <button type="button" class="btn-close " data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6 id="productNameTitle" class="mb-4"></h6>
                    <div class="table-responsive">
                        <table class="table table-striped history-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Fournisseur</th>
                                    <th>Prix (DA)</th>
                                    <th>Quantité</th>
                                    <th>Variation Prix</th>
                                    <th>Variation Qté</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody">
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i> Fermer
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>