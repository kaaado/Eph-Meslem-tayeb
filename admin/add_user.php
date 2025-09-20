<?php
require_once '../includes/auth.php';
checkPermission( 'manage_users');
require_once '../config/db.php';

// Get user data for the navbar
$user = $_SESSION['user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'];
    $email = $_POST['email'];
    // Generate random password
    $random_password = bin2hex(random_bytes(4)); // Generates a 16-character random password
    $mot_de_passe = password_hash($random_password, PASSWORD_DEFAULT);
    $role = 'user';
    
    // Validate permissions
    if (!isset($_POST['permissions']) || empty($_POST['permissions'])) {
        $error_message = "Veuillez sélectionner au moins une permission !";
    } else {
        $permissions = implode(',', $_POST['permissions']);

        try {
            $stmt = $pdo->prepare("INSERT INTO users (nom, email, mot_de_passe, role, permissions) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nom, $email, $mot_de_passe, $role, $permissions]);
            $success_message = "Utilisateur ajouté avec succès !";
            // Store data for receipt
            $_SESSION['new_user'] = [
                'nom' => $nom,
                'email' => $email,
                'password' => $random_password
            ];
        } catch (PDOException $e) {
            $error_message = "Erreur lors de l'ajout de l'utilisateur : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un utilisateur</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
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
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 70px;
        }
        
        /* Custom Navbar */
        .navbar-custom {
            background-color: var(--primary-color);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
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
            max-width: 1000px;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
            margin-top: 30px;
            margin-bottom: 30px;
        }
        
        h3 {
            color: var(--dark-color);
            margin-bottom: 25px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light-color);
        }
        
        .form-control {
            border-radius: 4px;
            padding: 10px;
            border: 1px solid #ddd;
        }
        
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        
        .btn-primary {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
            padding: 8px 20px;
            border-radius: 4px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            border-color: #2980b9;
        }
        
        .alert {
            border-radius: 4px;
            padding: 12px 15px;
        }
        
        /* Modal Styling */
        .modal-header.bg-warning {
            background-color: #fff3cd !important;
        }
        
        .modal-content.border-warning {
            border: 2px solid #ffc107;
        }
        
        /* Permissions checkboxes */
        .form-check-input:checked {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        .is-invalid {
            border-color: #dc3545 !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
        .invalid-feedback {
            display: none;
            width: 100%;
            margin-top: 0.25rem;
            font-size: 0.875em;
            color: #dc3545;
        }
        .is-invalid ~ .invalid-feedback {
            display: block;
        }
        /* Receipt styling */
        #receipt {
            margin-top: 15px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        @media print {
            body * {
                visibility: hidden;
            }
            #receipt, #receipt * {
                visibility: visible;
            }
            #receipt {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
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
            .navbar-custom .navbar-nav {
                padding-top: 10px;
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

<div class="container mt-5">
<div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Ajouter un nouveau utilisateur</h3>
        <a href="modif_user.php" class="btn btn-primary">
            <i class="bi bi-pencil-square me-1"></i> Modifier un utilisateur
        </a>
    </div>
    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($success_message) && isset($_SESSION['new_user'])): ?>
        <div class="alert alert-success">
            <strong><?= htmlspecialchars($success_message) ?></strong>
            <div id="receipt">
                <h5>Récépissé des informations de l'utilisateur :</h5>
                <ul>
                    <li><strong>Nom :</strong> <?= htmlspecialchars($_SESSION['new_user']['nom']) ?></li>
                    <li><strong>Email :</strong> <?= htmlspecialchars($_SESSION['new_user']['email']) ?></li>
                    <li><strong>Mot de passe généré :</strong> <?= htmlspecialchars($_SESSION['new_user']['password']) ?></li>
                </ul>
                <p class="text-warning">Veuillez noter ce mot de passe et le partager avec l'utilisateur de manière sécurisée.</p>
            </div>
            <button type="button" class="btn btn-primary mt-2" onclick="printReceipt()">Imprimer</button>
        </div>
        <?php unset($_SESSION['new_user']); // Clear the session data after displaying ?>
    <?php endif; ?>

    <form action="add_user.php" method="POST">
        <div class="mb-3">
            <label class="form-label">Nom</label>
            <input type="text" class="form-control" name="nom" required>
            <div class="invalid-feedback">Veuillez entrer un nom valide (min. 2 caractères)</div>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" name="email" required>
            <div class="invalid-feedback">Veuillez entrer un email valide</div>
        </div>

        <div class="mb-3">
            <label class="form-label">Permissions</label><br>
            <div id="permissions-error" class="text-danger mb-2" style="display: none;">
                Veuillez sélectionner au moins une permission !
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="manage_products" id="perm2">
                <label class="form-check-label" for="perm2">Gérer produits</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="manage_services" id="perm3">
                <label class="form-check-label" for="perm3">Gérer services</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="manage_fournisseurs" id="perm4">
                <label class="form-check-label" for="perm4">Gérer fournisseurs</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="manage_commands" id="perm5">
                <label class="form-check-label" for="perm5">Gérer commandes</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="manage_inventory" id="perm6">
                <label class="form-check-label" for="perm6">Gérer l'inventaire</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="manage_consoumation" id="perm13">
                <label class="form-check-label" for="perm13">Voir Consoumation</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="make_commands" id="perm11">
                <label class="form-check-label" for="perm11">Faire les commandes</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="etat_impression" id="perm7">
                <label class="form-check-label" for="perm7">L'état d'impression</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="report_repairr" id="perm8">
                <label class="form-check-label" for="perm8">Demander une réparation</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="permissions[]" value="etat_reparation" id="perm12">
                <label class="form-check-label" for="perm12">Approuver une réparation</label>
            </div>
           
        </div>

        <button type="button" class="btn btn-primary" id="submitBtn">Ajouter l'utilisateur</button>
    </form>
</div>

<!-- Modale de confirmation -->
<div class="modal fade" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-warning">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="confirmationLabel">⚠️ Confirmation de l'ajout</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p>Voulez-vous vraiment ajouter cet utilisateur avec les informations suivantes ?</p>
                <ul>
                    <li><strong>Nom :</strong> <span id="confNom"></span></li>
                    <li><strong>Email :</strong> <span id="confEmail"></span></li>
                    <li><strong>Permissions :</strong> <span id="confPermissions"></span></li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-success" id="confirmSubmitBtn">Confirmer</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('submitBtn').addEventListener('click', function() {
    if (validateForm()) {
        afficherConfirmation();
    }
});

function validateForm() {
    const nomInput = document.querySelector('[name="nom"]');
    const emailInput = document.querySelector('[name="email"]');
    const checkboxes = document.querySelectorAll('input[name="permissions[]"]:checked');
    
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.getElementById('permissions-error').style.display = 'none';
    
    let isValid = true;
    
    if (nomInput.value.trim().length < 2) {
        nomInput.classList.add('is-invalid');
        isValid = false;
    }
    
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim())) {
        emailInput.classList.add('is-invalid');
        isValid = false;
    }
    
    if (checkboxes.length === 0) {
        document.getElementById('permissions-error').style.display = 'block';
        document.getElementById('permissions-error').scrollIntoView({ 
            behavior: 'smooth', 
            block: 'center' 
        });
        isValid = false;
    }
    
    if (!isValid) {
        alert('Veuillez corriger les erreurs dans le formulaire avant de soumettre.');
        return false;
    }
    
    return true;
}

function afficherConfirmation() {
    const nom = document.querySelector('[name="nom"]').value.trim();
    const email = document.querySelector('[name="email"]').value.trim();
    
    const permissions = Array.from(document.querySelectorAll('input[name="permissions[]"]:checked'))
        .map(cb => cb.nextElementSibling.textContent.replace(/^[^\w]*/, '').trim())
        .join(', ') || 'Aucune permission';

    document.getElementById('confNom').textContent = nom;
    document.getElementById('confEmail').textContent = email;
    document.getElementById('confPermissions').textContent = permissions;

    const modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
    modal.show();

    // Handle confirm button click
    document.getElementById('confirmSubmitBtn').onclick = function() {
        document.querySelector('form').submit();
    };
}

function printReceipt() {
    window.print();
}
</script>
</body>
</html>