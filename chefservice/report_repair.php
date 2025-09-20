<?php
require_once '../includes/auth.php';
checkPermission(['report_repairr','make_commands']);

require_once '../config/db.php';

$user_id = $_SESSION['user']['id'];
$user = $_SESSION['user'];

// Récupérer l'ID du service du chef connecté
$stmt = $pdo->prepare("SELECT id FROM services WHERE id_chef_service = ? AND status = 'active'");
$stmt->execute([$user_id]);
$service = $stmt->fetch();
$service_id = $service['id'] ?? null;

// Si formulaire soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['produits'])) {
        $message = "Veuillez sélectionner au moins un produit à réparer.";
    } else {
        $has_valid_selection = false;
        foreach ($_POST['produits'] as $product_id) {
            if (!empty($_POST['numero_inventaire'][$product_id])) {
                $has_valid_selection = true;
                $description = $_POST['description'][$product_id] ?? 'Réparation signalée automatiquement';
                $inventory_number = $_POST['numero_inventaire'][$product_id];
                
                $stmt = $pdo->prepare("INSERT INTO reparations 
                                      (id_produit, id_service, id_user, description, statut, numero_inventaire, date_signalement) 
                                      VALUES (?, ?, ?, ?, 'en_attente', ?, NOW())");
                $stmt->execute([$product_id, $service_id, $user_id, $description, $inventory_number]);
            }
        }

        if ($has_valid_selection) {
            $message = "Réparations signalées avec succès.";
        } else {
            $message = "Veuillez sélectionner un numéro d'inventaire pour chaque produit sélectionné.";
        }
    }
}

// First get all approved products for this service chief or user
$stmt = $pdo->prepare("
    SELECT DISTINCT p.id AS product_id, p.nom_produit, p.categorie, cd.id_commande
    FROM commandes c
    JOIN commande_details cd ON c.id = cd.id_commande
    JOIN produits p ON cd.id_produit = p.id
    WHERE c.statut = 'approuve' 
    AND (c.id_chef_service = ? OR c.id_user = ?)
    AND p.inventaire = 'oui'
");
$stmt->execute([$user_id, $user_id]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialize the grouped products array
$grouped_products = [];
// For each product, get all inventory items and repair count
foreach ($products as $product) {
    // Get all inventory items for this product from all approved commands
    // and check their repair status
    $stmt = $pdo->prepare("
        SELECT pii.id, pii.inventory_number, 
               (SELECT r.statut 
                FROM reparations r 
                WHERE r.numero_inventaire = pii.inventory_number 
                ORDER BY r.date_signalement DESC 
                LIMIT 1) as last_repair_status
        FROM product_inventory_items pii
        JOIN commandes c ON pii.command_id = c.id
        WHERE pii.product_id = ? 
        AND c.statut = 'approuve'
        AND (c.id_chef_service = ? OR c.id_user = ?)
        AND pii.availablilaty = 'used'
    ");
    $stmt->execute([
        $product['product_id'],
        $user_id,
        $user_id
    ]);
    $inventory_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Filter items - only show those that don't have active repairs
    $filtered_items = array_filter($inventory_items, function($item) {
        $invalid_statuses = ['en_attente', 'en_cours', 'non_reperable'];
        return !in_array($item['last_repair_status'], $invalid_statuses);
    });
    
    // Get repair count for this product
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reparations WHERE id_produit = ?");
    $stmt->execute([$product['product_id']]);
    $repair_count = $stmt->fetchColumn();
    
    // Add to grouped products, but only if inventory items exist
    if (!empty($filtered_items)) {
        $grouped_products[$product['product_id']] = [
            'product_id' => $product['product_id'],
            'nom_produit' => $product['nom_produit'],
            'categorie' => $product['categorie'],
            'repair_count' => $repair_count,
            'inventory_items' => $filtered_items
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Demande une réparation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: rgb(0, 0, 0);
            --secondary-color: rgb(0, 0, 0);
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
        .dropdown-item {
            color: white;
        }

        .dropdown-item:hover {
            color: black;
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
    <h2>Demander une réparation</h2>

    <?php if (isset($message)): ?>
        <div class="alert <?= strpos($message, 'succès') !== false ? 'alert-success' : 'alert-danger' ?>"><?= $message ?></div>
    <?php endif; ?>

    <?php if (empty($grouped_products)): ?>
        <div class="alert alert-warning">Aucun produit disponible pour réparation.</div>
    <?php else: ?>
        <form method="POST" id="repairForm">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Choisir</th>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Catégorie</th>
                        <th>Numéro d'Inventaire</th>
                        <th>Description (optionnel)</th>
                        <th>Historique</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grouped_products as $product): ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="produits[]" value="<?= $product['product_id'] ?>" 
                                       class="product-checkbox" 
                                       onchange="toggleInventoryRequired(this, <?= $product['product_id'] ?>)">
                            </td>
                            <td><?= $product['product_id'] ?></td>
                            <td><?= htmlspecialchars($product['nom_produit']) ?></td>
                            <td><?= htmlspecialchars($product['categorie']) ?></td>
                           <td>
    <select name="numero_inventaire[<?= $product['product_id'] ?>]" 
            class="form-control inventory-select" 
            id="inventory-select-<?= $product['product_id'] ?>">
        <option value="">Sélectionner un numéro</option>
        <?php foreach ($product['inventory_items'] as $item): ?>
            <option value="<?= $item['inventory_number'] ?>"><?= $item['inventory_number'] ?></option>
        <?php endforeach; ?>
    </select>
</td>
                            <td>
                                <input type="text" name="description[<?= $product['product_id'] ?>]" class="form-control" placeholder="Description de la panne...">
                            </td>
                            <td>
                                <?php if ($product['repair_count'] > 0): ?>
                                    <button type="button" class="btn btn-sm repair-history-btn p-3 <?= $product['repair_count'] > 1 ? 'btn-warning' : 'btn-info' ?>" 
                                            data-bs-toggle="modal" data-bs-target="#repairHistoryModal"
                                            data-product-id="<?= $product['product_id'] ?>"
                                            data-product-name="<?= htmlspecialchars($product['nom_produit']) ?>">
                                        <i class="bi bi-tools"></i>
                                        <span class="badge bg-<?= $product['repair_count'] > 1 ? 'danger' : 'primary' ?>">
                                            <?= $product['repair_count'] ?>
                                        </span>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit" class="btn btn-danger">Envoyer pour réparation</button>
        </form>
    <?php endif; ?>
</div>

<!-- Repair History Modal -->
<div class="modal fade" id="repairHistoryModal" tabindex="-1" aria-labelledby="repairHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="repairHistoryModalLabel">Historique des Réparations</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <h6 id="repairProductName" class="mb-4"></h6>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Numéro Inventaire</th>
                                <th>Service</th>
                                <th>Signalé par</th>
                                <th>Statut</th>
                                <th>Description</th>
                                <th>Raison Refus</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="repairHistoryTableBody">
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleInventoryRequired(checkbox, productId) {
    const inventorySelect = document.getElementById(`inventory-select-${productId}`);
    inventorySelect.required = checkbox.checked;
    if (!checkbox.checked) {
        inventorySelect.value = '';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.getElementById('repairForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const checkboxes = document.querySelectorAll('.product-checkbox:checked');
            if (checkboxes.length === 0) {
                e.preventDefault();
                alert('Veuillez sélectionner au moins un produit à réparer.');
                return false;
            }
            
            // Validate that each checked product has an inventory number selected
            let valid = true;
            checkboxes.forEach(checkbox => {
                const productId = checkbox.value;
                const inventorySelect = document.querySelector(`select[name="numero_inventaire[${productId}]"]`);
                if (!inventorySelect || inventorySelect.value === '') {
                    valid = false;
                    // Highlight the empty field
                    inventorySelect.classList.add('is-invalid');
                } else {
                    inventorySelect.classList.remove('is-invalid');
                }
            });
            
            if (!valid) {
                e.preventDefault();
                alert('Veuillez sélectionner un numéro d\'inventaire pour chaque produit sélectionné.');
                return false;
            }
            
            return true;
        });
    }

    // Repair history modal
    document.querySelectorAll('.repair-history-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            const productName = this.getAttribute('data-product-name');
            
            document.getElementById('repairProductName').textContent = `Historique des réparations pour: ${productName}`;
            const tableBody = document.getElementById('repairHistoryTableBody');
            tableBody.innerHTML = '<tr><td colspan="7" class="text-center">Chargement en cours...</td></tr>';
            
            // Fetch repair history via AJAX
            fetch(`get_repair_history.php?product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    tableBody.innerHTML = '';
                    
                    if (data.length === 0) {
                        tableBody.innerHTML = '<tr><td colspan="7" class="text-center">Aucun historique de réparation trouvé</td></tr>';
                        return;
                    }
                    
                    data.forEach(repair => {
                        const row = document.createElement('tr');
                        
                        // Inventory number
                        const invCell = document.createElement('td');
                        invCell.textContent = repair.numero_inventaire || 'N/A';
                        
                        // Service
                        const serviceCell = document.createElement('td');
                        serviceCell.textContent = repair.service_name || 'N/A';
                        
                        // Reported by
                        const userCell = document.createElement('td');
                        userCell.textContent = repair.user_name || 'N/A';
                        
                        // Status with colored badge
                        const statusCell = document.createElement('td');
                        let statusClass = '';
                        switch(repair.statut) {
                            case 'en_attente': statusClass = 'bg-warning'; break;
                            case 'en_cours': statusClass = 'bg-info'; break;
                            case 'terminee': statusClass = 'bg-success'; break;
                            case 'rejected': statusClass = 'bg-danger'; break;
                            case 'non_reperable': statusClass = 'bg-dark'; break;
                            default: statusClass = 'bg-secondary';
                        }
                        statusCell.innerHTML = `<span class="badge ${statusClass}">${repair.statut.replace('_', ' ')}</span>`;
                        
                        // Description
                        const descCell = document.createElement('td');
                        descCell.textContent = repair.description || 'N/A';
                        
                        // Reason for refusal
                        const reasonCell = document.createElement('td');
                        reasonCell.textContent = repair.raison_refus || 'N/A';
                        
                        // Date
                        const dateCell = document.createElement('td');
                        const date = new Date(repair.date_signalement);
                        dateCell.textContent = date.toLocaleDateString('fr-FR');
                        
                        // Append all cells to row
                        row.appendChild(invCell);
                        row.appendChild(serviceCell);
                        row.appendChild(userCell);
                        row.appendChild(statusCell);
                        row.appendChild(descCell);
                        row.appendChild(reasonCell);
                        row.appendChild(dateCell);
                        
                        tableBody.appendChild(row);
                    });
                })
                .catch(error => {
                    console.error('Error fetching repair history:', error);
                    tableBody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Erreur lors du chargement de l\'historique</td></tr>';
                });
        });
    });
});
</script>
</body>
</html>