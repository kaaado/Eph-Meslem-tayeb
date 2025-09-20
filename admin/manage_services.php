<?php
require_once '../includes/auth.php';
checkPermission('manage_services');
require_once '../config/db.php';
    
// Get user data for the navbar
$user = $_SESSION['user'] ?? ['nom' => 'Admin'];

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_service'])) {
    $nom_service = $_POST['nom_service'];
    $id_chef_service = $_POST['id_chef_service'] ?? null;
    $new_chef_nom = $_POST['new_chef_nom'] ?? '';
    $new_chef_email = $_POST['new_chef_email'] ?? '';

    // Check if user wants to add a new chef
    if (!empty($new_chef_nom) && !empty($new_chef_email)) {
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt_check->execute([$new_chef_email]);
        if ($stmt_check->fetchColumn() > 0) {
            $error_message = "Cet email existe déjà. Veuillez utiliser un email unique.";
        } else {
            try {
                $stmt_insert_user = $pdo->prepare("INSERT INTO users (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)");
                $mot_de_passe = password_hash('default_password', PASSWORD_DEFAULT);
                $stmt_insert_user->execute([$new_chef_nom, $new_chef_email, $mot_de_passe, 'chefservice']);
                $id_chef_service = $pdo->lastInsertId();
            } catch (PDOException $e) {
                $error_message = "Erreur lors de l'ajout du chef de service : " . $e->getMessage();
            }
        }
    }

    // Add service
    if (empty($error_message)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO services (nom_service, id_chef_service, status) VALUES (?, ?, 'active')");
            $stmt->execute([$nom_service, $id_chef_service]);
            $success_message = "Nouvelle service ajoutée avec succès!";
            header("Location: manage_services.php?success=1");
            exit();
        } catch (PDOException $e) {
            $error_message = "Erreur lors de l'ajout du service : " . $e->getMessage();
        }
    }
}

// Soft delete (deactivate) a service
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    try {
        $stmt = $pdo->prepare("UPDATE services SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: manage_services.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la désactivation : " . $e->getMessage();
    }
}

// Restore a service
if (isset($_GET['restore_id'])) {
    $id = $_GET['restore_id'];
    try {
        $stmt = $pdo->prepare("UPDATE services SET status = 'active' WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: manage_services.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la restauration : " . $e->getMessage();
    }
}


// Get active services 
$stmt_services = $pdo->query("SELECT * FROM services WHERE status = 'active'");
$services = $stmt_services->fetchAll(PDO::FETCH_ASSOC);

// Get inactive services for trash
$stmt_inactive_services = $pdo->query("SELECT * FROM services WHERE status = 'inactive'");
$inactive_services = $stmt_inactive_services->fetchAll(PDO::FETCH_ASSOC);

// Get service chiefs
$stmt_chefs = $pdo->prepare("SELECT id, nom, email FROM users");
$stmt_chefs->execute();
$chefs = $stmt_chefs->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les Services | EPH Meslem Tayeb</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #000000; /* Keeping dark navbar */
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
            max-width: 1400px;
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-top: 30px;
            margin-bottom: 30px;
            transition: all 0.3s ease;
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
            background-color: var(--dark-color);
            color: white;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }
        
        .new-chef-fields {
            display: none;
            background: #f8f9fa;
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-top: 1rem;
        }
        
        .show-new-chef {
            display: block;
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
        
        .inactive-service {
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
            <i class="bi bi-clipboard2-pulse me-2"></i>Gestion des Services
        </h1>

        <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i>Nouveau service ajouté avec succès!
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php elseif (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="section-title">
                <i class="bi bi-list-check me-2"></i>Services Actifs
            </h3>
            <div class="d-flex gap-2">
                <a href="print_services.php" class="btn btn-primary">
                    <i class="bi bi-printer me-1"></i> Imprimer
                </a>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addServiceModal">
                    <i class="bi bi-plus-lg me-1"></i> Nouveau Service
                </button>
            </div>
        </div>

        <?php if (empty($services)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle-fill me-2"></i>Aucun service actif pour le moment.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom du Service</th>
                            <th>Chef de Service</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $s): ?>
                            <?php
                            $chef_nom = "Aucun";
                            foreach ($chefs as $c) {
                                if ($c['id'] == $s['id_chef_service']) {
                                    $chef_nom = htmlspecialchars($c['nom']) . " (" . htmlspecialchars($c['email']) . ")";
                                    break;
                                }
                            }
                            ?>
                            <tr>
                                <td><?= $s['id'] ?></td>
                                <td><?= htmlspecialchars($s['nom_service']) ?></td>
                                <td><?= $chef_nom ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="edit_service.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil-square me-1"></i> Modifier
                                        </a>
                                        <a href="manage_services.php?delete_id=<?= $s['id'] ?>" class="btn btn-sm btn-danger"
                                        onclick="return confirm('Êtes-vous sûr de vouloir déplacer ce service vers la corbeille ?')">
                                            <i class="bi bi-trash me-1"></i> Supprimer
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Trash section -->
        <div class="trash-section">
            <div class="trash-header">
                <h3 class="section-title trash-title">
                    <i class="bi bi-trash me-2"></i>Corbeille
                </h3>
            </div>
            
            <?php if (empty($inactive_services)): ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle-fill me-2"></i>Aucun service dans la corbeille.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom du Service</th>
                                <th>Chef de Service</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inactive_services as $s): ?>
                                <?php
                                $chef_nom = "Aucun";
                                foreach ($chefs as $c) {
                                    if ($c['id'] == $s['id_chef_service']) {
                                        $chef_nom = htmlspecialchars($c['nom']) . " (" . htmlspecialchars($c['email']) . ")";
                                        break;
                                    }
                                }
                                ?>
                                <tr class="inactive-service">
                                    <td><?= $s['id'] ?></td>
                                    <td><?= htmlspecialchars($s['nom_service']) ?></td>
                                    <td><?= $chef_nom ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="manage_services.php?restore_id=<?= $s['id'] ?>" class="btn btn-sm btn-success"
                                            onclick="return confirm('Êtes-vous sûr de vouloir restaurer ce service ?')">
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

    <!-- Add Service Modal -->
    <div class="modal fade" id="addServiceModal" tabindex="-1" aria-labelledby="addServiceModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="manage_services.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-plus-circle me-2"></i>Nouveau Service
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="nom_service" class="form-label">Nom du Service*</label>
                            <input type="text" class="form-control" id="nom_service" name="nom_service" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Chef de Service</label>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" id="add_new_chef" name="add_new_chef" onchange="toggleNewChefFields()">
                                <label class="form-check-label" for="add_new_chef">
                                    Ajouter un nouveau Chef de Service
                                </label>
                            </div>
                            <select class="form-select" id="id_chef_service" name="id_chef_service">
                                <option value="">-- Sélectionner un Chef existant --</option>
                                <?php foreach ($chefs as $chef): ?>
                                    <option value="<?= $chef['id'] ?>" data-email="<?= htmlspecialchars($chef['email']) ?>">
                                        <?= htmlspecialchars($chef['nom']) ?> (<?= htmlspecialchars($chef['email']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="new-chef-fields">
                                <div class="mb-3">
                                    <label for="new_chef_nom" class="form-label">Nom complet*</label>
                                    <input type="text" class="form-control" id="new_chef_nom" name="new_chef_nom">
                                </div>
                                <div class="mb-3">
                                    <label for="new_chef_email" class="form-label">Email*</label>
                                    <input type="email" class="form-control" id="new_chef_email" name="new_chef_email">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg me-1"></i> Annuler
                        </button>
                        <button type="submit" name="add_service" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Floating Action Button -->
    <div class="fab" data-bs-toggle="modal" data-bs-target="#addServiceModal">
        <i class="bi bi-plus-lg"></i>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleNewChefFields() {
            const checkbox = document.getElementById('add_new_chef');
            const newChefFields = document.querySelector('.new-chef-fields');
            const select = document.getElementById('id_chef_service');
            
            if (checkbox.checked) {
                newChefFields.classList.add('show-new-chef');
                select.required = false;
                document.getElementById('new_chef_nom').required = true;
                document.getElementById('new_chef_email').required = true;
            } else {
                newChefFields.classList.remove('show-new-chef');
                select.required = true;
                document.getElementById('new_chef_nom').required = false;
                document.getElementById('new_chef_email').required = false;
            }
        }

        // Enhanced confirmation with service details
        document.querySelector('form[action="manage_services.php"]').addEventListener('submit', function(e) {
            const nomService = document.getElementById('nom_service').value;
            const addNewChef = document.getElementById('add_new_chef').checked;
            let chefInfo = "Aucun chef assigné";
            
            if (addNewChef) {
                const chefNom = document.getElementById('new_chef_nom').value || 'Non spécifié';
                const chefEmail = document.getElementById('new_chef_email').value || 'Non spécifié';
                chefInfo = `Nouveau chef: ${chefNom} (${chefEmail})`;
            } else {
                const select = document.getElementById('id_chef_service');
                const selectedOption = select.options[select.selectedIndex];
                if (selectedOption && selectedOption.value) {
                    chefInfo = `Chef existant: ${selectedOption.text}`;
                }
            }
            
            if (!confirm(`Confirmez-vous la création de ce service ?\n\nService: ${nomService}\n${chefInfo}`)) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>