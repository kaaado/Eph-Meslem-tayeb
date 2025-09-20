<?php
require_once '../includes/auth.php'; 
checkPermission('manage_inventory');
require_once '../config/db.php'; 
    
// Get user data for the navbar
$user = $_SESSION['user'] ?? ['nom' => 'Admin'];

// Get current sequence value
$stmt_seq = $pdo->query("SELECT last_value FROM inventory_sequence ORDER BY id DESC LIMIT 1");
$current_seq = $stmt_seq->fetch(PDO::FETCH_ASSOC);

// Handle sequence update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_sequence'])) {
    $new_value = (int)$_POST['new_value'];
    $notes = trim($_POST['notes'] ?? '');
    $user_id = $_SESSION['user']['id'] ?? null;
    $username = $_SESSION['user']['nom'] ?? 'System';

    if ($new_value <= 0) {
        $_SESSION['error_message'] = "Le numéro doit être supérieur à 0";
        header("Location: manage_inventory.php");
        exit();
    }

    if ($new_value <= ($current_seq['last_value'] ?? 0)) {
    $_SESSION['error_message'] = "Le nouveau numéro doit être supérieur au numéro actuel (" . (($current_seq['last_value'] ?? 0) + 1) . ")";
    header("Location: manage_inventory.php");
    exit();
}

    try {
        // Insert new sequence record
        $stmt = $pdo->prepare("
            INSERT INTO inventory_sequence 
            (last_value, updated_by, user_id, notes) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$new_value - 1, $username, $user_id, $notes]);
        
        $_SESSION['success_message'] = "Séquence mise à jour avec succès. Prochain numéro: $new_value";
        header("Location: manage_inventory.php");
        exit();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Erreur lors de la mise à jour de la séquence: " . $e->getMessage();
        header("Location: manage_inventory.php");
        exit();
    }
}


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

    // Check if at least one filter criterion is selected
    if (!$filter_date && !$filter_service) {
        $error_message = "Veuillez sélectionner au moins un critère de filtrage (Date ou Service).";
    } else {
        $conditions = ["c.statut = 'approuve'", "p.inventaire = 'oui'"];
        $params = [];

        // Filter by date
        $date_debut = null;
        $date_fin = null;
        if ($filter_date) {
            $date_debut = date('Y-m-d', strtotime($_POST['date_debut']));
            $date_fin = date('Y-m-d', strtotime($_POST['date_fin'] . ' +1 day'));
            
            $conditions[] = "c.date_commande >= ? AND c.date_commande < ?";
            $params[] = $date_debut;
            $params[] = $date_fin;
        }

        // Filter by service
        $service_id = null;
        $service_name = null;
        if ($filter_service) {
            $service_id = $_POST['service_id'];
            $conditions[] = "c.id_service = ?";
            $params[] = $service_id;

            // Fetch service name for display in printout
            $stmt_service_name = $pdo->prepare("SELECT nom_service FROM services WHERE id = ? AND status = 'active'");
            $stmt_service_name->execute([$service_id]);
            $service_name = $stmt_service_name->fetchColumn() ?: 'N/A';
        }

        $where_clause = "WHERE " . implode(" AND ", $conditions);

        $query = "
            SELECT 
                p.id, 
                p.nom_produit, 
                p.categorie, 
                p.quantite AS stock_actuel,
                p.inventaire,
                cd.quantite_approve AS total_quantite,
                s.nom_service AS service_name, 
                cd.id_commande
            FROM commandes c
            JOIN commande_details cd ON c.id = cd.id_commande
            JOIN produits p ON cd.id_produit = p.id
            LEFT JOIN services s ON c.id_service = s.id
            $where_clause
            ORDER BY c.id, p.nom_produit
        ";

        try {
            $stmt_filtered = $pdo->prepare($query);
            $stmt_filtered->execute($params);
            $filtered_products = $stmt_filtered->fetchAll(PDO::FETCH_ASSOC);

            // Store filtered products and filter parameters in session for printing
            $_SESSION['filtered_products'] = $filtered_products;
            $_SESSION['filter_service'] = $filter_service;
            $_SESSION['filter_date'] = $filter_date;
            $_SESSION['date_debut'] = $date_debut;
            $_SESSION['date_fin'] = $date_fin;
            $_SESSION['service_name'] = $service_name;
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors du filtrage: " . $e->getMessage();
            header("Location: manage_inventory.php");
            exit();
        }
    }
}
function getNonPrintedItems($pdo, $product_id,$commandId) {
        $commandId = (int)$commandId;

    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM product_inventory_items 
        WHERE product_id = ? AND status = 'available' AND  command_id = ?
    ");
    $stmt->execute([$product_id,$commandId]);
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion d'Inventaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="inventory.css">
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
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= $_SESSION['success_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= $_SESSION['error_message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <h1 class="page-title">
        <i class="bi bi-box-seam me-2"></i>Gestion d'Inventaire
    </h1>


    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="section-title">
            <i class="bi bi-list-check me-2"></i>Filtrer l'Inventaire
        </h3>
        <div>
            <?php if (isset($filtered_products) && count($filtered_products) > 0): ?>
                <a href="etat_produit_print.php" class="btn btn-primary me-2">
                    <i class="bi bi-printer me-1"></i> Imprimer Fiche
                </a>
            <?php endif; ?>
            <a href="sequence_management.php" class="btn btn-outline-primary">
                <i class="bi bi-123 me-1"></i> Gérer les Numéros
            </a>
        </div>
    </div>


    <!-- Filter Form -->
    <form action="manage_inventory.php" method="POST" class="mt-4 mb-5 card p-4">
        <h5 class="mb-3 d-flex align-items-center">
            <i class="bi bi-funnel me-2"></i> Filtres d'Inventaire
        </h5>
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
                           <?= isset($date_debut) ? "value='".date('Y-m-d', strtotime($date_debut))."'" : '' ?>
                           id="date_debut"
                           onchange="updateDateConstraints()"
                           max="<?= isset($date_fin) ? date('Y-m-d', strtotime($date_fin)) : '' ?>">
                </div>
                <div>
                    <label class="form-label fw-semibold">Date fin</label>
                    <input type="date" name="date_fin" class="form-control" 
                           <?= isset($date_fin) ? "value='".date('Y-m-d', strtotime($date_fin))."'" : '' ?>
                           id="date_fin"
                           onchange="updateDateConstraints()"
                           min="<?= isset($date_debut) ? date('Y-m-d', strtotime($date_debut)) : '' ?>">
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

    <!-- Error Message -->
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= $error_message ?>
        </div>
    <?php endif; ?>

    <!-- Filtered Products -->
    <?php if (isset($filtered_products) && count($filtered_products) > 0): ?>
        <div class="row mb-4 g-4">
            <div class="col-md-6">
                <div class="card summary-card h-100">
                    <div class="card-body">
                        <h5 class="card-title d-flex align-items-center">
                            <i class="bi bi-box-seam me-2"></i> Résumé d'Inventaire
                        </h5>
                        <div class="d-flex justify-content-between">
                            <div>
                                <p class="mb-1"><strong>Produits:</strong></p>
                                <h4 class="text-primary"><?= count($filtered_products) ?></h4>
                            </div>
                            <div>
                                <p class="mb-1"><strong>Quantité Totale Utilisée:</strong></p>
                                <h4 class="text-dark">
                                    <?= array_sum(array_column($filtered_products, 'total_quantite')) ?>
                                </h4>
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
                                <p class="mb-1"><strong>Services:</strong></p>
                                <h4 class="text-dark">
                                    <?= count(array_unique(array_column($filtered_products, 'service_name'))) ?>
                                </h4>
                            </div>
                            <div>
                                <p class="mb-1"><strong>Catégories:</strong></p>
                                <h4 class="text-dark">
                                    <?= count(array_unique(array_column($filtered_products, 'categorie'))) ?>
                                </h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
       
         <?php
// Check if any product has inventaire = 'oui'
$show_inventaire_column = false;
foreach ($filtered_products as $prod) {
    if (isset($prod['inventaire']) && $prod['inventaire'] === 'oui') {
        $show_inventaire_column = true;
        break;
    }
}
?>   
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="mb-3 d-flex align-items-center">
            <i class="bi bi-table me-2"></i> Détails d'Inventaire
        </h5>
        <?php if ($show_inventaire_column): ?>
            <div>
                <a href="etat_produit_inv_print.php" class="btn btn-primary me-2">
                    <i class="bi bi-printer me-1"></i> Imprimer Fiche Produit Inventaire
                </a>
            </div>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
      

<table class="table table-striped table-hover table-bordered overflow-hidden">
    <thead>
        <tr>
            <th>ID</th>
            <th>Produit</th>
            <th>Catégorie</th>
            <!-- <th>Stock Actuel</th> -->
            <th>Quantité Utilisée</th>
            <?php if (!isset($filter_service) || !$filter_service): ?>
                <th>Service</th>
            <?php endif; ?>
            <?php if ($show_inventaire_column): ?>
                <th>Actions</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($filtered_products as $prod): 
            $stock_ratio = 0;
            if ($prod['stock_actuel'] > 0) {
                $stock_ratio = ($prod['stock_actuel'] - $prod['total_quantite']) / $prod['stock_actuel'];
            }

            $stock_class = '';
            if ($prod['stock_actuel'] <= 0) {
                $stock_class = 'stock-low';
            } elseif ($stock_ratio < 0.2) {
                $stock_class = 'stock-warning';
            } else {
                $stock_class = 'stock-ok';
            }
        ?>
<tr onclick="event.target.tagName === 'TD' && showInventoryItems(<?= $prod['id'] ?>,<?= $prod['id_commande'] ?>,'<?= $prod['inventaire'] ?>')"
    style="cursor: <?= $prod['inventaire'] === 'oui' ? 'pointer' : 'default' ?>">
<td><?= $prod['id'] ?></td>
    <td><?= htmlspecialchars($prod['nom_produit']) ?></td>
    <td><?= htmlspecialchars($prod['categorie']) ?></td>
    <!-- <td class="<?= $stock_class ?>">
        <?= $prod['stock_actuel'] ?? 'N/A' ?>
        <?php if ($stock_class == 'stock-low'): ?>
            <i class="bi bi-exclamation-triangle-fill ms-1 bg-white text-danger"></i>
        <?php elseif ($stock_class == 'stock-warning'): ?>
            <i class="bi bi-exclamation-circle-fill ms-1 bg-white text-warning"></i>
        <?php endif; ?>
    </td> -->
    <td><?= $prod['total_quantite'] ?? 0 ?></td>
    <?php if (!isset($filter_service) || !$filter_service): ?>
        <td>
            <span class="text-truncate" title="<?= htmlspecialchars($prod['service_name']) ?>">
                <?= $prod['service_name']??'N/A' ?>
            </span>
        </td>
    <?php endif; ?>
    <?php if ($show_inventaire_column): ?>
    <td>
        <?php if ($prod['inventaire'] === 'oui'): ?>
          <?php 
$non_printed_count = getNonPrintedItems($pdo, $prod['id'], $prod['id_commande']);
if ($non_printed_count > 0): ?>
    <button class="btn btn-sm btn-warning me-2" 
            onclick="event.stopPropagation(); showNonPrintedAlert(<?= $prod['id'] ?>, '<?= htmlspecialchars($prod['nom_produit']) ?>', <?=$prod['id_commande']?>)">
        <i class="bi bi-exclamation-triangle me-1"></i> Numéros non imprimés
    </button>
<?php endif; ?>
            <button class="btn btn-sm btn-primary" 
                    onclick="printProductInventory(<?= $prod['id'] ?>,<?=$prod['id_commande']?>, '<?= htmlspecialchars($prod['nom_produit']) ?>')">
                <i class="bi bi-printer me-1"></i> Imprimer
            </button>
        <?php else: ?>
            <span class="text-muted">Pas d'inventaire</span>
        <?php endif; ?>
    </td>
<?php endif; ?>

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
<!-- Inventory Items Modal -->
<div class="modal fade" id="inventoryItemsModal" tabindex="-1" aria-labelledby="inventoryItemsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="inventoryItemsModalLabel">Détails des Numéros d'Inventaire</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="inventoryItemsModalBody">
                Chargement en cours...
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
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


    document.getElementById('toggleSequenceBtn').addEventListener('click', function() {
        const section = document.getElementById('sequenceManagementSection');
        if (section.style.display === 'none') {
            section.style.display = 'block';
            this.innerHTML = '<i class="bi bi-x-circle me-1"></i> Fermer la Gestion';
            this.classList.remove('btn-outline-primary');
            this.classList.add('btn-primary');
        } else {
            section.style.display = 'none';
            this.innerHTML = '<i class="bi bi-123 me-1"></i> Gérer les Numéros';
            this.classList.remove('btn-primary');
            this.classList.add('btn-outline-primary');
        }
    });

function showInventoryItems(productId,command_id, hasInventory) {
    if (hasInventory !== 'oui') return;
    
    fetch(`get_inventory_items.php?product_id=${productId}&command_id=${command_id}`)
        .then(response => response.json())
        .then(data => {
            if (!data.items || data.items.length === 0) {
                alert("Aucun numéro d'inventaire trouvé pour ce produit");
                return;
            }
            
            const modal = new bootstrap.Modal(document.getElementById('inventoryItemsModal'));
            const modalBody = document.getElementById('inventoryItemsModalBody');
            
            const statusClasses = {
                'available': 'bg-success',
                'used': 'bg-danger',
                'reserved': 'bg-warning',
                'printed': 'bg-secondary'
            };
            
            
            let html = `<h5>Numéros d'inventaire pour ce produit</h5>`;
            html += `<div class="table-responsive"><table class="table table-sm">`;
            html += `<thead><tr><th>Numéro</th><th>Statut</th><th>Actions</th></tr></thead><tbody>`;
            
            data.items.forEach(item => {
                const statusText = item.status === 'available' ? 'Non imprimé' : 
                                 item.status === 'used' ? 'Non imprimé' :item.status ==='printed'? 'imprimé': 'réservé';

             
                html += `<tr>
                    <td>${item.inventory_number}</td>
                  
                    <td>
                        <span class="badge e ${statusClasses[item.status]}">
                            ${statusText}
                        </span>
                    </td>
                    <td>
                        <button 
                           class="btn btn-sm btn-outline-primary" 
                           onclick="markAsPrinted(${item.id}, ${item.inventory_number},this); return false;">
                            <i class="bi bi-upc-scan"></i> Sticker
                        </button>
                    </td>
                </tr>`;
            });
            
            html += `</tbody></table></div>`;
            modalBody.innerHTML = html;
            modal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erreur lors du chargement des numéros d\'inventaire');
        });
        
}

function markAsPrinted(itemId,inventory_number, element) {
    fetch('update_inventory_status.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({item_id: itemId, status: 'printed'})
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const row = element.closest('tr');
            row.querySelector('.badge e').classList.replace('bg-success', 'bg-secondary');
            row.querySelector('.badge e').textContent = 'imprimé';
        }
    });
        window.open(`print_sticker.php?id=${inventory_number}`, '_blank');

   
    return false;
}
function showNonPrintedAlert(productId, productName,command_id) {
    event.preventDefault(); 
    const modal = new bootstrap.Modal(document.getElementById('inventoryItemsModal'));
    const modalBody = document.getElementById('inventoryItemsModalBody');
    
    modalBody.innerHTML = `
        <div class="alert alert-warning">
            <h5><i class="bi bi-exclamation-triangle-fill me-2"></i> Attention</h5>
            <p>Il y a numéros d'inventaire non imprimés pour le produit:</p>
            <p><strong>ID:</strong> ${productId}</p>
            <p><strong>Produit:</strong> ${productName}</p>
        </div>
        <div class="text-center mt-3">
            <button class="btn btn-primary" onclick="event.stopPropagation(); printProductInventory(${productId}, '${command_id}')">
                <i class="bi bi-printer me-1"></i> Imprimer maintenant
            </button>
        </div>
    `;
    
    modal.show();
}

function printProductInventory(productId,command_id) {
    window.open(`product_inventory_print.php?product_id=${productId}&command_id=${command_id}`, '_blank');
}
</script>
</body>
</html>