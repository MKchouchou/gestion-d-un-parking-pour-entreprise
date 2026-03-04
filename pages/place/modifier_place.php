<?php
require_once("../../connexion.php");

// Vérifier si l'ID est passé en URL
if (!isset($_GET['id'])) {
    header("Location: liste_place.php");
    exit;
}

$id = (int)$_GET['id'];
$error = $success = "";

// Récupérer les données de la place
$stmt = $pdo->prepare("SELECT * FROM place WHERE id_place = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();
$place = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$place) {
    header("Location: liste_place.php");
    exit;
}

// Récupérer la liste des personnes pour la réservation
$stmt2 = $pdo->query("SELECT id_personne, nom, prenom, type_personne FROM personne ORDER BY nom ASC");
$personnes = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// Initialiser les variables avec les données existantes
$numero_place = $place['numero_place'];
$niveau = $place['niveau'];
$statut = $place['statut'];
$id_personne_reservee = $place['id_personne_reservee'];

// Vérifier si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $numero_place = htmlspecialchars(trim($_POST['numero_place']));
    $niveau = htmlspecialchars(trim($_POST['niveau']));
    $statut = $_POST['statut'];
    $id_personne_reservee = !empty($_POST['id_personne_reservee']) ? (int)$_POST['id_personne_reservee'] : NULL;

    if (!empty($numero_place) && !empty($niveau) && !empty($statut)) {
        try {
            // Vérifier si une AUTRE place existe déjà avec ce numéro + niveau
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM place WHERE numero_place = :num AND niveau = :niv AND id_place != :id");
            $stmtCheck->execute([':num' => $numero_place, ':niv' => $niveau, ':id' => $id]);
            
            if ($stmtCheck->fetchColumn() > 0) {
                $error = "Erreur : Une autre place porte déjà le n°<strong>$numero_place</strong> au niveau <strong>$niveau</strong> !";
            } else {
                $stmt = $pdo->prepare("
                    UPDATE place 
                    SET numero_place=:numero_place, niveau=:niveau, statut=:statut, id_personne_reservee=:id_personne_reservee 
                    WHERE id_place=:id
                ");
                $stmt->bindParam(':numero_place', $numero_place);
                $stmt->bindParam(':niveau', $niveau);
                $stmt->bindParam(':statut', $statut);
                $stmt->bindParam(':id_personne_reservee', $id_personne_reservee);
                $stmt->bindParam(':id', $id);
                $stmt->execute();

                $success = "Place modifiée avec succès !";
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
    <title>Modifier une place</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>

<body>
    <?php include("../../includes/header.php"); ?>

    <div class="container" style="max-width: 800px;">
        <div class="section-header" style="margin-bottom: 2rem;">
            <h2 style="margin: 0;">Modifier la place</h2>
        </div>

        <?php if($success) echo "<div class='success' style='margin-bottom: 2rem;'>$success</div>"; ?>
        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem;'>$error</div>"; ?>


        <form method="POST" action="">
            <label for="numero_place">Numéro de la place :</label>
            <input type="text" name="numero_place" id="numero_place" value="<?php echo htmlspecialchars($numero_place); ?>" required>

            <label for="niveau">Niveau :</label>
            <input type="text" name="niveau" id="niveau" value="<?php echo htmlspecialchars($niveau); ?>" required>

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

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center;">Enregistrer les modifications</button>
        </form>

        <p style="margin-top: 2rem;"><a href="liste_place.php" style="color: var(--text-muted);">← Retour à la liste</a></p>

    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>

