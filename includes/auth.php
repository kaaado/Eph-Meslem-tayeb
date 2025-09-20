<?php
session_start();

if (!isset($_SESSION['user'])) {
    header('Location: ../index.php');
    exit();
}

function checkPermission($requiredPermissions) {
    if (!isset($_SESSION['user']['permissions'])) {
        header('Location: ../403.php');
        exit();
    }

    $permissions = explode(',', $_SESSION['user']['permissions']);
    $requiredPermissions = is_array($requiredPermissions) ? $requiredPermissions : [$requiredPermissions];
    
    // Check if at least one required permission exists
    foreach ($requiredPermissions as $perm) {
        if (in_array($perm, $permissions)) {
            return true; // User has at least one required permission
        }
    }
    
    // No required permissions found
    header('Location: ../403.php');
    exit();
}

?>