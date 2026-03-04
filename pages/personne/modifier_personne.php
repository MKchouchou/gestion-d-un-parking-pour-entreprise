
<?php
require_once("../../connexion.php");

// Vérifier si l'ID est passé en URL
if (!isset($_GET['id'])) {
    header("Location: liste_personne.php");
    exit;
}

$id = (int)$_GET['id'];
$error = $success = "";

// Récupérer les données de la personne
$stmt = $pdo->prepare("SELECT * FROM personne WHERE id_personne = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();
$personne = $stmt->fetch(PDO::FETCH_ASSOC);

// Si personne non trouvée
if (!$personne) {
    header("Location: liste_personne.php");
    exit;
}

// Initialiser les variables avec les données existantes
$nom = $personne['nom'];
$prenom = $personne['prenom'];
$telephone = $personne['telephone'];
$type_personne = $personne['type_personne'];

// Vérifier si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = htmlspecialchars(trim($_POST['nom']));
    $prenom = htmlspecialchars(trim($_POST['prenom']));
    $telephone = htmlspecialchars(trim($_POST['telephone']));
    $type_personne = $_POST['type_personne'];

    if (!empty($nom) && !empty($prenom) && !empty($type_personne)) {
        try {
            $stmt = $pdo->prepare("UPDATE personne SET nom=:nom, prenom=:prenom, telephone=:telephone, type_personne=:type_personne WHERE id_personne=:id");
            $stmt->bindParam(':nom', $nom);
            $stmt->bindParam(':prenom', $prenom);
            $stmt->bindParam(':telephone', $telephone);
            $stmt->bindParam(':type_personne', $type_personne);
            $stmt->bindParam(':id', $id);
            $stmt->execute();

            $success = "Informations mises à jour avec succès !";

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
    <title>Modifier une personne</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>

<body>
    <?php include("../../includes/header.php"); ?>

    <div class="container" style="max-width: 800px;">
        <div class="section-header" style="margin-bottom: 2rem;">
            <h2 style="margin: 0; color: #fff;">Modifier la personne</h2>
        </div>

        <?php if($success) echo "<div class='success' style='margin-bottom: 2rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; padding: 1rem; border-radius: 12px;'>$success</div>"; ?>
        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 1rem; border-radius: 12px;'>$error</div>"; ?>


        <form method="POST" action="">
            <label for="nom">Nom :</label>
            <input type="text" name="nom" id="nom" value="<?php echo htmlspecialchars($nom); ?>" required>

            <label for="prenom">Prénom :</label>
            <input type="text" name="prenom" id="prenom" value="<?php echo htmlspecialchars($prenom); ?>" required>

            <label for="telephone">Téléphone :</label>
            <input type="text" name="telephone" id="telephone" value="<?php echo htmlspecialchars($telephone); ?>">

            <label for="type_personne">Type :</label>
            <select name="type_personne" id="type_personne" required>
                <option value="employe" <?php if($type_personne=="employe") echo "selected"; ?>>Employé</option>
                <option value="client" <?php if($type_personne=="client") echo "selected"; ?>>Client</option>
                <option value="visiteur" <?php if($type_personne=="visiteur") echo "selected"; ?>>Visiteur</option>
                <option value="administrateur" <?php if($type_personne=="administrateur") echo "selected"; ?>>Administrateur</option>
                <option value="famille" <?php if($type_personne=="famille") echo "selected"; ?>>Famille</option>
            </select>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Enregistrer les modifications</button>
        </form>

        <p style="margin-top: 2rem;"><a href="liste_personne.php" style="color: var(--text-muted);">← Retour à la liste</a></p>

    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>
