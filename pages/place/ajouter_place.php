
<?php
require_once("../../connexion.php");

// Initialisation des variables
$numero_place = $niveau = $statut = $id_personne_reservee = "";
$success = $error = "";

// Récupérer la liste des personnes pour la réservation
$stmt = $pdo->query("SELECT id_personne, nom, prenom, type_personne FROM personne ORDER BY nom ASC");
$personnes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Récupérer et sécuriser les données
    $numero_place = htmlspecialchars(trim($_POST['numero_place']));
    $niveau = htmlspecialchars(trim($_POST['niveau']));
    $statut = $_POST['statut'];
    $id_personne_reservee = !empty($_POST['id_personne_reservee']) ? (int)$_POST['id_personne_reservee'] : NULL;

    if (!empty($numero_place) && !empty($niveau) && !empty($statut)) {
        try {
            // Vérifier si la place existe déjà (doublon numéro + niveau)
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM place WHERE numero_place = :num AND niveau = :niv");
            $stmtCheck->execute([':num' => $numero_place, ':niv' => $niveau]);
            
            if ($stmtCheck->fetchColumn() > 0) {
                $error = "Erreur : La place n°<strong>$numero_place</strong> au niveau <strong>$niveau</strong> existe déjà !";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO place (numero_place, niveau, statut, id_personne_reservee)
                    VALUES (:numero_place, :niveau, :statut, :id_personne_reservee)
                ");
                $stmt->bindParam(':numero_place', $numero_place);
                $stmt->bindParam(':niveau', $niveau);
                $stmt->bindParam(':statut', $statut);
                $stmt->bindParam(':id_personne_reservee', $id_personne_reservee);
                $stmt->execute();

                $success = "Place ajoutée avec succès !";

                // Réinitialiser les champs
                $numero_place = $niveau = $statut = $id_personne_reservee = "";
            }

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
    <title>Ajouter une place</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>

<body>
    <?php include("../../includes/header.php"); ?>

    <div class="container" style="max-width: 800px;">
        <div class="section-header" style="margin-bottom: 2rem;">
            <h2 style="margin: 0;">Ajouter une place</h2>
        </div>

        <?php if($success) echo "<div class='success' style='margin-bottom: 2rem;'>$success</div>"; ?>
        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem;'>$error</div>"; ?>


        <form method="POST" action="">
            <label for="numero_place">Numéro de la place :</label>
            <input type="text" name="numero_place" id="numero_place" value="<?php echo $numero_place; ?>" required>

            <label for="niveau">Niveau :</label>
            <input type="text" name="niveau" id="niveau" value="<?php echo $niveau; ?>" required>

            <label for="statut">Statut :</label>
            <select name="statut" id="statut" required>
                <option value="libre" <?php if($statut=="libre") echo "selected"; ?>>Libre</option>
                <option value="occupee" <?php if($statut=="occupee") echo "selected"; ?>>Occupée</option>
            </select>

            <label for="id_personne_reservee">Réservée à (facultatif) :</label>
            <select name="id_personne_reservee" id="id_personne_reservee">
                <option value="">--Aucune--</option>
                <?php foreach($personnes as $p): ?>
                    <option value="<?php echo $p['id_personne']; ?>" <?php if($id_personne_reservee == $p['id_personne']) echo "selected"; ?>>
                        <?php echo htmlspecialchars($p['nom'] . " " . $p['prenom'] . " (" . $p['type_personne'] . ")"); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Ajouter la place</button>
        </form>

        <p style="margin-top: 2rem;"><a href="liste_place.php" style="color: var(--text-muted);">← Retour à la liste</a></p>

    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>
