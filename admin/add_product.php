<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkPermission('manage_products');
// Get user data for the navbar
$user = $_SESSION['user'];

// Liste des catégories
$categories = [
'Instrumentation','Mobilier medical','Materiel medical','Outillage medical','Accessoires médicale',
'Mobilier','Materiel informatique', 'Materiel de cuisine','Électroménager','Materiel tele-informatique',
'Consommables', 'Médicaments','Alimentations','Fournitures de bureau',"Produits d'entretien",
'papeterie','Impression medical','Impression','Habillement','La literie','Fournitures informatiques',
'Pieces detachés','Quincaillerie','Autre'
];


$non_inventory_categories = [
'Consommables', 
'Médicaments',
'Alimentations',
'Fournitures de bureau',
"Produits d'entretien",
'papeterie',
'Impression medical',
'Impression',
'Habillement',
'La literie'
];

$couche=['Fournitures informatiques','Pieces detachés',
'Quincaillerie','Autre'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['load_product'])) {
    $product_id = $_POST['existing_product'];
    if ($product_id) {
        header("Location: add_product.php?id=" . urlencode($product_id));
        exit();
    } else {
        $error_message = "Veuillez sélectionner un produit à charger.";
    }
}

// Get all existing products for the dropdown
$stmt_products = $pdo->query("SELECT id, nom_produit FROM produits ORDER BY nom_produit");
$existing_products = $stmt_products->fetchAll(PDO::FETCH_ASSOC);

$product = null;
global $is_loading_existing;
$is_loading_existing = false;
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif (isset($_POST['load_product'])) {
    $stmt = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
    $stmt->execute([$_POST['existing_product']]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    $is_loading_existing = true;
}
// Fonction pour déterminer la catégorie automatiquement
function determineCategory($productName) {
    $productName = strtolower($productName);
    if (strpos($productName, 'médicament') !== false || strpos($productName, 'medicament') !== false) {
        return 'Médicament';
    } elseif (strpos($productName, 'équipement') !== false || strpos($productName, 'equipement') !== false) {
        return 'Équipement';
    } elseif (strpos($productName, 'mobilier') !== false) {
        return 'Mobilier médical';
    } elseif (strpos($productName, 'instrument') !== false) {
        return 'Instrumentation';
    }
    return ''; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    // Input sanitization and validation
    $nom = htmlspecialchars(trim($_POST['nom']));
    $categorie = htmlspecialchars(trim($_POST['categorie']));
    $quantite = (int)$_POST['quantite'];
    $prix = (float)$_POST['prix'];
    $description = htmlspecialchars(trim($_POST['description']));
    $id_fournisseur = (int)$_POST['id_fournisseur'];
    $quantite_min = (int)$_POST['quantite_min'];
    
    // Handle inventory value based on category
    if (in_array($categorie, $non_inventory_categories)) {
        $inventaire = 'non';
    } else {
        $inventaire = isset($_POST['inventaire']) ? 'oui' : 'non';
    }
    
    // Handle new category if "Autre" is selected
    if ($categorie === 'Autre' && !empty($_POST['new_categorie'])) {
        $new_categorie = htmlspecialchars(trim($_POST['new_categorie']));
        $categorie = $new_categorie;
    } elseif ($categorie === 'Autre' && empty($_POST['new_categorie'])) {
        $_SESSION['error_message'] = "Veuillez spécifier une nouvelle catégorie lorsque 'Autre' est sélectionné.";
        header("Location: add_product.php");
        exit();
    }

    try {
        $pdo->beginTransaction();

        if (isset($_POST['product_id'])) {
            // CASE 1: UPDATE EXISTING PRODUCT
            $id = (int)$_POST['product_id'];

            // Get current product data
            $stmt_current = $pdo->prepare("SELECT * FROM produits WHERE id = ?");
            $stmt_current->execute([$id]);
            $current = $stmt_current->fetch(PDO::FETCH_ASSOC);

            if ($current) {
                // Prepare history
                $prix_history = json_decode($current['prix_history'] ?? '[]', true);
                $date_history = json_decode($current['date_history'] ?? '[]', true);
                $quantite_history = json_decode($current['quantite_history'] ?? '[]', true);
                $four_history = json_decode($current['four_history'] ?? '[]', true);

                // Add current values to history
                $prix_history[] = $current['prix'];
                $date_history[] = date('Y-m-d H:i:s');
                $quantite_history[] = $current['quantite'];
                $four_history[] = $current['id_fournisseur'];

                // Calculate new values
                $new_quantity = $current['quantite'] + $quantite;
                $new_min_quantity = max($current['quantite_min'], $quantite_min);

                // Update product
                $stmt_update = $pdo->prepare("UPDATE produits SET 
                    nom_produit = ?, 
                    categorie = ?, 
                    quantite = ?, 
                    prix = ?, 
                    description = ?, 
                    id_fournisseur = ?, 
                    quantite_min = ?, 
                    inventaire = ?,
                    date_ajout = ?,
                    prix_history = ?,
                    date_history = ?,
                    quantite_history = ?,
                    four_history = ?
                    WHERE id = ?");

                $update_result = $stmt_update->execute([
                    $nom,
                    $categorie,
                    $new_quantity,
                    $prix,
                    $description,
                    $id_fournisseur,
                    $new_min_quantity,
                    $inventaire,
                    date('Y-m-d H:i:s'),
                    json_encode($prix_history),
                    json_encode($date_history),
                    json_encode($quantite_history),
                    json_encode($four_history),
                    $id
                ]);

                if (!$update_result) {
                    throw new Exception("Failed to update product");
                }

               
                $_SESSION['success_message'] = "Produit mis à jour avec succès. Quantité ajoutée: $quantite (Total: $new_quantity). Prix: $prix DA";
            }
        } else {
         
         

            $stmt_insert = $pdo->prepare("INSERT INTO produits (
                nom_produit, categorie, quantite, prix, description, 
                id_fournisseur, date_ajout, quantite_min, inventaire, 
                prix_history, date_history, quantite_history, four_history
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $insert_result = $stmt_insert->execute([
                $nom,
                $categorie,
                $quantite,
                $prix,
                $description,
                $id_fournisseur,
                date('Y-m-d H:i:s'),
                $quantite_min,
                $inventaire,
                json_encode([$prix]),
                json_encode([date('Y-m-d H:i:s')]), 
                json_encode([$quantite]), 
                json_encode([$id_fournisseur])
            ]);

            if (!$insert_result) {
                throw new Exception("Failed to insert product");
            }

          

            $_SESSION['success_message'] = "Produit ajouté avec succès.";
        }

        $pdo->commit();
        header("Location: display_products.php");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = "Erreur: " . $e->getMessage();
        error_log("Product addition error: " . $e->getMessage());
        header("Location: " . (isset($_POST['product_id']) ? 'recharge_stock.php' : 'add_product.php'));
        exit();
    }
}
// Récupérer les fournisseurs
$stmt_fournisseur = $pdo->query("SELECT * FROM fournisseurs WHERE status='active'");
$fournisseurs = $stmt_fournisseur->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= isset($product) && isset($_GET['id']) ? 'Modifier' : 'Ajouter' ?> un Produit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: rgb(0, 0, 0);
        }
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .load-product-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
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
        <h3><?= isset($product) && isset($_GET['id']) ? 'Modifier le Produit' : 'Ajouter un Nouveau Produit' ?></h3>
        <a href="display_products.php" class="btn btn-primary">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>

    <?php if (isset($success_message)): ?>
        <div class="alert alert-success"><?= $success_message ?></div>
    <?php elseif (isset($error_message)): ?>
        <div class="alert alert-danger"><?= $error_message ?></div>
    <?php endif; ?>

    <?php if (!isset($_GET['id'])): ?>
    <div class="load-product-section mb-4">
        <h5>Charger à partir d'un produit existant </h5>
        <form method="POST" class="row g-3">
            <div class="col-md-8">
                <select name="existing_product" class="form-control">
                    <option value="">-- Sélectionner un produit existant --</option>
                    <?php foreach ($existing_products as $ep): ?>
                        <option value="<?= $ep['id'] ?>"><?= htmlspecialchars($ep['nom_produit']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" name="load_product" class="btn btn-secondary">
                    <i class="bi bi-upload"></i> Charger le produit
                </button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <form action="add_product.php<?= isset($_GET['id']) ? '?id='.$_GET['id'] : '' ?>" method="POST" class="mt-4 mb-5">
        <?php if (isset($product) && isset($_GET['id'])): ?>
            <input type="hidden" name="product_id" value="<?= $product['id'] ?> ">
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-4 mb-3">
                <label class="form-label">Nom du produit</label>
                <input type="text" name="nom" id="nom_produit" class="form-control" value="<?= (isset($product) && is_array($product)) ? htmlspecialchars($product['nom_produit']) : '' ?>" required onkeyup="suggestCategory()">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Catégorie</label>
                <select name="categorie" id="categorie" class="form-control" onchange="updateInventoryField()">
    <option value="">-- Choisir --</option>
    <?php foreach ($categories as $category): ?>
        <option value="<?= $category ?>"
            <?= isset($product) && ($product['categorie'] == $category || strtolower(trim($product['categorie'])) === strtolower(trim($category))) ? 'selected' : '' ?>>
            <?= $category ?>
        </option>
    <?php endforeach; ?>
    <?php if (isset($product) && !in_array($product['categorie'], $categories)): ?>
        <option value="<?= htmlspecialchars($product['categorie']) ?>" selected>
            <?= htmlspecialchars($product['categorie']) ?>
        </option>
    <?php endif; ?>
</select>
                <small class="form-text text-muted">Ou ajoutez une nouvelle catégorie si 'Autre' est sélectionné :</small>
                <input type="text" name="new_categorie" id="new_categorie" class="form-control mt-2" placeholder="Nouvelle catégorie" disabled>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Quantité</label>
                <input type="number" name="quantite" class="form-control" value="<?= isset($product) ? $product['quantite'] : '0' ?>" required>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Quantité minimale</label>
                <input type="number" name="quantite_min" class="form-control" value="<?= isset($product) ? $product['quantite_min'] : '0' ?>" required>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Prix (DA)</label>
                <input type="number" step="0.01" name="prix" class="form-control" value="<?= isset($product) ? $product['prix'] : '' ?>" required>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Description</label>
                <input type="text" name="description" class="form-control" value="<?= (isset($product) && is_array($product)) ? htmlspecialchars($product['description']) : '' ?>">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Fournisseur</label>
                    <select name="id_fournisseur" class="form-control" required>
                        <option value="">-- Choisir --</option>
                        <?php foreach ($fournisseurs as $f): ?>
                            <option value="<?= $f['id'] ?>" <?= (isset($product) && $product['id_fournisseur'] == $f['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($f['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Produit d'inventaire</label>
                <select name="inventaire" id="inventaire" class="form-control" required>
                    <?php 
                    // Determine initial inventory value
                    $inventaire_value = 'oui';
                    if (isset($product) && is_array($product)) {
                        $inventaire_value = $product['inventaire'];
                    }
                    
                    // Check if category is in non-inventory or couche
                    $is_non_inventory = false;
                    $is_couche = false;
                    
                    if (isset($product) && is_array($product) && isset($product['categorie'])) {
                        $is_non_inventory = in_array($product['categorie'], $non_inventory_categories);
                        $is_couche = in_array($product['categorie'], $couche);
                    }
                    
                    // Set initial disabled state
                    $disabled = '';
                    if ($is_non_inventory) {
                        $inventaire_value = 'non';
                        $disabled = 'disabled';
                    } elseif (!$is_couche && !$is_non_inventory && (!isset($product['categorie']) || $product['categorie'] !== 'Autre')) {
                        $inventaire_value = 'oui';
                        $disabled = 'disabled';
                    }
                    ?>
                    <option value="oui" <?= ($inventaire_value == 'oui') ? 'selected' : '' ?>>Oui</option>
                    <option value="non" <?= ($inventaire_value == 'non') ? 'selected' : '' ?>>Non</option>
                </select>
                <input type="hidden" name="inventaire" id="inventaire_hidden" value="<?= $inventaire_value ?>">
            </div>
        </div>
        <button type="submit" name="add_product" class="btn btn-success py-2">
            <i class="bi bi-save"></i> <?= isset($product) && isset($_GET['id']) ? 'Mettre à jour' : 'Ajouter' ?>
        </button>
    </form>
</div>

<script>
function normalizeString(str) {
    return str.normalize("NFD").replace(/[\u0300-\u036f]/g, "");
}

function suggestCategory() {
    const productNameRaw = document.getElementById('nom_produit').value.toLowerCase();
    const productName = normalizeString(productNameRaw);
    const categorieSelect = document.getElementById('categorie');
    
    if (productName.includes('medicament')) {
        categorieSelect.value = 'Médicament';
    } else if (productName.includes('equipement')) {
        categorieSelect.value = 'Équipement';
    } else if (productName.includes('mobilier')) {
        categorieSelect.value = 'Mobilier médical';
    } else if (productName.includes('instrument')) {
        categorieSelect.value = 'Instrumentation';
    } else {
        categorieSelect.value = '';
    }

    updateInventoryField();
}

function toggleNewCategory() {
    const categorieSelect = document.getElementById('categorie');
    const newCategorieInput = document.getElementById('new_categorie');
    
    if (categorieSelect.value === 'Autre') {
        newCategorieInput.disabled = false;
        newCategorieInput.required = true;
    } else {
        newCategorieInput.disabled = true;
        newCategorieInput.required = false;
        newCategorieInput.value = '';
    }
}

function updateInventoryField() {
    const categorieSelect = document.getElementById('categorie');
    const inventaireSelect = document.getElementById('inventaire');
    const inventaireHidden = document.getElementById('inventaire_hidden');
    
    // Get non-inventory and couche categories from PHP
    const nonInventoryCategories = <?= json_encode($non_inventory_categories) ?>;
    const coucheCategories = <?= json_encode($couche) ?>;
    
    const selectedCategory = categorieSelect.value;
    
    if (nonInventoryCategories.includes(selectedCategory)) {
        // For non-inventory categories, set to 'non' and disable
        inventaireSelect.value = 'non';
        inventaireHidden.value = 'non';
        inventaireSelect.disabled = true;
    } else if (coucheCategories.includes(selectedCategory) || selectedCategory === 'Autre') {
        // For couche categories or 'Autre', enable selection
        inventaireSelect.disabled = false;
        // Keep current value if editing, otherwise default to 'oui'
        if (!inventaireSelect.value) {
            inventaireSelect.value = 'oui';
            inventaireHidden.value = 'oui';
        }
    } else {
        // For all other categories, set to 'oui' and disable
        inventaireSelect.value = 'oui';
        inventaireHidden.value = 'oui';
        inventaireSelect.disabled = true;
    }
    
    toggleNewCategory();
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    updateInventoryField();
    toggleNewCategory();
    
    // Add event listener for category changes
    document.getElementById('categorie').addEventListener('change', updateInventoryField);
    
    // Add event listener for inventory select changes to update hidden field
    document.getElementById('inventaire').addEventListener('change', function() {
        document.getElementById('inventaire_hidden').value = this.value;
    });
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>