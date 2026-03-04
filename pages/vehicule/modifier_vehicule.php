
<?php
require_once("../../connexion.php");

// Vérifier si l'ID est passé en URL
if (!isset($_GET['id'])) {
    header("Location: liste_vehicule.php");
    exit;
}

$id = (int)$_GET['id'];
$error = $success = "";

// Récupérer les données du véhicule
$stmt = $pdo->prepare("SELECT * FROM vehicule WHERE id_vehicule = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();
$vehicule = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicule) {
    header("Location: liste_vehicule.php");
    exit;
}

// Récupérer la liste des personnes pour le select
$stmt2 = $pdo->query("SELECT id_personne, nom, prenom, type_personne FROM personne ORDER BY nom ASC");
$personnes = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// Initialiser les variables avec les données existantes
$immatriculation = $vehicule['immatriculation'];
$marque = $vehicule['marque'];
$couleur = $vehicule['couleur'];
$id_personne = $vehicule['id_personne'];

// Vérifier si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $immatriculation = htmlspecialchars(trim($_POST['immatriculation']));
    $marque = htmlspecialchars(trim($_POST['marque']));
    $couleur = htmlspecialchars(trim($_POST['couleur']));
    $id_personne = (int)$_POST['id_personne'];

    if (!empty($immatriculation) && !empty($marque) && !empty($id_personne)) {
        try {
            $stmt = $pdo->prepare("UPDATE vehicule SET immatriculation=:immatriculation, marque=:marque, couleur=:couleur, id_personne=:id_personne WHERE id_vehicule=:id");
            $stmt->bindParam(':immatriculation', $immatriculation);
            $stmt->bindParam(':marque', $marque);
            $stmt->bindParam(':couleur', $couleur);
            $stmt->bindParam(':id_personne', $id_personne);
            $stmt->bindParam(':id', $id);
            $stmt->execute();

            $success = "Véhicule modifié avec succès !";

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
    <title>Modifier un véhicule</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>

<body>
    <?php include("../../includes/header.php"); ?>

    <div class="container" style="max-width: 800px;">
        <div class="section-header" style="margin-bottom: 2rem;">
            <h2 style="margin: 0; color: #fff;">Modifier le véhicule</h2>
        </div>

        <?php if($success) echo "<div class='success' style='margin-bottom: 2rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; padding: 1rem; border-radius: 12px;'>$success</div>"; ?>
        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 1rem; border-radius: 12px;'>$error</div>"; ?>


        <form method="POST" action="">
            <label for="immatriculation">Immatriculation :</label>
            <input type="text" name="immatriculation" id="immatriculation" value="<?php echo htmlspecialchars($immatriculation); ?>" required>

            <label for="marque">Marque :</label>
            <input type="text" name="marque" id="marque" value="<?php echo htmlspecialchars($marque); ?>" required>

            <label for="couleur">Couleur :</label>
            <input type="text" name="couleur" id="couleur" value="<?php echo htmlspecialchars($couleur); ?>">

            <label for="id_personne">Propriétaire :</label>
            <select name="id_personne" id="id_personne" required>
                <option value="">--Sélectionnez--</option>
                <?php foreach($personnes as $p): ?>
                    <option value="<?php echo $p['id_personne']; ?>" <?php if($id_personne == $p['id_personne']) echo "selected"; ?>>
                        <?php echo htmlspecialchars($p['nom'] . " " . $p['prenom'] . " (" . $p['type_personne'] . ")"); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Enregistrer les modifications</button>
        </form>

        <p style="margin-top: 2rem;"><a href="liste_vehicule.php" style="color: var(--text-muted);">← Retour à la liste</a></p>

    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>
