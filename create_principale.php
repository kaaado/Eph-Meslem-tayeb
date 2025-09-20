<?php
require_once 'config/db.php';

// Liste des rôles et leurs permissions
$role_permissions = [
    'admin' => [
        'manage_users',
        'manage_products',
        'manage_inventory',
        'statique',
        'manage_consoumation',
        'make_commands',
        'report_repairr',
        'manage_fournisseurs',
        'manage_commands',
        'etat_impression',
        'manage_services',
        'etat_reparation',
    ],
    'chefservice' => [
        'make_commands',
        'report_repairr',
    ],
    'econom' => [
        'manage_fournisseurs',
        'manage_commands',
        'etat_impression',
        'manage_services',
        'statique',
    ],
    'secretaire' => [
        'etat_impression',
    ],
    'maintenance' => [
        'etat_reparation',
    ],
];

// Noms lisibles par rôle
$role_names = [
    'admin' => 'Admin principal',
    'chefservice' => 'Chef de service principal',
    'econom' => 'Économe principal',
    'secretaire' => 'Secrétaire principal',
    'maintenance' => 'Agent de maintenance principal',
];

// Emails par rôle
$role_emails = [
    'admin' => 'admin@gmail.com',
    'chefservice' => 'chefservice@gmail.com',
    'econom' => 'econom@gmail.com',
    'secretaire' => 'sec@gmail.com',
    'maintenance' => 'ing@gmail.com',
];

// Mot de passe par défaut
$password_plain = 'admin123';
$password_hashed = password_hash($password_plain, PASSWORD_DEFAULT);

// Insertion dans la base de données
try {
    $stmt = $pdo->prepare("INSERT INTO users (nom, email, mot_de_passe, role, permissions) VALUES (?, ?, ?, ?, ?)");

    foreach ($role_permissions as $role => $permissions_array) {
        $nom = $role_names[$role];
        $email = $role_emails[$role];
        $permissions = implode(',', $permissions_array);

        $stmt->execute([$nom, $email, $password_hashed, $role, $permissions]);

        echo "✅ Utilisateur '$nom' créé avec succès. Email : $email | Mot de passe : $password_plain<br>";
    }
} catch (PDOException $e) {
    echo "❌ Erreur : " . $e->getMessage();
}
?>
