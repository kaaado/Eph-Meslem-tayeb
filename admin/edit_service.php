<?php
require_once '../includes/auth.php';
checkPermission('manage_services');
require_once '../config/db.php';

// Get user data for the navbar
$user = $_SESSION['user'];

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Fetch the service details
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        die("Service introuvable.");
    }

    // Fetch the list of chefs
    $stmt_chefs = $pdo->prepare("SELECT id, nom, email FROM users");
    $stmt_chefs->execute();
    $chefs = $stmt_chefs->fetchAll(PDO::FETCH_ASSOC);

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nom_service = $_POST['nom_service'];
        $id_chef_service = $_POST['id_chef_service'] ?? null;

        try {
            $stmt_update = $pdo->prepare("UPDATE services SET nom_service = ?, id_chef_service = ? WHERE id = ?");
            $stmt_update->execute([$nom_service, $id_chef_service, $id]);
            header("Location: manage_services.php");
            exit();
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    }
} else {
    die("ID de service manquant.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier le Service</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color:rgb(0, 0, 0);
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
        
        /* Main Content */
        .container {
            max-width: 800px;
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
            transition: all 0.3s;
        }
        
        .form-control:focus {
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
        
        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }
        
        .alert {
            border-radius: 4px;
            padding: 12px 15px;
        }
        
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 16px 12px;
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
    <h3>Modifier le Service</h3>

    <?php if (isset($error_message)): ?>
        <div class="alert alert-danger"><?= $error_message ?></div>
    <?php endif; ?>

    <form action="edit_service.php?id=<?= $id ?>" method="POST">
        <div class="mb-3">
            <label class="form-label">Nom du Service</label>
            <input type="text" name="nom_service" class="form-control" value="<?= htmlspecialchars($service['nom_service']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Chef de Service</label>
            <select name="id_chef_service" class="form-control">
                <option value="">-- Aucun --</option>
                <?php foreach ($chefs as $chef): ?>
                    <option value="<?= $chef['id'] ?>" <?= $chef['id'] == $service['id_chef_service'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($chef['nom']) ?> (<?= htmlspecialchars($chef['email']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="manage_services.php" class="btn btn-secondary">Annuler</a>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>