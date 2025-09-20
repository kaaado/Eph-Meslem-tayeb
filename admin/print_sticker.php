<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
checkPermission('manage_inventory');



$id = (int)$_GET['id'];

if (!$id) die("Numéro d'inventaire introuvable.");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sticker</title>
    <style>
        @page {
            size: 88mm 18mm;
            margin: 0;
        }
        body {
            margin: 0;
            padding: 0;
            width: 88mm;
            height: 18mm;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .sticker {
            font: bold 20pt Arial;
            text-align: center;
            transform: scale(1.2);
        }
    </style>
    <script>
        window.onload = function() {
            setTimeout(() => {
                window.print();
                setTimeout(() => window.close(), 100);
            }, 100);
        };
    </script>
</head>
<body>
    <div class="sticker"><?= htmlspecialchars($id) ?></div>
</body>
</html>