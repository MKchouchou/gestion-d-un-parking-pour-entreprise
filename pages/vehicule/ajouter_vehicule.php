
<?php
require_once("../../connexion.php");

// Initialisation des variables
$immatriculation = $marque = $couleur = "";
$id_personne = isset($_GET['id_personne']) ? (int)$_GET['id_personne'] : "";
$success = isset($_GET['success']) ? "Personne enregistrée ! Veuillez maintenant ajouter son véhicule." : "";
$error = "";

// Récupérer la liste des personnes pour le select
$stmt = $pdo->query("SELECT id_personne, nom, prenom, type_personne FROM personne ORDER BY nom ASC");
$personnes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Récupérer et sécuriser les données
    $immatriculation = htmlspecialchars(trim($_POST['immatriculation']));
    $marque = htmlspecialchars(trim($_POST['marque']));
    $couleur = htmlspecialchars(trim($_POST['couleur']));
    $id_personne = (int)$_POST['id_personne'];

    if (!empty($immatriculation) && !empty($marque) && !empty($id_personne)) {
        try {
            // Préparer la requête SQL
            $stmt = $pdo->prepare("INSERT INTO vehicule (immatriculation, marque, couleur, id_personne) VALUES (:immatriculation, :marque, :couleur, :id_personne)");
            $stmt->bindParam(':immatriculation', $immatriculation);
            $stmt->bindParam(':marque', $marque);
            $stmt->bindParam(':couleur', $couleur);
            $stmt->bindParam(':id_personne', $id_personne);
            $stmt->execute();
            $id_vehicule = $pdo->lastInsertId();

            header("Location: ../stationnement/enregistrer_entree.php?id_vehicule=$id_vehicule&success_veh=1");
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
    <title>Ajouter un véhicule</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>

<body>
    <?php include("../../includes/header.php"); ?>

    <div class="container" style="max-width: 800px;">
        <div class="section-header" style="margin-bottom: 2rem;">
            <h2 style="margin: 0; color: #fff;">Ajouter un véhicule</h2>
        </div>

        <?php if($success) echo "<div class='success' style='margin-bottom: 2rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; padding: 1rem; border-radius: 12px;'>$success</div>"; ?>
        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 1rem; border-radius: 12px;'>$error</div>"; ?>


        <form method="POST" action="">
            <label for="immatriculation">Immatriculation :</label>
            <input type="text" name="immatriculation" id="immatriculation" value="<?php echo $immatriculation; ?>" required>

            <label for="marque">Marque :</label>
            <input type="text" name="marque" id="marque" value="<?php echo $marque; ?>" required>

            <label for="couleur">Couleur :</label>
            <input type="text" name="couleur" id="couleur" value="<?php echo $couleur; ?>">

            <label for="id_personne">Propriétaire :</label>
            <select name="id_personne" id="id_personne" required>
                <option value="">--Sélectionnez--</option>
                <?php foreach($personnes as $p): ?>
                    <option value="<?php echo $p['id_personne']; ?>" <?php if($id_personne == $p['id_personne']) echo "selected"; ?>>
                        <?php echo htmlspecialchars($p['nom'] . " " . $p['prenom'] . " (" . $p['type_personne'] . ")"); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Ajouter le véhicule</button>
        </form>

        <p style="margin-top: 2rem;"><a href="liste_vehicule.php" style="color: var(--text-muted);">← Retour à la liste</a></p>

    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>
