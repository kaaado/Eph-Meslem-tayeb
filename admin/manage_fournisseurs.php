<?php
require_once '../includes/auth.php'; 
checkPermission('manage_fournisseurs');
require_once '../config/db.php';

$user = $_SESSION['user'];

// Function to validate phone number (10 digits)
function validatePhone($phone) {
    // Remove all non-digit characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    return strlen($phone) === 10 && preg_match('/^0[0-9]{9}$/', $phone);
}

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Ajouter un fournisseur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_fournisseur'])) {
    $nom = trim($_POST['nom']);
    $contact = trim($_POST['contact']);
    $email = trim($_POST['email']);

    // Validation
    if (empty($nom)) {
        $error_message = "Le nom du fournisseur est requis.";
    } elseif (!validatePhone($contact)) {
        $error_message = "Numéro de téléphone invalide. Doit contenir exactement 10 chiffres (ex: 0551234567).";
    } elseif (!validateEmail($email)) {
        $error_message = "Adresse email invalide.";
    } else {
        try {
            // Check for duplicate email or contact
            $stmt = $pdo->prepare("SELECT id FROM fournisseurs WHERE email = ? OR contact = ?");
            $stmt->execute([$email, $contact]);
            
            if ($stmt->rowCount() > 0) {
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                $stmt_check = $pdo->prepare("SELECT * FROM fournisseurs WHERE id = ?");
                $stmt_check->execute([$existing['id']]);
                $existing_fournisseur = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if ($existing_fournisseur['email'] === $email) {
                    $error_message = "Un fournisseur avec cet email existe déjà (ID: {$existing['id']}).";
                } else {
                    $error_message = "Un fournisseur avec ce numéro de contact existe déjà (ID: {$existing['id']}).";
                }
            } else {
                $stmt = $pdo->prepare("INSERT INTO fournisseurs (nom, contact, email, status) VALUES (?, ?, ?, 'active')");
                $stmt->execute([$nom, $contact, $email]);
                $success_message = "Fournisseur ajouté avec succès !";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de l'ajout du fournisseur : " . $e->getMessage();
        }
    }
}

// Modifier un fournisseur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_fournisseur'])) {
    $id = $_POST['id'];
    $nom = trim($_POST['nom']);
    $contact = trim($_POST['contact']);
    $email = trim($_POST['email']);

    // Validation
    if (empty($nom)) {
        $error_message = "Le nom du fournisseur est requis.";
    } elseif (!validatePhone($contact)) {
        $error_message = "Numéro de téléphone invalide. Doit contenir exactement 10 chiffres (ex: 0551234567).";
    } elseif (!validateEmail($email)) {
        $error_message = "Adresse email invalide.";
    } else {
        try {
            // Check for duplicate email or contact excluding current record
            $stmt = $pdo->prepare("SELECT id FROM fournisseurs WHERE (email = ? OR contact = ?) AND id != ?");
            $stmt->execute([$email, $contact, $id]);
            
            if ($stmt->rowCount() > 0) {
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                $stmt_check = $pdo->prepare("SELECT * FROM fournisseurs WHERE id = ?");
                $stmt_check->execute([$existing['id']]);
                $existing_fournisseur = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if ($existing_fournisseur['email'] === $email) {
                    $error_message = "Un autre fournisseur avec cet email existe déjà (ID: {$existing['id']}).";
                } else {
                    $error_message = "Un autre fournisseur avec ce numéro de contact existe déjà (ID: {$existing['id']}).";
                }
            } else {
                $stmt = $pdo->prepare("UPDATE fournisseurs SET nom = ?, contact = ?, email = ? WHERE id = ?");
                $stmt->execute([$nom, $contact, $email, $id]);
                $success_message = "Fournisseur modifié avec succès !";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la modification du fournisseur : " . $e->getMessage();
        }
    }
}

// Soft delete (move to trash)
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    try {
        $stmt = $pdo->prepare("UPDATE fournisseurs SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: manage_fournisseurs.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la suppression du fournisseur : " . $e->getMessage();
    }
}

// Restore from trash
if (isset($_GET['restore_id'])) {
    $id = $_GET['restore_id'];
    try {
        $stmt = $pdo->prepare("UPDATE fournisseurs SET status = 'active' WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: manage_fournisseurs.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la restauration du fournisseur : " . $e->getMessage();
    }
}

// Récupérer la liste des fournisseurs actifs
$stmt = $pdo->query("SELECT * FROM fournisseurs WHERE status = 'active'");
$fournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer la liste des fournisseurs inactifs (corbeille)
$stmt_inactive = $pdo->query("SELECT * FROM fournisseurs WHERE status = 'inactive'");
$inactive_fournisseurs = $stmt_inactive->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les Fournisseurs | EPH Meslem Tayeb</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: rgb(0, 0, 0);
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
        .main-container {
            max-width: 1400px;
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-top: 100px;
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }
        
        .main-container:hover {
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.1);
        }
        
        .page-title {
            color: var(--primary-color);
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
        
        .form-card {
            background: #fff;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #eaeaea;
        }
        
        .form-control, .form-select {
            border-radius: 6px;
            padding: 0.5rem 1rem;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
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
        
        .btn-primary {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            border-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }
        
        .table {
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.03);
        }
        
        .table thead {
            background-color: var(--primary-color);
            color: white;
        }
        
        .table th {
            font-weight: 500;
            padding: 1rem;
        }
        
        .table td {
            padding: 0.75rem 1rem;
            vertical-align: middle;
        }
        
        .table tbody tr {
            transition: all 0.2s;
        }
        
        .table tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.05);
            transform: translateX(2px);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .alert {
            border-radius: var(--border-radius);
        }
        
        .modal-content {
            border-radius: var(--border-radius);
        }
        
        .modal-header {
            background-color: var(--primary-color);
            color: white;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .confirmation-modal .modal-header {
            background-color: var(--warning-color);
        }
        
        .confirmation-modal .modal-content {
            border: 2px solid var(--warning-color);
        }
        
        .trash-section {
            margin-top: 3rem;
            border-top: 2px dashed #dee2e6;
            padding-top: 2rem;
        }
        
        .trash-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .trash-title {
            color: var(--danger-color);
            font-weight: 500;
        }
        
        .inactive-fournisseur {
            background-color: #f8f9fa;
        }
        
        .fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: var(--success-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            cursor: pointer;
            z-index: 100;
            transition: all 0.3s;
        }
        
        .fab:hover {
            background-color: #219653;
            transform: scale(1.1);
        }
        
        @media (max-width: 768px) {
            .main-container {
                padding: 1.5rem;
                margin-top: 80px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 0.5rem;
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="page-title">
                <i class="bi bi-people-fill me-2"></i>Gestion des Fournisseurs
            </h1>
            <div>
                <a href="print_fournisseurs.php" class="btn btn-primary">
                    <i class="bi bi-printer me-1"></i> Imprimer la liste
                </a>
            </div>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i><?= $success_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Formulaire d'ajout de fournisseur -->
          <div class="form-card">
        <h3 class="section-title">
            <i class="bi bi-plus-circle me-2"></i>Ajouter un nouveau fournisseur
        </h3>
        <form id="addFournisseurForm" action="manage_fournisseurs.php" method="POST">
            <input type="hidden" name="add_fournisseur" value="1">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="add_nom" class="form-label">Nom du fournisseur</label>
                    <input type="text" name="nom" id="add_nom" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label for="add_contact" class="form-label">Contact</label>
                    <input type="text" name="contact" id="add_contact" class="form-control" 
                           pattern="^0[0-9]{9}$" 
                           title="Doit contenir exactement 10 chiffres (ex: 0551234567)" 
                           maxlength="10" required>
                    <small class="text-muted">Format: 0551234567 (10 chiffres)</small>
                </div>
                <div class="col-md-4">
                    <label for="add_email" class="form-label">Email</label>
                    <input type="email" name="email" id="add_email" class="form-control" required>
                </div>
            </div>
            <div class="mt-4">
                <button type="button" class="btn btn-primary confirm-action" data-action="add" data-form="addFournisseurForm">
                    <i class="bi bi-plus-lg me-1"></i> Ajouter le fournisseur
                </button>
            </div>
        </form>
    </div>

        <!-- Liste des fournisseurs actifs -->
        <div class="mt-5">
            <h3 class="section-title">
                <i class="bi bi-list-ul me-2"></i>Liste des fournisseurs actifs
            </h3>
            
            <?php if (empty($fournisseurs)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle-fill me-2"></i>Aucun fournisseur actif pour le moment.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Contact</th>
                                <th>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fournisseurs as $fournisseur): ?>
                                <tr>
                                    <td><?= $fournisseur['id'] ?></td>
                                    <td><?= htmlspecialchars($fournisseur['nom']) ?></td>
                                    <td><?= htmlspecialchars($fournisseur['contact']) ?></td>
                                    <td><?= htmlspecialchars($fournisseur['email']) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal" 
                                                    data-id="<?= $fournisseur['id'] ?>" 
                                                    data-nom="<?= htmlspecialchars($fournisseur['nom']) ?>" 
                                                    data-contact="<?= htmlspecialchars($fournisseur['contact']) ?>" 
                                                    data-email="<?= htmlspecialchars($fournisseur['email']) ?>">
                                                <i class="bi bi-pencil-square"></i> Modifier
                                            </button>
                                            <a href="manage_fournisseurs.php?delete_id=<?= $fournisseur['id'] ?>" class="btn btn-danger btn-sm"
                                               onclick="return confirm('Êtes-vous sûr de vouloir déplacer ce fournisseur vers la corbeille ?')">
                                                <i class="bi bi-trash"></i> Supprimer
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Section Corbeille -->
        <div class="trash-section">
            <div class="trash-header">
                <h3 class="section-title trash-title">
                    <i class="bi bi-trash me-2"></i>Corbeille
                </h3>
            </div>
            
            <?php if (empty($inactive_fournisseurs)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle-fill me-2"></i>Aucun fournisseur dans la corbeille.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Contact</th>
                                <th>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inactive_fournisseurs as $fournisseur): ?>
                                <tr class="inactive-fournisseur">
                                    <td><?= $fournisseur['id'] ?></td>
                                    <td><?= htmlspecialchars($fournisseur['nom']) ?></td>
                                    <td><?= htmlspecialchars($fournisseur['contact']) ?></td>
                                    <td><?= htmlspecialchars($fournisseur['email']) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="manage_fournisseurs.php?restore_id=<?= $fournisseur['id'] ?>" class="btn btn-success btn-sm"
                                               onclick="return confirm('Êtes-vous sûr de vouloir restaurer ce fournisseur ?')">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i> Restaurer
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal pour modifier un fournisseur -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil-square me-2"></i>Modifier un Fournisseur
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editFournisseurForm" action="manage_fournisseurs.php" method="POST">
                        <input type="hidden" name="edit_fournisseur" value="1">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_nom" class="form-label">Nom du fournisseur</label>
                            <input type="text" name="nom" id="edit_nom" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_contact" class="form-label">Contact</label>
                            <input type="text" name="contact" id="edit_contact" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bi bi-x-lg me-1"></i> Annuler
                            </button>
                            <button type="button" class="btn btn-success confirm-action" data-action="edit" data-form="editFournisseurForm">
                                <i class="bi bi-check-lg me-1"></i> Enregistrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modale de confirmation -->
    <div class="modal fade confirmation-modal" id="confirmationModal" tabindex="-1" aria-labelledby="confirmationLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>Confirmation requise
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <p id="confirmationMessage" class="lead"></p>
                    <div id="confirmationDetails" class="bg-light p-3 rounded mb-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-building me-2 text-primary"></i>
                            <strong>Nom :</strong> <span id="confNom" class="ms-2"></span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <i class="bi bi-telephone me-2 text-primary"></i>
                            <strong>Contact :</strong> <span id="confContact" class="ms-2"></span>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="bi bi-envelope me-2 text-primary"></i>
                            <strong>Email :</strong> <span id="confEmail" class="ms-2"></span>
                        </div>
                    </div>
                    <p class="text-muted">Cette action ne peut pas être annulée.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg me-1"></i> Annuler
                    </button>
                    <button type="button" class="btn btn-success" id="confirmSubmitBtn">
                        <i class="bi bi-check-lg me-1"></i> Confirmer
                    </button>
                </div>
            </div>
        </div>
    </div>

    

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        
        document.addEventListener('DOMContentLoaded', function () {
            const editModal = document.getElementById('editModal');
            const confirmationModal = document.getElementById('confirmationModal');
            const confirmSubmitBtn = document.getElementById('confirmSubmitBtn');

              document.getElementById('add_contact').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length > 10) {
                    this.value = this.value.substring(0, 10);
                }
            });

            document.getElementById('edit_contact').addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length > 10) {
                    this.value = this.value.substring(0, 10);
                }
            });

            // Email validation
            function validateEmail(email) {
                const re = /^[^@]+@[^@]+\.[^@]+$/;
                return re.test(String(email).toLowerCase());
            }

            document.getElementById('add_email').addEventListener('change', function(e) {
                if (!validateEmail(this.value)) {
                    this.setCustomValidity('Veuillez entrer une adresse email valide');
                } else {
                    this.setCustomValidity('');
                }
            });

            document.getElementById('edit_email').addEventListener('change', function(e) {
                if (!validateEmail(this.value)) {
                    this.setCustomValidity('Veuillez entrer une adresse email valide');
                } else {
                    this.setCustomValidity('');
                }
            });

            // Populate edit modal
            editModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const nom = button.getAttribute('data-nom');
                const contact = button.getAttribute('data-contact');
                const email = button.getAttribute('data-email');

                document.getElementById('edit_id').value = id || '';
                document.getElementById('edit_nom').value = nom || '';
                document.getElementById('edit_contact').value = contact || '';
                document.getElementById('edit_email').value = email || '';
            });

            // Handle confirmation modal
            document.querySelectorAll('.confirm-action').forEach(button => {
                button.addEventListener('click', function () {
                    const action = this.getAttribute('data-action');
                    const formId = this.getAttribute('data-form');
                    const nom = action === 'delete' ? this.getAttribute('data-nom') : 
                               (action === 'add' ? document.getElementById('add_nom').value : document.getElementById('edit_nom').value);
                    const contact = action === 'delete' ? '' : 
                                   (action === 'add' ? document.getElementById('add_contact').value : document.getElementById('edit_contact').value);
                    const email = action === 'delete' ? '' : 
                                 (action === 'add' ? document.getElementById('add_email').value : document.getElementById('edit_email').value);

                    // Validate inputs
                    if ((action === 'add' || action === 'edit') && (!nom || !contact || !email)) {
                        alert('Veuillez remplir tous les champs avant de confirmer.');
                        return;
                    }

                    // Populate confirmation modal
                    const confirmationMessage = document.getElementById('confirmationMessage');
                    const confirmationDetails = document.getElementById('confirmationDetails');
                    const confNom = document.getElementById('confNom');
                    const confContact = document.getElementById('confContact');
                    const confEmail = document.getElementById('confEmail');

                    if (action === 'add') {
                        confirmationMessage.textContent = "Voulez-vous vraiment ajouter ce fournisseur ?";
                        confirmationDetails.style.display = 'block';
                        confNom.textContent = nom || 'Non spécifié';
                        confContact.textContent = contact || 'Non spécifié';
                        confEmail.textContent = email || 'Non spécifié';
                    } else if (action === 'edit') {
                        confirmationMessage.textContent = "Voulez-vous vraiment modifier ce fournisseur ?";
                        confirmationDetails.style.display = 'block';
                        confNom.textContent = nom || 'Non spécifié';
                        confContact.textContent = contact || 'Non spécifié';
                        confEmail.textContent = email || 'Non spécifié';
                    } else if (action === 'delete') {
                        confirmationMessage.textContent = `Voulez-vous vraiment supprimer le fournisseur "${nom}" ?`;
                        confirmationDetails.style.display = 'none';
                    }

                    // Store form ID for submission
                    confirmSubmitBtn.setAttribute('data-form', formId);

                    // Show confirmation modal
                    const confirmationModalInstance = new bootstrap.Modal(confirmationModal);
                    confirmationModalInstance.show();
                });
            });

            // Handle Confirm button
            confirmSubmitBtn.addEventListener('click', function () {
                const formId = this.getAttribute('data-form');
                const form = document.getElementById(formId);
                if (form) {
                    form.submit();
                } else {
                    alert('Erreur : Formulaire non trouvé. Veuillez réessayer.');
                }

                // Close modals
                const confirmationModalInstance = bootstrap.Modal.getInstance(confirmationModal);
                if (confirmationModalInstance) {
                    confirmationModalInstance.hide();
                }

                const editModalInstance = bootstrap.Modal.getInstance(editModal);
                if (editModalInstance) {
                    editModalInstance.hide();
                }
            });
        });
    </script>
</body>
</html>