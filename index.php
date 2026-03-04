<?php
session_start();
require_once("connexion.php");

$error = "";

// Vérifier si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = htmlspecialchars(trim($_POST['username']));
    $password = htmlspecialchars(trim($_POST['password']));

    if (!empty($username) && !empty($password)) {
        // Vérifier l'utilisateur dans la base
        $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE username=:username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Connexion réussie
            $_SESSION['user_id'] = $user['id_utilisateur'];
            $_SESSION['username'] = $user['username'];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Nom d'utilisateur ou mot de passe incorrect.";
        }
    } else {
        $error = "Veuillez remplir tous les champs.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Parking Pro</title>
    <link rel="stylesheet" href="CSS/style.css?v=2.3">
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body class="login-page">
    <div class="login-box" style="backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1); background: rgba(3, 7, 18, 0.6);">
        <div style="text-align: center; margin-bottom: 2rem;">
            <div style="display: inline-flex; background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); padding: 1.5rem; border-radius: 24px; margin-bottom: 1.5rem; box-shadow: var(--neon-accent);">
                <i class="ph-fill ph-car-profile" style="font-size: 3.5rem; color: #fff;"></i>
            </div>
        </div>
        <h2 style="font-size: 2.8rem; letter-spacing: -0.05em; margin-bottom: 0.5rem;">Parking<span>Pro</span></h2>
        <p style="color: rgba(255,255,255,0.6); font-size: 1rem; margin-bottom: 3rem;">Système de Gestion de Stationnement Intelligent</p>

        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 1rem; border-radius: 12px;'>$error</div>"; ?>

        <form method="POST" action="">
            <div style="margin-bottom: 2rem;">
                <label for="username">Identifiant</label>
                <input type="text" name="username" id="username" placeholder="votre nom" required>
            </div>

            <div style="margin-bottom: 2rem;">
                <label for="password">Mot de passe</label>
                <input type="password" name="password" id="password" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 1.25rem; font-size: 1.1rem; border-radius: 16px;">
                Se connecter
            </button>
        </form>
    </div>
</body>
</html>
