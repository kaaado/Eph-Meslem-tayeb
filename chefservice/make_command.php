<?php
require_once '../includes/auth.php';
checkPermission('make_commands');
require_once '../config/db.php';

// Récupérer l'ID de l'utilisateur connecté
$user_id = $_SESSION['user']['id'];
$user = $_SESSION['user'];

// Récupérer la liste des produits disponibles
$stmt = $pdo->query("SELECT id, nom_produit,inventaire FROM produits");
$produits = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug output
    error_log("Received POST data: " . print_r($_POST, true));
    
    if (!isset($_POST['produits']) || !is_array($_POST['produits'])) {
        $error = "Aucun produit n'a été sélectionné";
    } else {
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // First, get the service ID for this user
            $stmt_service = $pdo->prepare("SELECT id FROM services WHERE id_chef_service = :user_id");
            $stmt_service->execute(['user_id' => $user_id]);
            $service = $stmt_service->fetch(PDO::FETCH_ASSOC);
            
            $id_service = $service['id'] ?? null;
            
            // Insert command with service ID
            $stmt_commande = $pdo->prepare("INSERT INTO commandes 
                (id_service, id_user, statut, id_chef_service) 
                VALUES (:id_service, :id_user, :statut, :id_chef_service)");
            $stmt_commande->execute([
                'id_service' => $id_service, 
                'id_user' => $user_id,
                'statut' => 'en_attente',
                'id_chef_service' => $user_id
            ]);
            
            $id_commande = $pdo->lastInsertId();
            $stmt_detail = $pdo->prepare("INSERT INTO commande_details 
                (id_commande, id_produit, quantite) 
                VALUES (:id_commande, :id_produit, :quantite)");
            
            $stmt_check_quantity = $pdo->prepare("SELECT quantite FROM produits WHERE id = :id_produit");
            
            $inserted_products = 0;
            
            foreach ($_POST['produits'] as $item) {
                // Validate data
                if (empty($item['id_produit']) || empty($item['quantite'])) {
                    continue;
                }
                
                $id_produit = (int)$item['id_produit'];
                $quantite = (int)$item['quantite'];
                
                if ($id_produit <= 0 || $quantite <= 0) {
                    continue;
                }
                
                // Vérifier la quantité disponible
                $stmt_check_quantity->execute(['id_produit' => $id_produit]);
                $product = $stmt_check_quantity->fetch(PDO::FETCH_ASSOC);
                
                if (!$product) {
                    throw new Exception("Produit non trouvé: $id_produit");
                }
                
                
                
                
                
                // Insert detail
                $stmt_detail->execute([
                    'id_commande' => $id_commande,
                    'id_produit' => $id_produit,
                    'quantite' => $quantite
                ]);
                
                
                $inserted_products++;
                error_log("Inserted product: commande=$id_commande, produit=$id_produit, qte=$quantite");
            }
            
            if ($inserted_products === 0) {
                throw new Exception("Aucun produit valide n'a été sélectionné");
            }
            
            $pdo->commit();
            $message = "Commande enregistrée avec succès. Produits: $inserted_products";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Erreur: " . $e->getMessage();
            error_log("Error in command processing: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouvelle Commande</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
        
        .form-control, .select2-container--default .select2-selection--single {
            border-radius: 6px;
            padding: 10px 12px;
            border: 1px solid #ced4da;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            background-color: #fff;
        }
        
        .form-control:focus, .select2-container--default .select2-selection--single:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25);
            outline: none;
        }
        
        .btn {
            padding: 8px 20px;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s;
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
            border-radius: 6px;
            padding: 12px 15px;
        }
        
        /* Product row styling */
        .row.mb-2 {
            padding: 12px;
            background-color: rgba(236, 240, 241, 0.3);
            border-radius: 6px;
            transition: background-color 0.2s;
        }
        
        .row.mb-2:hover {
            background-color: rgba(236, 240, 241, 0.5);
        }
        
        /* Select2 Custom Styling */
        .select2-container {
            width: 100% !important;
        }
        
        .select2-container--default .select2-selection--single {
            height: 38px;
            display: flex;
            align-items: center;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px;
            padding-left: 12px;
            color: #495057;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px;
            right: 10px;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #6c757d;
        }
        
        .select2-container--default .select2-dropdown {
            border: 1px solid #ced4da;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-top: 2px;
        }
        
        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 1px solid #ced4da;
            border-radius: 4px;
            padding: 8px;
            font-size: 0.95rem;
            margin: 5px;
        }
        
        .select2-container--default .select2-search--dropdown .select2-search__field:focus {
            border-color: var(--accent-color);
            outline: none;
        }
        
        .select2-container--default .select2-results__option {
            padding: 8px 12px;
            font-size: 0.95rem;
        }
        
        .select2-container--default .select2-results__option--highlighted {
            background-color: var(--accent-color);
            color: white;
        }
        
        .select2-container--default .select2-results__option--selected {
            background-color: #e9ecef;
            color: #212529;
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
                aria-expanded="false" aria-label="Fermer">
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
    <h2>Créer une nouvelle commande</h2>

    <?php if (isset($message)): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" class="mt-4" id="commandeForm">
        <div id="produits-container">
            <!-- Liste dynamique des produits -->
            <div class="row mb-2 align-items-center">
               <div class="col-md-6">
    <select name="produits[0][id_produit]" class="select2-product" required>
        <option value="">-- Sélectionner un produit --</option>
        <?php foreach ($produits as $p): ?>
           <option 
    value="<?= $p['id'] ?>" 
    data-name="<?= htmlspecialchars($p['nom_produit']) ?>" 
    data-inventaire="<?= $p['inventaire'] ?>"
>
    <?= htmlspecialchars($p['nom_produit']) ?>
</option>

        <?php endforeach; ?>
    </select>
</div>
                <div class="col-md-4">
                    <input type="number" name="produits[0][quantite]" class="form-control" placeholder="Quantité" min="1" required>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-danger" onclick="this.closest('.row').remove(); updateIndexes();">
                        <i class="bi bi-trash"></i> Supprimer
                    </button>
                </div>
            </div>
        </div>

        <button type="button" class="btn btn-success mt-3" onclick="ajouterProduit()">
            <i class="bi bi-plus-circle"></i> Ajouter un autre produit
        </button>
        <button type="button" class="btn btn-primary mt-3" id="submitCommandeBtn">
            <i class="bi bi-send-check"></i> Envoyer la commande
        </button>
    </form>

    <!-- Modale de confirmation -->
    <div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-warning">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="confirmationLabel">⚠️ Confirmation de la commande</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <p>Voulez-vous vraiment envoyer cette commande avec les détails suivants ?</p>
                    <ul id="commandeDetails"></ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-success" id="confirmSubmitBtn">Confirmer</button>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="alert alert-info d-none" id="debug-output"></div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery (required for Select2) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
let productCounter = 0; // Initialize counter

// Initialize Select2 for existing dropdown
$(document).ready(function() {
  $('.select2-product').select2({
    templateResult: function (data) {
        if (!data.id) {
            return data.text;
        }

        const name = $(data.element).data('name');
        const hasInventory = $(data.element).data('inventaire') === 'oui';

        return $(`
            <div class="d-flex justify-content-between">
                <span>${name}</span>
                <span class="badge ${hasInventory ? 'bg-primary' : 'bg-secondary'}">
                    ${hasInventory ? '<i class="bi-check-lg" ></i>' : '<i class="bi-dash-lg"></i>'}
                </span>
            </div>
        `);
    },
    templateSelection: function (data) {
        return data.text;
    }
});


    // Handle form submission
    $('#submitCommandeBtn').on('click', function() {
        const form = $('#commandeForm');
        const produits = form.find('select[name$="[id_produit]"]');
        const quantites = form.find('input[name$="[quantite]"]');
        let detailsHtml = '';
        let hasValidData = false;

        // Build command details for modal
        produits.each(function(index) {
            const produitId = $(this).val();
            const quantite = quantites.eq(index).val();
            const produitName = $(this).find('option:selected').data('name') || 'Non sélectionné';

            if (produitId && quantite > 0) {
                detailsHtml += `<li><strong>Produit :</strong> ${produitName} <br><strong>Quantité :</strong> ${quantite}</li>`;
                hasValidData = true;
            }
        });

        if (!hasValidData) {
            // Show error if no valid products
            const errorAlert = `<div class="alert alert-danger mt-3">Aucun produit valide n'a été sélectionné.</div>`;
            form.after(errorAlert);
            setTimeout(() => $('.alert-danger').remove(), 3000);
            return;
        }

        // Populate modal and show
        $('#commandeDetails').html(detailsHtml);
        const modal = new bootstrap.Modal('#confirmationModal');
        modal.show();
    });

    // Handle confirm button in modal
    $('#confirmSubmitBtn').on('click', function() {
        $('#commandeForm').submit();
    });
});

function ajouterProduit() {
    const container = document.getElementById('produits-container');
    const index = container.children.length; // Use current count as index
    
    const row = document.createElement('div');
    row.className = 'row mb-2 align-items-center';
    
    row.innerHTML = `
        <div class="col-md-6">
            <select name="produits[${index}][id_produit]" class="select2-product" required>
                <option value="">-- Sélectionner un produit --</option>
                <?php foreach ($produits as $p): ?>
                    <option 
                        value="<?= $p['id'] ?>" 
                        data-name="<?= htmlspecialchars($p['nom_produit']) ?>" 
                        data-inventaire="<?= $p['inventaire'] ?>"
                    >
                        <?= htmlspecialchars($p['nom_produit']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <input type="number" name="produits[${index}][quantite]" class="form-control" placeholder="Quantité" min="1" required>
        </div>
        <div class="col-md-2">
            <button type="button" class="btn btn-danger" onclick="this.closest('.row').remove(); updateIndexes();">
                <i class="bi bi-trash"></i> Supprimer
            </button>
        </div>
    `;
    
    container.appendChild(row);
    
    // Initialize Select2 for the new dropdown with the same options as the initial one
    $(row).find('.select2-product').select2({
        templateResult: function (data) {
            if (!data.id) {
                return data.text;
            }

            const name = $(data.element).data('name');
            const hasInventory = $(data.element).data('inventaire') === 'oui';

            return $(`
                <div class="d-flex justify-content-between">
                    <span>${name}</span>
                    <span class="badge ${hasInventory ? 'bg-primary' : 'bg-secondary'}">
                        ${hasInventory ? '<i class="bi-check-lg"></i>' : '<i class="bi-dash-lg"></i>'}
                    </span>
                </div>
            `);
        },
        templateSelection: function (data) {
            return data.text;
        }
    });
    
    productCounter++;
}

// Function to reindex after deletion

function updateIndexes() {
    const container = document.getElementById('produits-container');
    const rows = container.querySelectorAll('.row');
    
    rows.forEach((row, index) => {
        // Update select name
        const select = row.querySelector('select');
        select.name = `produits[${index}][id_produit]`;
        
        // Update input name
        const input = row.querySelector('input[type="number"]');
        input.name = `produits[${index}][quantite]`;
        
        // Reinitialize Select2 with the custom template
        $(select).select2({
            templateResult: function (data) {
                if (!data.id) {
                    return data.text;
                }

                const name = $(data.element).data('name');
                const hasInventory = $(data.element).data('inventaire') === 'oui';

                return $(`
                    <div class="d-flex justify-content-between">
                        <span>${name}</span>
                        <span class="badge ${hasInventory ? 'bg-primary' : 'bg-secondary'}">
                            ${hasInventory ? '<i class="bi-check-lg"></i>' : '<i class="bi-dash-lg"></i>'}
                        </span>
                    </div>
                `);
            },
            templateSelection: function (data) {
                return data.text;
            }
        });
    });
    
    productCounter = rows.length;
}

// Debug form submission
document.querySelector('#commandeForm').addEventListener('submit', function(e) {
    const formData = new FormData(this);
    const output = [];
    for (const [key, value] of formData.entries()) {
        output.push(`${key}: ${value}`);
    }
    document.getElementById('debug-output').textContent = output.join('\n');
    document.getElementById('debug-output').classList.remove('d-none');
});
</script>
</body>
</html>
