<?php
require_once '../includes/auth.php';
checkPermission('manage_users');
require_once '../config/db.php';

// Get user data for the navbar
$user = $_SESSION['user'];

// Fetch all users from the database
$users = [];
try {
    $stmt = $pdo->query("SELECT id, nom, email, role, permissions FROM users ORDER BY nom");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Erreur lors de la récupération des utilisateurs : " . $e->getMessage();
}

// Handle user selection and form submission
$selected_user = null;
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['user_id'])) {
        // User selection form submitted
        $user_id = $_POST['user_id'];
        try {
            $stmt = $pdo->prepare("SELECT id, nom, email, role, permissions FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $selected_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$selected_user) {
                $error_message = "Utilisateur non trouvé !";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la récupération de l'utilisateur : " . $e->getMessage();
        }
    } elseif (isset($_POST['update_user'])) {
        // Update form submitted
        $user_id = $_POST['update_user_id'];
        $nom = trim($_POST['nom']);
        $email = trim($_POST['email']);
        
        $permissions = '';
if (isset($_POST['permissions']) && is_array($_POST['permissions'])) {
    $permissions = implode(',', $_POST['permissions']);
} else {
            $permissions = '';
        }
        
        if (empty($error_message)) {
            try {
                // Start transaction
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("UPDATE users SET nom = ?, email = ?, permissions = ? WHERE id = ?");
                $stmt->execute([$nom, $email, $permissions, $user_id]);
                
                error_log("Rows affected: " . $stmt->rowCount());
                
                if ($stmt->rowCount() > 0) {
                    $success_message = "Utilisateur mis à jour avec succès !";
                    $pdo->commit();
                    
                    // Refresh the selected user data
                    $stmt = $pdo->prepare("SELECT id, nom, email, role, permissions FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $selected_user = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Refresh the users list
                    $stmt = $pdo->query("SELECT id, nom, email, role, permissions FROM users ORDER BY nom");
                    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $error_message = "Aucune modification effectuée. Vérifiez que vous avez modifié au moins un champ.";
                    $pdo->rollBack();
                }
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error_message = "Erreur lors de la mise à jour de l'utilisateur : " . $e->getMessage();
                error_log("PDO Error: " . $e->getMessage()); // Log detailed error
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier un utilisateur</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: rgb(0, 0, 0);
            --secondary-color: rgb(0, 0, 0);
            --accent-color: #3498db;
            --success-color: #28a745;
            --error-color: #dc3545;
            --warning-color: #f39c12;
            --light-color: #ecf0f1;
            --dark-color: #34495e;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding-top: 70px;
            overflow-x: hidden;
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
        
        /* Alert styles */
        .alert-success {
            background-color: rgba(40, 167, 69, 0.15);
            border-color: rgba(40, 167, 69, 0.3);
            color: var(--success-color);
        }
        
        .alert-danger {
            background-color: rgba(220, 53, 69, 0.15);
            border-color: rgba(220, 53, 69, 0.3);
            color: var(--error-color);
        }
        
        /* Search bar */
        .search-container {
            position: relative;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
        }
        
        .search-container i {
            position: absolute;
            left: 12px;
        }
        
        .search-input {
            padding-left: 40px;
            border-radius: 20px;
        }
        
        /* User cards */
        .users-container {
            max-height: 600px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 10px;
            margin-bottom: 20px;
        }
        
        .user-card {
            transition: all 0.3s;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            position: relative;
        }
        
        .user-card:hover {
            background-color: #f8f9fa;
            border-color: var(--accent-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .user-card.active {
            background-color: #e7f5ff;
            border-color: var(--accent-color);
            border-left: 4px solid var(--accent-color);
        }
        
        .user-card h5 {
            margin-bottom: 5px;
            color: var(--dark-color);
        }
        
        .user-card p {
            margin-bottom: 5px;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .user-card .badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--accent-color);
        }
        
        /* Permissions */
        .permissions-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        
        .permission-item {
            background-color: #f8f9fa;
            border-radius: 4px;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            transition: all 0.2s;
        }
        
        .permission-item:hover {
            background-color: #e9ecef;
        }
        
        /* Form styles */
        .user-form {
            border-top: 1px solid #eee;
            padding-top: 25px;
            margin-top: 25px;
        }
        
        /* Loading spinner */
        .spinner-border {
            width: 1.5rem;
            height: 1.5rem;
            border-width: 0.2em;
        }
        
        /* No results message */
        .no-results {
            text-align: center;
            padding: 30px;
            color: #6c757d;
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
            
            .permissions-container {
                grid-template-columns: 1fr;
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
    <h3><i class="bi bi-pencil-square me-2"></i>Modifier un utilisateur</h3>
        <a href="add_user.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>
    </div>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success mb-4">
            <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>
    
    <div class="mb-4">
        <h5><i class="bi bi-search me-2"></i>Rechercher un utilisateur</h5>
        <div class="search-container ">
            <i class="bi bi-search  "></i>
            <input type="text" id="userSearch" class="form-control search-input" placeholder="Rechercher par nom...">
        </div>
        
        <div class="users-container">
            <form method="POST" id="userSelectForm">
                <div class="row" id="usersList">
                    <?php foreach ($users as $u): ?>
                        <div class="col-md-6 user-item" data-name="<?= strtolower(htmlspecialchars($u['nom'])) ?>">
                            <div class="user-card <?= ($selected_user && $selected_user['id'] == $u['id']) ? 'active' : '' ?>" 
                                 onclick="selectUser(<?= $u['id'] ?>)">
                                <span class="badge rounded-pill"><?= $u['permissions'] ? count(explode(',', $u['permissions'])) : '0' ?> perm.</span>
                                <h5><?= htmlspecialchars($u['nom']) ?></h5>
                                <p><i class="bi bi-envelope me-2"></i><?= htmlspecialchars($u['email']) ?></p>
                                <p><i class="bi bi-person-badge me-2"></i><?= htmlspecialchars($u['role']) ?></p>
                                <input type="radio" name="user_id" value="<?= $u['id'] ?>" 
                                       <?= ($selected_user && $selected_user['id'] == $u['id']) ? 'checked' : '' ?> 
                                       style="display: none;">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div id="noResults" class="no-results" style="display: none;">
                    <i class="bi bi-exclamation-circle fs-1"></i>
                    <h5 class="mt-3">Aucun utilisateur trouvé</h5>
                    <p>Essayez avec un autre terme de recherche</p>
                </div>
            </form>
        </div>
    </div>
    
    <?php if ($selected_user): ?>
        <div class="user-form">
            <h5><i class="bi bi-person-gear me-2"></i>Modifier <?= htmlspecialchars($selected_user['nom']) ?></h5>
            <form method="POST" id="updateUserForm">
                <input type="hidden" name="update_user_id" value="<?= $selected_user['id'] ?>">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nom</label>
                        <input type="text" class="form-control" name="nom" minlength="2" value="<?= htmlspecialchars($selected_user['nom']) ?>" required>

                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($selected_user['email']) ?>" required>

                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Permissions</label>
                    <div id="permissions-error" class="alert alert-warning mb-3" style="display: none;">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>Veuillez sélectionner au moins une permission !
                    </div>
                    <div class="permissions-container">
                        <?php 
                        $all_permissions = [
                            'manage_users' => 'Gérer utilisateurs',
                            'manage_products' => 'Gérer produits',
                            'manage_services' => 'Gérer services',
                            'manage_fournisseurs' => 'Gérer fournisseurs',
                            'manage_commands' => 'Gérer commandes',
                            'manage_inventory' => 'Gérer l\'inventaire',
                            'manage_consoumation' => 'Voir Consoumation',
                            'make_commands' => 'Faire les commandes',
                            'etat_impression' => 'L\'état d\'impression',
                            'report_repairr' => 'Demander une réparation',
                            'etat_reparation' => 'Approuver une réparation'
                        ];
                        
                        $user_permissions = $selected_user['permissions'] ? explode(',', $selected_user['permissions']) : [];
                        ?>
                        
                        <?php foreach ($all_permissions as $value => $label): ?>
                            <div class="permission-item">
                                <input class="form-check-input me-2" type="checkbox" 
                                       name="permissions[]" value="<?= $value ?>" 
                                       id="perm-<?= $value ?>"
                                       <?= in_array($value, $user_permissions) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="perm-<?= $value ?>"><?= $label ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary" name="update_user" id="updateBtn">
                        <span id="updateText"><i class="bi bi-save me-2"></i>Mettre à jour</span>
                        <span id="updateSpinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function selectUser(userId) {
    document.querySelector(`input[value="${userId}"]`).checked = true;
    document.getElementById('userSelectForm').submit();
}

// Search functionality
document.getElementById('userSearch').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const userItems = document.querySelectorAll('.user-item');
    let hasResults = false;
    
    userItems.forEach(item => {
        const userName = item.getAttribute('data-name');
        if (userName.includes(searchTerm)) {
            item.style.display = 'block';
            hasResults = true;
        } else {
            item.style.display = 'none';
        }
    });
    
    document.getElementById('noResults').style.display = hasResults ? 'none' : 'block';
});



// Add animation when selecting a user
document.querySelectorAll('.user-card').forEach(card => {
    card.addEventListener('click', function() {
        document.querySelectorAll('.user-card').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
    });
});
</script>
</body>
</html>