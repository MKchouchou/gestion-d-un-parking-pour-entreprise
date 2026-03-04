<?php
require_once("connexion.php");

$username = 'admin';
$plain_password = 'admin123';
$hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

try {
    // Supprimer l'ancien admin au cas où
    $pdo->prepare("DELETE FROM utilisateur WHERE username = ?")->execute([$username]);
    
    // Insérer le nouvel admin avec le hash tout frais
    $stmt = $pdo->prepare("INSERT INTO utilisateur (username, password) VALUES (?, ?)");
    $stmt->execute([$username, $hashed_password]);
    
    echo "Succès : Le compte 'admin' a été réinitialisé.\n";
    echo "Identifiant : admin\n";
    echo "Mot de passe : admin123\n";
    echo "Hash généré : " . $hashed_password . "\n";
} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
?>
