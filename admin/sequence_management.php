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
        header("Location: sequence_management.php");
        exit();
    }

    if ($new_value <= ($current_seq['last_value'] ?? 0)) {
        $_SESSION['error_message'] = "Le nouveau numéro doit être supérieur au numéro actuel (" . (($current_seq['last_value'] ?? 0) + 1) . ")";
        header("Location: sequence_management.php");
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
        header("Location: sequence_management.php");
        exit();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Erreur lors de la mise à jour de la séquence: " . $e->getMessage();
        header("Location: sequence_management.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Numéros d'Inventaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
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
            --font-primary: 'Poppins', sans-serif;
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            font-family: var(--font-primary);
        }
        
        .main-container {
            max-width: 1800px;
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            margin-top: 30px;
            margin-bottom: 30px;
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
        
        .card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .table {
            font-size: 0.9rem;
        }
        
        .table thead th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 500;
            border: none;
        }
        
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(248, 249, 250, 0.5);
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }
        
        .btn {
            font-weight: 500;
            border-radius: 6px;
            padding: 8px 16px;
            transition: all 0.3s;
        }
        
        .badge {
            font-weight: 500;
            padding: 5px 8px;
            border-radius: 50px;
        }
        
        .current-sequence {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--accent-color);
        }
        
        @media (max-width: 768px) {
            .container {
                margin-top: 120px;
                padding: 20px;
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
        <i class="bi bi-123 me-2"></i>Gestion des Numéros d'Inventaire
    </h1>

    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0 d-flex align-items-center">
                        <i class="bi bi-123 me-2"></i> Numéro Courant
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div>
                            <p class="mb-1 text-muted">Prochain numéro disponible:</p>
                            <div class="current-sequence">
                                <?= ($current_seq['last_value'] ?? 0) + 1 ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="mb-1 text-muted">Dernière mise à jour:</p>
                            <p class="mb-0">
                                <?php 
                                $last_update = $pdo->query("SELECT updated_at FROM inventory_sequence ORDER BY id DESC LIMIT 1")->fetchColumn();
                                echo $last_update ? date('d/m/Y H:i', strtotime($last_update)) : 'N/A';
                                ?>
                            </p>
                        </div>
                    </div>
                    
                    <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#setSequenceModal">
                        <i class="bi bi-pencil-square me-1"></i> Modifier le Numéro
                    </button>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0 d-flex align-items-center">
                        <i class="bi bi-info-circle me-2"></i> Instructions
                    </h5>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex align-items-start">
                            <i class="bi bi-1-circle-fill text-primary me-2 mt-1"></i>
                            <span>Le numéro doit toujours être supérieur au numéro actuel</span>
                        </li>
                        <li class="list-group-item d-flex align-items-start">
                            <i class="bi bi-2-circle-fill text-primary me-2 mt-1"></i>
                            <span>Les modifications sont enregistrées dans l'historique</span>
                        </li>
                        <li class="list-group-item d-flex align-items-start">
                            <i class="bi bi-3-circle-fill text-primary me-2 mt-1"></i>
                            <span>Le nouveau numéro sera utilisé pour le prochain produit ajouté</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        

<div class="col-md-6">
    <div class="card h-100">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0 d-flex align-items-center">
                <i class="bi bi-clock-history me-2"></i> Historique des Modifications
            </h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Ancien Numéro</th>
                            <th>Nouveau Numéro</th>
                            <th>Date</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $history = $pdo->query("
                            SELECT 
                                s.id,
                                s.last_value,
                                s.updated_at,
                                s.updated_by,
                                s.notes,
                                u.nom as user_name,
                                (SELECT MAX(last_value) FROM inventory_sequence WHERE id < s.id) as previous_value
                            FROM inventory_sequence s
                            LEFT JOIN users u ON s.user_id = u.id
                            ORDER BY s.id DESC 
                            LIMIT 10
                        ")->fetchAll();
                        
                        foreach ($history as $record): 
                            $old_value = $record['previous_value'] ?? 0;
                            $new_value = $record['last_value'];
                        ?>
                        <tr>
                            <td><?= $old_value ?></td>
                            <td><?= $new_value ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($record['updated_at'])) ?></td>
                            <td><?= htmlspecialchars($record['notes'] ?? '') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
    </div>
</div>

<!-- Set Sequence Modal -->
<div class="modal fade" id="setSequenceModal" tabindex="-1" aria-labelledby="setSequenceModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="setSequenceModalLabel">Définir le Prochain Numéro d'Inventaire</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="sequence_management.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="new_value" class="form-label">Nouveau Numéro d'Inventaire</label>
                        <input type="number" class="form-control" id="new_value" name="new_value" 
                               min="<?= ($current_seq['last_value'] ?? 0) + 1 ?>" 
                               value="<?= ($current_seq['last_value'] ?? 0) + 1 ?>" required>
                        <div class="form-text">Le prochain produit ajouté utilisera ce numéro.</div>
                    </div>
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes (Optionnel)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="update_sequence" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>