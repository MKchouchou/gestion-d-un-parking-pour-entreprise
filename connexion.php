<?php
$host = "localhost";      // Adresse du serveur MySQL
$dbname = "parking_entreprise";   // Nom de la base
$user = "root";           // Utilisateur MySQL
$pass = "passwordroot";               // Mot de passe MySQL

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    // Mode erreur
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>