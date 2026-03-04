<?php
// Inclure la connexion à la base
require_once("../../connexion.php");

// Initialisation des variables
$nom = $prenom = $telephone = $type_personne = "";
$success = $error = "";

// Vérifier si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Récupérer et sécuriser les données
    $nom = htmlspecialchars(trim($_POST['nom']));
    $prenom = htmlspecialchars(trim($_POST['prenom']));
    $telephone = htmlspecialchars(trim($_POST['telephone']));
    $type_personne = $_POST['type_personne']; // valeur déjà contrôlée dans select
    
    // Vérifier que tous les champs sont remplis
    if (!empty($nom) && !empty($prenom) && !empty($type_personne)) {
        try {
            // Préparer la requête SQL
            $stmt = $pdo->prepare("INSERT INTO personne (nom, prenom, telephone, type_personne) VALUES (:nom, :prenom, :telephone, :type_personne)");
            $stmt->bindParam(':nom', $nom);
            $stmt->bindParam(':prenom', $prenom);
            $stmt->bindParam(':telephone', $telephone);
            $stmt->bindParam(':type_personne', $type_personne);
            $stmt->execute();
            $id_personne = $pdo->lastInsertId();

            header("Location: ../vehicule/ajouter_vehicule.php?id_personne=$id_personne&success=1");
            exit;

        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    } else {
        $error = "Veuillez remplir tous les champs obligatoires.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter une personne</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>
<body>
    <?php include("../../includes/header.php"); ?>

    <div class="container" style="max-width: 800px;">
        <div class="section-header" style="margin-bottom: 2rem;">
            <h2 style="margin: 0; color: #fff;">Ajouter une personne</h2>
        </div>

        <?php if($success) echo "<div class='success' style='margin-bottom: 2rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; padding: 1rem; border-radius: 12px;'>$success</div>"; ?>
        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 1rem; border-radius: 12px;'>$error</div>"; ?>


        <form method="POST" action="">
            <label for="nom">Nom :</label>
            <input type="text" name="nom" id="nom" value="<?php echo $nom; ?>" required>

            <label for="prenom">Prénom :</label>
            <input type="text" name="prenom" id="prenom" value="<?php echo $prenom; ?>" required>

            <label for="telephone">Téléphone :</label>
            <input type="text" name="telephone" id="telephone" value="<?php echo $telephone; ?>">

            <label for="type_personne">Type :</label>
            <select name="type_personne" id="type_personne" required>
                <option value="">--Sélectionnez--</option>
                <option value="employe" <?php if($type_personne=="employe") echo "selected"; ?>>Employé</option>
                <option value="client" <?php if($type_personne=="client") echo "selected"; ?>>Client</option>
                <option value="visiteur" <?php if($type_personne=="visiteur") echo "selected"; ?>>Visiteur</option>
                <option value="administrateur" <?php if($type_personne=="administrateur") echo "selected"; ?>>Administrateur</option>
                <option value="famille" <?php if($type_personne=="famille") echo "selected"; ?>>Famille</option>
            </select>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Ajouter la personne</button>
        </form>

        <p style="margin-top: 2rem;"><a href="liste_personne.php" style="color: var(--text-muted);">← Retour à la liste</a></p>

    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>
