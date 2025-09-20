<?php
session_start();
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['mot_de_passe'])) {
        // Check if user is a service chief with inactive service
        $stmt = $pdo->prepare("SELECT * FROM services WHERE id_chef_service = ? AND status = 'inactive'");
        $stmt->execute([$user['id']]);
        $inactive_service = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($inactive_service) {
            $error = "Le service est inactif pour le moment. Veuillez contacter l'administration.";
        } else {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'nom' => $user['nom'],
                'email' => $user['email'],
                'role' => $user['role'],
                'permissions' => $user['permissions']
            ];
            
            header("Location: dashboard.php");
            exit();
        }
    } else {
        $error = "Email ou mot de passe incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Système Hospitalier</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        :root {
            --hospital-blue: #0d6efd;
            --hospital-teal: #20c997;
            --hospital-purple: #6f42c1;
            --hospital-pink: #d63384;
            --hospital-light: #f8f9fa;
            --hospital-dark: #212529;
        }
        
        body {
            background: linear-gradient(135deg, rgba(19, 83, 110, 0.9), rgba(13, 110, 253, 0.7));
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow: hidden;
        }
        
        .medical-icon {
            position: absolute;
            opacity: 0.15;
            z-index: 0;
            filter: drop-shadow(0 0 5px rgba(255,255,255,0.3));
            animation: float 8s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { 
                transform: translateY(0) rotate(0deg) scale(1); 
            }
            25% { 
                transform: translateY(-30px) rotate(5deg) scale(1.05); 
            }
            50% { 
                transform: translateY(0) rotate(0deg) scale(1); 
            }
            75% { 
                transform: translateY(30px) rotate(-5deg) scale(0.95); 
            }
        }
        
        .icon-1 { top: 10%; left: 5%; font-size: 4rem; color: var(--hospital-blue); animation-delay: 0s; }
        .icon-2 { top: 15%; right: 8%; font-size: 5rem; color: var(--hospital-teal); animation-delay: 1s; }
        .icon-3 { top: 70%; left: 7%; font-size: 6rem; color: var(--hospital-purple); animation-delay: 2s; }
        .icon-4 { top: 75%; right: 5%; font-size: 4.5rem; color: var(--hospital-pink); animation-delay: 3s; }
        .icon-5 { top: 30%; left: 20%; font-size: 5.5rem; color: var(--hospital-teal); animation-delay: 4s; }
        .icon-6 { top: 25%; right: 20%; font-size: 4rem; color: var(--hospital-blue); animation-delay: 5s; }
        .icon-7 { top: 60%; left: 25%; font-size: 5rem; color: var(--hospital-pink); animation-delay: 6s; }
        .icon-8 { top: 65%; right: 25%; font-size: 6rem; color: var(--hospital-purple); animation-delay: 7s; }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(13, 110, 253, 0.3);
            width: 100%;
            max-width: 450px;
            z-index: 1;
            background-color: rgba(255, 255, 255, 0.95);
            overflow: hidden;
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 20px 40px rgba(13, 110, 253, 0.4);
        }
        
        .card-header {
            background: linear-gradient(45deg, var(--hospital-blue), var(--hospital-purple));
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
            text-align: center;
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
        }
        
        .card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, rgba(255,255,255,0) 70%);
            animation: pulse 6s linear infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(0.5); opacity: 0; }
            50% { opacity: 0.3; }
            100% { transform: scale(1.3); opacity: 0; }
        }
        
        .form-control {
            border-radius: 10px;
            padding: 12px 15px;
            border: 1px solid #ced4da;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--hospital-blue);
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.3);
        }
        
        .btn-login {
            background: linear-gradient(45deg, var(--hospital-blue), var(--hospital-purple));
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: bold;
            color: white;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(13, 110, 253, 0.5);
        }
        
        .btn-login::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(
                to right,
                transparent 20%,
                rgba(255, 255, 255, 0.2) 50%,
                transparent 80%
            );
            transform: rotate(45deg);
            transition: all 0.7s ease;
        }
        
        .btn-login:hover::after {
            left: 100%;
        }
        
        .alert-danger {
            border-radius: 10px;
            animation: shake 0.5s ease-in-out;
            background-color: rgba(220, 53, 69, 0.1);
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-8px); }
            40%, 80% { transform: translateX(8px); }
        }
        
        label {
            font-weight: 600;
            color: var(--hospital-dark);
            margin-bottom: 0.5rem;
        }
        
        .hospital-logo {
            width: 70px;
            height: 70px;
            margin: 0 auto 1rem;
            display: block;
            animation: pulseScale 3s infinite ease-in-out;
            filter: drop-shadow(0 0 10px rgba(255,255,255,0.5));
        }
        
        @keyframes pulseScale {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        .input-group-text {
            background-color: var(--hospital-light);
            border-right: none;
            transition: all 0.3s ease;
        }
        
        .input-group:hover .input-group-text {
            background-color: var(--hospital-blue);
            color: white;
        }
        
        .form-control.with-icon {
            border-left: none;
        }
        
        .forgot-link {
            color: var(--hospital-blue);
            transition: all 0.3s ease;
            position: relative;
            display: inline-block;
        }
        
        .forgot-link:hover {
            color: var(--hospital-purple);
        }
        
        .forgot-link::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--hospital-purple);
            transition: width 0.3s ease;
        }
        
        .forgot-link:hover::after {
            width: 100%;
        }
    </style>
</head>
<body>
    <i class="fas fa-heartbeat medical-icon icon-1 animate__animated animate__fadeIn"></i>
    <i class="fas fa-stethoscope medical-icon icon-2 animate__animated animate__fadeIn"></i>
    <i class="fas fa-hospital medical-icon icon-3 animate__animated animate__fadeIn"></i>
    <i class="fas fa-procedures medical-icon icon-4 animate__animated animate__fadeIn"></i>
    <i class="fas fa-syringe medical-icon icon-5 animate__animated animate__fadeIn"></i>
    <i class="fas fa-ambulance medical-icon icon-6 animate__animated animate__fadeIn"></i>
    <i class="fas fa-pills medical-icon icon-7 animate__animated animate__fadeIn"></i>
    <i class="fas fa-user-md medical-icon icon-8 animate__animated animate__fadeIn"></i>
    
    <div class="card p-4 animate__animated animate__zoomIn">
        <div class="card-header">
            <svg class="hospital-logo" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                <path fill="white" d="M256 0C114.6 0 0 114.6 0 256s114.6 256 256 256s256-114.6 256-256S397.4 0 256 0zM368 360c0 13.3-10.7 24-24 24s-24-10.7-24-24v-80h-96v80c0 13.3-10.7 24-24 24s-24-10.7-24-24v-80h-48c-13.3 0-24-10.7-24-24s10.7-24 24-24h48v-96h-48c-13.3 0-24-10.7-24-24s10.7-24 24-24h48v-32c0-13.3 10.7-24 24-24s24 10.7 24 24v32h96v-32c0-13.3 10.7-24 24-24s24 10.7 24 24v32h48c13.3 0 24 10.7 24 24s-10.7 24-24 24h-48v96h48c13.3 0 24 10.7 24 24s-10.7 24-24 24h-48V360z"/>
            </svg>
            EPH Meslem Tayeb
        </div>
        <div class="card-body">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger animate__animated animate__shakeX"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-4">
                    <label for="email" class="form-label">Adresse email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                        <input type="email" id="email" name="email" class="form-control with-icon" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Mot de passe</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control with-icon" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-login w-100 mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Se connecter
                </button>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

