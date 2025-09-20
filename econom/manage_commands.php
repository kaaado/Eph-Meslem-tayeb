<?php
require_once '../includes/auth.php';
checkPermission('manage_commands');

require_once '../config/db.php';

$user = $_SESSION['user'];

// Fetch all pending orders with service and user info
$stmt = $pdo->query("
    SELECT 
        c.id AS commande_id, 
        c.statut, 
        c.id_service,
        s.nom_service,
        cd.id_produit, 
        cd.quantite AS quantite_request, 
        p.nom_produit,
        p.quantite AS stock_available,
        p.categorie,
        p.inventaire
    FROM commandes c
    JOIN commande_details cd ON c.id = cd.id_commande
    JOIN produits p ON cd.id_produit = p.id
    LEFT JOIN services s ON c.id_service = s.id 
    WHERE c.statut = 'en_attente'
      AND (
          c.id_service IS NULL    
          OR s.status = 'active'     
      )
");

$commands = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group products by command
$grouped_commands = [];
foreach ($commands as $command) {
    $grouped_commands[$command['commande_id']][] = $command;
}

// Handle APPROVE action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['commande_id'])) {
        $commande_id = $_POST['commande_id'];

        try {
            // Start transaction
            $pdo->beginTransaction();

            // Handle APPROVE
            if (isset($_POST['approve'])) {
                $quantites = $_POST['quantite'];
                $observation = $_POST['observation'];
                
                // Prepare statements
                $stmt_check_product = $pdo->prepare("SELECT quantite, inventaire FROM produits WHERE id = :id_produit");
                $stmt_update_quantity = $pdo->prepare("UPDATE produits SET quantite = quantite - :quantite WHERE id = :id_produit");
                
                // First pass: validate all quantities
                foreach ($quantites as $id_produit => $quantite) {
                    $quantite = (int)$quantite;
                    $id_produit = (int)$id_produit;
                    
                    if ($quantite <= 0) continue;
                    
                    // Check product info including inventory tracking status
                    $stmt_check_product->execute(['id_produit' => $id_produit]);
                    $product = $stmt_check_product->fetch(PDO::FETCH_ASSOC);
                    
                    if (!$product) {
                        throw new Exception("Produit non trouvé: $id_produit");
                    }
                    
                    $quantite_approvee = (int)$product['quantite'];
                    $inventaire_tracking = $product['inventaire'] === 'oui';
                    
                    if ($quantite_approvee < $quantite) {
                        throw new Exception("Quantité insuffisante pour le produit ID $id_produit. Disponible: $quantite_approvee, Demandée: $quantite");
                    }
                }

                $last_num_stmt = $pdo->query("SELECT COALESCE(MAX(last_value), 0) FROM inventory_sequence");
                $last_num = (int)$last_num_stmt->fetchColumn();
                $starting_num = $last_num > 0 ? $last_num + 1 : 1;
                
                // Second pass: update quantities and command details
                foreach ($quantites as $id_produit => $quantite) {
                    $quantite = (int)$quantite;
                    $id_produit = (int)$id_produit;
                    // Find the original requested quantity for this product
    $requested_qty = 0;
    foreach ($commands as $cmd) {
        if ($cmd['id_produit'] == $id_produit && $cmd['commande_id'] == $commande_id) {
            $requested_qty = $cmd['quantite_request'];
            break;
        }
    }
    
    if ($quantite > $requested_qty) {
        throw new Exception("La quantité approuvée ne peut pas dépasser la quantité demandée pour le produit ID $id_produit");
    }
                    if ($quantite <= 0) continue;
                    
                    // Check if product has inventory tracking enabled
                    $stmt_check_inventaire = $pdo->prepare("SELECT inventaire FROM produits WHERE id = :id_produit");
                    $stmt_check_inventaire->execute(['id_produit' => $id_produit]);
                    $product = $stmt_check_inventaire->fetch(PDO::FETCH_ASSOC);
                    
                    // Update command details with approved quantity
                    $stmt = $pdo->prepare("UPDATE commande_details 
                        SET quantite_approve = :quantite_approve 
                        WHERE id_commande = :commande_id 
                        AND id_produit = :id_produit
                    ");
                    $stmt->execute([
                        'quantite_approve' => $quantite,
                        'commande_id' => $commande_id,
                        'id_produit' => $id_produit
                    ]);
                    
                    // Update product quantity
                    $stmt_update_quantity->execute([
                        'id_produit' => $id_produit,
                        'quantite' => $quantite
                    ]);
                    
                    if ($product['inventaire'] === 'oui') {
                        // Assign inventory numbers for approved quantity
                        $current_num = $starting_num;
                        for ($i = 0; $i < $quantite; $i++) {
                            $pdo->prepare("INSERT INTO product_inventory_items 
                                (product_id, inventory_number, command_id, availablilaty, reserved_at) 
                                VALUES (?, ?, ?, 'used', NOW())
                            ")->execute([$id_produit, $current_num, $commande_id]);
                            $current_num++;
                        }
                        // Update the last_num for next products
                        $starting_num = $current_num;
                    }
                }

                // Update the sequence to the highest number assigned
                if ($starting_num > 1) {
                    $pdo->prepare("INSERT INTO inventory_sequence (last_value, updated_by, notes) VALUES (?, ?, ?)")
                        ->execute([$starting_num - 1, $user['nom'], "Approved command $commande_id"]);
                }

                // Update command status
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'approuve', observation = :observation WHERE id = :commande_id");
                $stmt->execute([
                    'commande_id' => $commande_id,
                    'observation' => $observation
                ]);

                $pdo->commit();
                $_SESSION['message'] = "La commande a été approuvée avec succès.";
                header("Location: manage_commands.php");
                exit();
            }
            // Handle REFUSE
            elseif (isset($_POST['refuse'])) {
                $observation = $_POST['observation']; 
            
                $stmt = $pdo->prepare("UPDATE commandes SET statut = 'refusee', observation = :observation WHERE id = :commande_id");
                $stmt->execute([
                    'commande_id' => $commande_id,
                    'observation' => $observation
                ]);

                $pdo->commit();
                $_SESSION['message_err'] = "La commande a été refusée avec succès.";
                header("Location: manage_commands.php");
                exit();
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Erreur : " . $e->getMessage();
            header("Location: manage_commands.php");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = $e->getMessage();
            header("Location: manage_commands.php");
            exit();
        }
    } else {
        $_SESSION['error'] = "ID de commande manquant.";
        header("Location: manage_commands.php");
        exit();
    }
}

// Display messages from session (if any)
$message = $_SESSION['message'] ?? null;
$message_err = $_SESSION['message_err'] ?? null;
$error = $_SESSION['error'] ?? null;

// Clear messages after displaying
unset($_SESSION['message_err']);
unset($_SESSION['message']);
unset($_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les Commandes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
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
            font-family: var(--font-primary);
            background-color: #f8fafc;
            color: #333;
            padding-top: 80px;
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
            transform: translateY(-2px);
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
            transform: translateY(-2px);
        }
        
        .navbar-custom .dropdown-menu {
            background-color: var(--secondary-color);
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .navbar-custom .dropdown-item {
            color: rgba(255,255,255,0.8);
            transition: all 0.2s;
        }
        
        .navbar-custom .dropdown-item:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateX(5px);
        }
        
        /* Main Content */
        .container {
            max-width: 1400px;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-top: 30px;
            margin-bottom: 30px;
        }
        
        .card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-weight: 600;
        }
        
        .table {
            font-size: 0.9rem;
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: 500;
        }
        
        .badge {
            font-weight: 500;
            padding: 5px 10px;
            border-radius: 50px;
        }
        
        .btn {
            font-weight: 500;
            border-radius: 6px;
            padding: 8px 16px;
            transition: all 0.3s;
        }
        
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .btn-success:hover, .btn-danger:hover {
            transform: translateY(-2px);
            opacity: 0.9;
        }
        
        .alert {
            border-radius: 8px;
            padding: 15px;
        }
        
        .stock-low {
            color: var(--danger-color);
            font-weight: 600;
        }
        
        .stock-warning {
            color: var(--warning-color);
        }
        
        .stock-ok {
            color: var(--success-color);
        }
        
        .form-control {
            border-radius: 6px;
            padding: 8px 12px;
        }
        
        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        
        /* Responsive adjustments */
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
            
            .container {
                padding: 20px;
                margin-top: 15px;
            }
            
            .table-responsive {
                overflow-x: auto;
            }
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.3s ease-out;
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

<div class="container fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0 d-flex align-items-center">
            <i class="bi bi-cart-check me-2"></i> Commandes en Attente
        </h3>
        <a href="product_approve.php" class="btn btn-primary">
            <i class="bi bi-check-circle me-1"></i> Voir commandes approuvées
        </a>
    </div>
    
    <?php if (isset($message)): ?>
        <div class="alert alert-success d-flex align-items-center">
            <i class="bi bi-check-circle-fill me-2"></i>
            <?= $message ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($message_err)): ?>
        <div class="alert alert-danger d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= $message_err ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-danger d-flex align-items-center">
            <i class="bi bi-x-circle-fill me-2"></i>
            <?= $error ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($grouped_commands)): ?>
        <div class="text-center py-5">
            <i class="bi bi-cart-x fs-1 text-muted"></i>
            <h5 class="mt-3 text-muted">Aucune commande en attente</h5>
            <p class="text-muted">Toutes les commandes ont été traitées.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($grouped_commands as $commande_id => $products): ?>
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0 d-flex align-items-center">
                    <i class="bi bi-cart me-2"></i> Commande #<?= $commande_id ?>
                </h5>
                <div>
                    <span class="badge bg-secondary me-2">
                        <i class="bi bi-building me-1"></i> <?= htmlspecialchars($products[0]['nom_service'] ?? 'N/A') ?>
                    </span>
                    <span class="badge bg-warning text-dark">
                        <i class="bi bi-clock-history me-1"></i> En attente
                    </span>
                </div>
            </div>
            
            <div class="card-body">
                <form method="POST" action="">
                    <input type="hidden" name="commande_id" value="<?= $commande_id ?>">
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Produit</th>
                                    <th>Catégorie</th>
                                    <th>Demandée</th>
                                    <th>Disponible</th>
                                    <th>Approuver</th>
                                    <th>Observation</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): 
                                    $stock_class = '';
                                    if ($product['stock_available'] <= 0) {
                                        $stock_class = 'stock-low';
                                    } elseif ($product['stock_available'] < $product['quantite_request']) {
                                        $stock_class = 'stock-warning';
                                    } else {
                                        $stock_class = 'stock-ok';
                                    }
                                ?>
                                    <tr>
                                        <td><?= $product['id_produit'] ?></td>
                                        <td><?= htmlspecialchars($product['nom_produit']) ?></td>
                                        <td><?= htmlspecialchars($product['categorie']) ?></td>
                                        <td><?= $product['quantite_request'] ?></td>
                                        <td class="<?= $stock_class ?>">
                                            <?= $product['stock_available'] ?>
                                            <?php if ($stock_class == 'stock-low'): ?>
                                                <i class="bi bi-exclamation-triangle-fill ms-1 text-danger"></i>
                                            <?php elseif ($stock_class == 'stock-warning'): ?>
                                                <i class="bi bi-exclamation-circle-fill ms-1 text-warning"></i>
                                            <?php endif; ?>
                                        </td>
                                       <td>
    <input type="number" 
           name="quantite[<?= $product['id_produit'] ?>]" 
           value="<?= $product['quantite_request'] ?>"
           min="0"
           max="<?= $product['quantite_request'] ?>"
           class="form-control"
           style="width: 80px;"
           title="Max: <?= $product['quantite_request'] ?>">
</td>
                                        <td>
                                            <input type="text" 
                                                   name="observation" 
                                                   placeholder="Observation..."
                                                   class="form-control">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-3 mt-4">
                        <button type="submit" name="refuse" class="btn btn-danger">
                            <i class="bi bi-x-circle me-1"></i> Refuser
                        </button>
                        <button type="submit" name="approve" class="btn btn-success">
                            <i class="bi bi-check-circle me-1"></i> Approuver
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Highlight low stock items and validate quantities
    document.querySelectorAll('input[type="number"]').forEach(input => {
        input.addEventListener('change', function() {
            const max = parseInt(this.getAttribute('max'));
            const value = parseInt(this.value);
            
            if (value > max) {
                alert('La quantité approuvée ne peut pas dépasser la quantité demandée (' + max + ')');
                this.value = max;
            }
        });
    });
});
</script>
</body>
</html>