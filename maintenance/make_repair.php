<?php
require_once '../includes/auth.php';
checkPermission( ['manage_commands','etat_reparation']);
require_once '../config/db.php';

// Récupérer l'ID de l'utilisateur connecté
$user_id = $_SESSION['user']['id'];
$user = $_SESSION['user'];

// Récupérer la liste des produits disponibles avec leurs numéros d'inventaire
$stmt = $pdo->query("
    SELECT p.id, p.nom_produit, pi.inventory_number 
    FROM produits p
    LEFT JOIN product_inventory_items pi ON p.id = pi.product_id
    WHERE p.inventaire = 'oui' 
");
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Grouper les produits par ID avec leurs numéros d'inventaire
$grouped_products = [];
foreach ($produits as $produit) {
    $product_id = $produit['id'];
    if (!isset($grouped_products[$product_id])) {
        $grouped_products[$product_id] = [
            'id' => $product_id,
            'nom_produit' => $produit['nom_produit'],
            'inventory_items' => []
        ];
    }
    if ($produit['inventory_number']) {
        $grouped_products[$product_id]['inventory_items'][] = $produit['inventory_number'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_produit = $_POST['id_produit'];
    $inventory_number = $_POST['inventory_number'];
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // First, get the service ID for this user
        $stmt_service = $pdo->prepare("SELECT id FROM services WHERE id_chef_service = :user_id AND status = 'active'");
        $stmt_service->execute(['user_id' => $user_id]);
        $service = $stmt_service->fetch(PDO::FETCH_ASSOC);
        
        $id_service = $service['id'] ?? null;
        $description = $_POST['description'] ?? 'Réparation signalée automatiquement';

        // Insert the repair with the selected product ID and inventory number
        $stmt_commande = $pdo->prepare("INSERT INTO reparations 
            (id_produit, id_service, id_user, description, statut, numero_inventaire, date_signalement) 
            VALUES (?, ?, ?, ?, 'en_attente', ?, NOW())");
        $stmt_commande->execute([$id_produit, $id_service, $user_id, $description, $inventory_number]);
        
        $pdo->commit();
        $message = "Réparation enregistrée avec succès";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Erreur: " . $e->getMessage();
        error_log("Error in repair processing: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouvelle Réparation</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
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
        
        .container {
            max-width: 1400px;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
            margin-top: 150px;
            margin-bottom: 30px;
        }
        h2 {
            color: var(--dark-color);
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-color);
        }
        
        .form-control, .form-select {
            border-radius: 4px;
            padding: 10px;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        
        .btn {
            padding: 8px 20px;
            border-radius: 4px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            border-color: #2980b9;
        }
        
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }
        
        .btn-success:hover {
            background-color: #27ae60;
            border-color: #27ae60;
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
            border-color: #c0392b;
        }
        
        .alert {
            border-radius: 4px;
            padding: 12px 15px;
        }
        
        /* Product row styling */
        .row.mb-2 {
            padding: 10px;
            background-color: rgba(236, 240, 241, 0.5);
            border-radius: 4px;
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            body {
                padding-top: 60px;
            }
            
            .container {
                padding: 20px;
                margin-top: 15px;
            }
            
            .row.mb-2 > div {
                margin-bottom: 10px;
            }
            
            .row.mb-2 > div:last-child {
                margin-bottom: 0;
            }
        }
    </style>
</head>
<body>
<!-- Navbar -->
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
                        <i class="bi bi-person-circle me-1 fs-5"></i> <?=  htmlspecialchars($user['nom']) ?>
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
    <h2>Créer une nouvelle réparation</h2>

    <?php if (isset($message)): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" class="mt-4">
        <div id="produits-container">
            <div class="row mb-2 align-items-center">
                <div class="col-md-4">
                    <select name="id_produit" id="product-select" class="form-select" required>
                        <option value="">-- Sélectionner un produit --</option>
                        <?php foreach ($grouped_products as $product): ?>
                            <option value="<?= $product['id'] ?>"><?= htmlspecialchars($product['nom_produit']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="inventory_number" id="inventory-select" class="form-select" required>
                        <option value="">-- Sélectionner un numéro --</option>
                        <?php foreach ($grouped_products as $product): ?>
                            <?php foreach ($product['inventory_items'] as $inventory): ?>
                                <option value="<?= $inventory ?>" data-product="<?= $product['id'] ?>" class="inventory-option" style="display:none;">
                                    <?= $inventory ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="description" class="form-control" placeholder="Description de la panne...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-send-check"></i> Envoyer
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const productSelect = document.getElementById('product-select');
    const inventorySelect = document.getElementById('inventory-select');
    const inventoryOptions = document.querySelectorAll('.inventory-option');

    productSelect.addEventListener('change', function() {
        // Reset and hide all inventory options
        inventorySelect.value = '';
        inventoryOptions.forEach(option => {
            option.style.display = 'none';
            option.selected = false;
        });

        // Show only options for selected product
        const selectedProductId = this.value;
        if (selectedProductId) {
            const relevantOptions = document.querySelectorAll(`.inventory-option[data-product="${selectedProductId}"]`);
            relevantOptions.forEach(option => {
                option.style.display = 'block';
            });
            
            // Enable the select if there are options
            inventorySelect.disabled = relevantOptions.length === 0;
        } else {
            inventorySelect.disabled = true;
        }
    });
});
</script>
</body>
</html>