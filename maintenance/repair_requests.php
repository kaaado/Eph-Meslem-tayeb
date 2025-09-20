<?php
require_once '../includes/auth.php';
checkPermission( ['manage_commands','etat_reparation']);



require_once '../config/db.php';

$user = $_SESSION['user'];

// Initialize filter variables
$filter_date = false;
$date_debut = null;
$date_fin = null;
$filter_status = $_GET['status'] ?? 'all';

// Check if date filter is applied
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter'])) {
    $filter_date = isset($_POST['filter_date']) && $_POST['filter_date'] === 'on';
    
    if ($filter_date) {
        $date_debut = $_POST['date_debut'] ?? null;
        $date_fin = $_POST['date_fin'] ?? null;
        
        if ($date_debut && $date_fin) {
            $date_debut .= ' 00:00:00';
            $date_fin .= ' 23:59:59';
            
            if (strtotime($date_debut) > strtotime($date_fin)) {
                $temp = $date_debut;
                $date_debut = $date_fin;
                $date_fin = $temp;
            }
        } else {
            $filter_date = false;
        }
    }
}

// In your POST handling section:
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_reparation'])) {
     $id_reparation = $_POST['id_reparation'] ?? null;
    $action = $_POST['action'] ?? null;
    $entreprise = trim($_POST['entreprise'] ?? '');
    $raison_refus = trim($_POST['raison_refus'] ?? '');
    $prix = $_POST['prix'] ?? null;
    $date_intervention = $_POST['date_intervention'] ?? null;

    try {
        $pdo->beginTransaction();

        if ($action == 'terminer' && $id_reparation) {
            $update_stmt = $pdo->prepare("UPDATE reparations SET statut = 'terminee' WHERE id = ?");
            $update_stmt->execute([$id_reparation]);
        }
        elseif ($action == 'accepter' && $id_reparation) {
            $update_stmt = $pdo->prepare("UPDATE reparations SET statut = 'en_cours' WHERE id = ?");
            $update_stmt->execute([$id_reparation]);
        }
        elseif ($action == 'deleguer' && $id_reparation) {
            if (empty($entreprise) || empty($prix) || empty($date_intervention)) {
                throw new Exception("Tous les champs pour la délégation sont requis");
            }
            
            // Insert into entreprises table
            $insert_stmt = $pdo->prepare("INSERT INTO entreprises (nom_entreprise, prix, date_intervention, id_reparation) VALUES (?, ?, ?, ?)");
            $insert_stmt->execute([$entreprise, $prix, $date_intervention, $id_reparation]);
            $id_entreprise = $pdo->lastInsertId();
            
            // Update reparations table
            $update_stmt = $pdo->prepare("UPDATE reparations SET statut = 'en_cours', id_entreprise = ? WHERE id = ?");
            $update_stmt->execute([$id_entreprise, $id_reparation]);
        }
        elseif ($action == 'refuser' && $id_reparation) {
            if (empty($raison_refus)) {
                throw new Exception("La raison du refus est requise");
            }
            $update_stmt = $pdo->prepare("UPDATE reparations SET statut = 'rejected', raison_refus = ? WHERE id = ?");
            $update_stmt->execute([$raison_refus, $id_reparation]);
        }
        elseif ($action == 'non_reparable' && $id_reparation) {
    $repair_stmt = $pdo->prepare("
        SELECT id_service, id_user, id_produit, numero_inventaire , id AS id_reparation
        FROM reparations 
        WHERE id = ?
    ");
    $repair_stmt->execute([$id_reparation]);
    $repair_data = $repair_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$repair_data) {
        throw new Exception("Reparation data not found");
    }
    
    // Update the reparation status
    $update_stmt = $pdo->prepare("UPDATE reparations SET statut = 'non_reperable', reforme = 1 WHERE id = ?");
    $update_stmt->execute([$id_reparation]);
    
    // Insert into reforme table
    $insert_reforme = $pdo->prepare("
        INSERT INTO reforme 
        (id_service, id_user, id_produit, id_reparation, date_reforme, numero_inventaire) 
        VALUES (?, ?, ?, ?, CURRENT_DATE, ?)
    ");
    $insert_reforme->execute([
        $repair_data['id_service'],
        $repair_data['id_user'],
        $repair_data['id_produit'],
        $repair_data['id_reparation'],
        $repair_data['numero_inventaire']
    ]);
}

        $pdo->commit();
        $_SESSION['message'] = "Action effectuée avec succès";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Erreur: " . $e->getMessage();
    }

    header("Location: repair_requests.php");
    exit();
}

// Base query
$sql = "
    SELECT 
        r.*, 
        e.nom_entreprise, 
        e.prix, 
        e.date_intervention,
        CASE 
            WHEN r.id_service IS NULL THEN 'Unknown'
            ELSE s.status
        END AS service_status
    FROM reparations r
    LEFT JOIN entreprises e ON r.id_entreprise = e.id
    LEFT JOIN services s ON r.id_service = s.id  
    WHERE 
        ((r.id_service IS NULL) OR
        (r.id_service IS NOT NULL AND s.status = 'active'))
";

// Add status filter
if ($filter_status !== 'all') {
    $sql .= " AND r.statut = :status";
}

// Add date filter if applied
if ($filter_date && $date_debut && $date_fin) {
    $sql .= " AND r.date_signalement BETWEEN :date_debut AND :date_fin";
}

$sql .= " ORDER BY r.date_signalement DESC";

$stmt = $pdo->prepare($sql);

// Bind parameters
if ($filter_status !== 'all') {
    $stmt->bindParam(':status', $filter_status);
}
if ($filter_date && $date_debut && $date_fin) {
    $stmt->bindParam(':date_debut', $date_debut);
    $stmt->bindParam(':date_fin', $date_fin);
}

$stmt->execute();
$reparations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all names at once to minimize queries
$produits = $pdo->query("SELECT id, nom_produit FROM produits")->fetchAll(PDO::FETCH_KEY_PAIR);

$sql = "SELECT id, nom_service FROM services WHERE status = 'active'";
$services = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$users = $pdo->query("SELECT id, nom FROM users")->fetchAll(PDO::FETCH_KEY_PAIR);

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>consultation des Réclamations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<style>
    :root {
        --primary-color:rgb(0, 0, 0);
        --secondary-color:rgb(0, 0, 0);
        --accent-color: #3498db;
        --success-color: #2ecc71;
        --warning-color: #f39c12;
        --danger-color: #e74c3c;
        --light-color: #ecf0f1;
        --dark-color: #34495e;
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
        max-width: 1600px;
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 0 15px rgba(0,0,0,0.05);
        margin-top: 150px;
        margin-bottom: 30px;
    }
    .dropdown-item {
        color: white;
    }

    .dropdown-item:hover {
        color: black;
    }
    
    .btn.active {
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
    }
    
    /* Status filter buttons */
    .status-filter {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }
    
    .status-filter .btn {
        border-radius: 20px;
        padding: 5px 15px;
        font-size: 0.85rem;
        transition: all 0.2s;
    }
    
    .status-filter .btn:hover {
        transform: translateY(-2px);
    }
    
    .status-filter .btn.active {
        font-weight: bold;
        transform: translateY(-2px);
    }
    
    .btn-en_attente {
        background-color: #6c757d;
        color: white;
    }
    
    .btn-en_cours {
        background-color: #0d6efd;
        color: white;
    }
    
    .btn-terminee {
        background-color: #198754;
        color: white;
    }
    
    .btn-rejected {
        background-color: #dc3545;
        color: white;
    }
    
    .btn-non_reperable {
        background-color: #212529;
        color: white;
    }
    
    .btn-all {
        background-color: #6f42c1;
        color: white;
    }
    
    /* Filter card */
    .filter-card {
        margin-bottom: 20px;
        border-left: 4px solid var(--accent-color);
        padding: 20px;
        background-color: #f8f9fa;
        border-radius: 8px;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .status-filter {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .container {
            margin-top: 120px;
            padding: 15px;
        }
    }
</style>
<body class="bg-light">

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
        <h3 class="section-title">
            <i class="bi bi-list-check me-2"></i>Liste de consultation des réclamations
        </h3>
        <div>
              <a href="print_repair.php?status=<?= $filter_status ?><?= $filter_date ? '&filter_date=on&date_debut='.htmlspecialchars(substr($date_debut, 0, 10)).'&date_fin='.htmlspecialchars(substr($date_fin, 0, 10)) : '' ?>" class="btn btn-primary me-2">
    <i class="bi bi-printer me-1"></i> Imprimer Fiche
</a>
        <a href="make_repair.php" class="btn btn-danger">
            <i class="bi bi-plus-circle"></i> Nouvelle Réparation
        </a>
        </div>
    </div>

    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success"><?= $_SESSION['message'] ?></div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Status Filter -->
    <div class="status-filter mb-4">
        <a href="repair_requests.php?status=all<?= $filter_date ? '&filter_date=on&date_debut='.substr($date_debut, 0, 10).'&date_fin='.substr($date_fin, 0, 10) : '' ?>" 
           class="btn btn-all <?= $filter_status === 'all' ? 'active' : '' ?>">
            <i class="bi bi-collection"></i> Tous
        </a>
        <a href="repair_requests.php?status=en_attente<?= $filter_date ? '&filter_date=on&date_debut='.substr($date_debut, 0, 10).'&date_fin='.substr($date_fin, 0, 10) : '' ?>" 
           class="btn btn-en_attente <?= $filter_status === 'en_attente' ? 'active' : '' ?>">
            <i class="bi bi-hourglass"></i> En attente
        </a>
        <a href="repair_requests.php?status=en_cours<?= $filter_date ? '&filter_date=on&date_debut='.substr($date_debut, 0, 10).'&date_fin='.substr($date_fin, 0, 10) : '' ?>" 
           class="btn btn-en_cours <?= $filter_status === 'en_cours' ? 'active' : '' ?>">
            <i class="bi bi-tools"></i> En cours
        </a>
        <a href="repair_requests.php?status=terminee<?= $filter_date ? '&filter_date=on&date_debut='.substr($date_debut, 0, 10).'&date_fin='.substr($date_fin, 0, 10) : '' ?>" 
           class="btn btn-terminee <?= $filter_status === 'terminee' ? 'active' : '' ?>">
            <i class="bi bi-check-circle"></i> Terminée
        </a>
        <a href="repair_requests.php?status=rejected<?= $filter_date ? '&filter_date=on&date_debut='.substr($date_debut, 0, 10).'&date_fin='.substr($date_fin, 0, 10) : '' ?>" 
           class="btn btn-rejected <?= $filter_status === 'rejected' ? 'active' : '' ?>">
            <i class="bi bi-x-circle"></i> Rejetée
        </a>
        <a href="repair_requests.php?status=non_reperable<?= $filter_date ? '&filter_date=on&date_debut='.substr($date_debut, 0, 10).'&date_fin='.substr($date_fin, 0, 10) : '' ?>" 
           class="btn btn-non_reperable <?= $filter_status === 'non_reperable' ? 'active' : '' ?>">
            <i class="bi bi-trash"></i> Non réparable
        </a>
    </div>

    <!-- Date Filter Form -->
    <form action="repair_requests.php?status=<?= $filter_status ?>" method="POST" class="card filter-card mb-4">
        <h5 class="mb-3 d-flex align-items-center">
            <i class="bi bi-funnel me-2"></i> Filtres de date
        </h5>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="filter_date" name="filter_date" <?= $filter_date ? 'checked' : '' ?>>
                    <label class="form-check-label" for="filter_date">
                        <i class="bi bi-calendar-range me-1"></i> Filtrer par Date
                    </label>
                </div>
            </div>
            
            <div class="col-md-4" id="date-filters" style="<?= $filter_date ? '' : 'display:none;' ?>">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Date début</label>
                    <input type="date" name="date_debut" class="form-control" 
                           value="<?= $date_debut ? htmlspecialchars(substr($date_debut, 0, 10)) : '' ?>" 
                           id="date_debut"
                           onchange="updateDateConstraints()">
                </div>
            </div>
            <div class="col-md-4" id="date-filters-end" style="<?= $filter_date ? '' : 'display:none;' ?>">
                <div>
                    <label class="form-label fw-semibold">Date fin</label>
                    <input type="date" name="date_fin" class="form-control" 
                           value="<?= $date_fin ? htmlspecialchars(substr($date_fin, 0, 10)) : '' ?>"
                           id="date_fin"
                           onchange="updateDateConstraints()">
                </div>
            </div>
        </div>
        <div class="mt-3">
            <button type="submit" name="filter" class="btn btn-primary">
                <i class="bi bi-funnel me-1"></i> Appliquer les Filtres
            </button>
            <?php if ($filter_date): ?>
                <a href="repair_requests.php?status=<?= $filter_status ?>" class="btn btn-outline-secondary ms-2">
                    <i class="bi bi-x-circle me-1"></i> Réinitialiser
                </a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($reparations)): ?>
        <div class="alert alert-info">Aucune consultation de réclamations trouvée avec les critères sélectionnés.</div>
    <?php else: ?>
        <div class="table-responsive">
              <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Numéro d'Inventaire</th>
                    <th>Produit</th>
                    <th>Service</th>
                    <th>Signaleur</th>
                    <th>Description</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Entreprise</th>
                    <th>Prix</th>
                    <th>Date Intervention</th>
                    <th>Réformé</th>
                    <th>Raison Refus</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reparations as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['numero_inventaire']) ?></td>
                        <td><?= htmlspecialchars($produits[$r['id_produit']] ?? 'Unknown') ?></td>
                        <td>
                <?php 
                    $stmt_r = $pdo->prepare("SELECT nom_service FROM services WHERE id = ? AND status = 'active'");
                    $stmt_r->execute([$r['id_service']]);
                    $serviceName = $stmt_r->fetchColumn();
                    echo htmlspecialchars($serviceName ?: 'Unknown');
                ?>
            </td>
                        <td><?= htmlspecialchars($users[$r['id_user']] ?? 'Unknown') ?></td>
                        <td><?= nl2br(htmlspecialchars($r['description'])) ?></td>
                        <td><?= $r['date_signalement'] ?></td>
                        <td>
                            <?php
                                $badge = [
                                    'en_attente' => 'secondary',
                                    'en_cours'   => 'primary',
                                    'terminee'   => 'success',
                                    'rejected'   => 'danger',
                                    'non_reperable' => 'dark'
                                ];
                                
                                $statut = $r['statut'] ?? 'en_attente';
                                $badge_class = $badge[$statut] ?? 'light';
                                echo "<span class='badge bg-{$badge_class}'>{$statut}</span>";
                            ?>
                        </td>
                        <td><?= htmlspecialchars($r['nom_entreprise'] ?? '-') ?></td>
                        <td><?= $r['prix'] ? htmlspecialchars($r['prix']) . ' DZD' : '-' ?></td>
                        <td><?= $r['date_intervention'] ?? '-' ?></td>
                        <td><?= $r['reforme'] ? 'Oui' : 'Non' ?></td>
                        <td><?= htmlspecialchars($r['raison_refus'] ?? '-') ?></td>
<td>
    <?php if ($r['statut'] == 'en_attente'): ?>
        <div class="d-flex flex-column gap-2">
            <!-- Parent Buttons Container (shown by default) -->
            <div id="parentButtons<?= $r['id'] ?>">
                <!-- Parent Accept Button -->
                <button type="button" class="btn btn-sm btn-primary w-100 mb-1" 
                        onclick="showOptions('<?= $r['id'] ?>', 'acceptOptions')">
                    <i class="bi bi-check-circle"></i> Accepter
                </button>
                
                <!-- Parent Refuse Button -->
                <button type="button" class="btn btn-sm btn-danger w-100" 
                        onclick="showOptions('<?= $r['id'] ?>', 'refuseOptions')">
                    <i class="bi bi-x-circle"></i> Refuser
                </button>
            </div>
            
            <!-- Accept Options (hidden by default) -->
            <div id="acceptOptions<?= $r['id'] ?>" style="display:none;">
                <div class="d-flex flex-column gap-2 mt-2">
                    <!-- Internal Repair -->
                    <form method="POST" action="repair_requests.php">
                        <input type="hidden" name="id_reparation" value="<?= $r['id'] ?>">
                        <button name="action" value="accepter" class="btn btn-sm btn-primary w-100">
                            <i class="bi bi-wrench"></i> Réparation interne
                        </button>
                    </form>

                    <!-- External Repair with modal -->
                    <button type="button" class="btn btn-sm btn-warning w-100" data-bs-toggle="modal" data-bs-target="#delegateModal<?= $r['id'] ?>">
                        <i class="bi bi-building"></i> Réparation externe
                    </button>
                    
                    <!-- Back button -->
                    <button type="button" class="btn btn-sm btn-outline-secondary w-100" 
                            onclick="resetOptions('<?= $r['id'] ?>')">
                        <i class="bi bi-arrow-left"></i> Retour
                    </button>
                </div>
            </div>

            <!-- Refuse Options (hidden by default) -->
            <div id="refuseOptions<?= $r['id'] ?>" style="display:none;">
                <div class="d-flex flex-column gap-2 mt-2">
                    <!-- Reject Form -->
                    <form method="POST" action="repair_requests.php">
                        <input type="hidden" name="id_reparation" value="<?= $r['id'] ?>">
                        <input type="text" name="raison_refus" class="form-control" placeholder="Raison du refus" required>
                        <button name="action" value="refuser" class="btn btn-sm btn-danger w-100 mt-2">
                            <i class="bi bi-x-circle"></i> Confirmer refus
                        </button>
                    </form>
                    
                    <!-- Non Reparable Form -->
                    <form method="POST" action="repair_requests.php">
                        <input type="hidden" name="id_reparation" value="<?= $r['id'] ?>">
                        <button name="action" value="non_reparable" class="btn btn-sm btn-dark w-100">
                            <i class="bi bi-trash"></i> Non réparable
                        </button>
                    </form>
                    
                    <!-- Back button -->
                    <button type="button" class="btn btn-sm btn-outline-secondary w-100" 
                            onclick="resetOptions('<?= $r['id'] ?>')">
                        <i class="bi bi-arrow-left"></i> Retour
                    </button>
                </div>
            </div>

            <!-- Delegate Modal -->
            <div class="modal fade" id="delegateModal<?= $r['id'] ?>" tabindex="-1" aria-labelledby="delegateModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="delegateModalLabel">Déléguer la réparation</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST" action="repair_requests.php">
                            <div class="modal-body">
                                <input type="hidden" name="id_reparation" value="<?= $r['id'] ?>">
                                <div class="mb-3">
                                    <label for="entreprise" class="form-label">Nom de l'entreprise</label>
                                    <input type="text" class="form-control" id="entreprise" name="entreprise" required>
                                </div>
                                <div class="mb-3">
                                    <label for="prix" class="form-label">Prix (DZD)</label>
                                    <input type="number" class="form-control" id="prix" name="prix" required>
                                </div>
                                <div class="mb-3">
                                    <label for="date_intervention" class="form-label">Date d'intervention</label>
                                    <input type="date" class="form-control" id="date_intervention" name="date_intervention" required>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                <button type="submit" name="action" value="deleguer" class="btn btn-primary">Confirmer</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($r['statut'] == 'en_cours'): ?>
        <!-- Complete Form - Changes status to 'terminee' -->
        <form method="POST" action="repair_requests.php">
            <input type="hidden" name="id_reparation" value="<?= $r['id'] ?>">
            <button name="action" value="terminer" class="btn btn-sm btn-success">
                <i class="bi bi-check-all"></i> Terminer
            </button>
        </form>
    <?php else: ?>
        <span class="text-muted">Action déjà effectuée</span>
    <?php endif; ?>
</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function updateDateConstraints() {
        const dateDebut = document.getElementById('date_debut');
        const dateFin = document.getElementById('date_fin');
        
        if (dateDebut && dateFin) {
            if (dateFin.value) {
                dateDebut.max = dateFin.value;
            }
            
            if (dateDebut.value) {
                dateFin.min = dateDebut.value;
            }
            
            if (dateDebut.value && dateFin.value && dateDebut.value > dateFin.value) {
                dateFin.value = dateDebut.value;
            }
        }
    }

    document.getElementById('filter_date').addEventListener('change', function() {
        var dateFilters = document.getElementById('date-filters');
        var dateFiltersEnd = document.getElementById('date-filters-end');
        if (this.checked) {
            dateFilters.style.display = '';
            dateFiltersEnd.style.display = '';
            dateFilters.querySelectorAll('input').forEach(input => input.required = true);
            updateDateConstraints(); 
        } else {
            dateFilters.style.display = 'none';
            dateFiltersEnd.style.display = 'none';
            dateFilters.querySelectorAll('input').forEach(input => input.required = false);
        }
    });
    
    // Initialize date constraints on page load
    document.addEventListener('DOMContentLoaded', function() {
        updateDateConstraints();
    });
        function showOptions(id, optionType) {
        // Hide parent buttons
        document.getElementById('parentButtons' + id).style.display = 'none';
        // Show the selected options
        document.getElementById(optionType + id).style.display = 'block';
    }
    
    function resetOptions(id) {
        // Hide all options
        document.getElementById('acceptOptions' + id).style.display = 'none';
        document.getElementById('refuseOptions' + id).style.display = 'none';
        // Show parent buttons
        document.getElementById('parentButtons' + id).style.display = 'block';
    }
</script>
</body>
</html>