<?php
require_once("../../connexion.php");

$success = $error = "";

// Récupérer les places LIBRES
$stmtPlaces = $pdo->query("SELECT id_place, numero_place, niveau FROM place WHERE statut = 'libre' ORDER BY niveau, numero_place");
$placesLibres = $stmtPlaces->fetchAll(PDO::FETCH_ASSOC);

// Récupérer TOUTES les personnes
$stmtPersonnes = $pdo->query("SELECT id_personne, nom, prenom, type_personne FROM personne ORDER BY nom, prenom");
$personnes = $stmtPersonnes->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_place = (int)$_POST['id_place'];
    $id_personne = (int)$_POST['id_personne'];

    if (!empty($id_place) && !empty($id_personne)) {
        try {
            // Vérifier encore si la place est libre (sécurité)
            $stmtCheck = $pdo->prepare("SELECT statut FROM place WHERE id_place = :id");
            $stmtCheck->execute([':id' => $id_place]);
            $currentStatut = $stmtCheck->fetchColumn();

            if ($currentStatut === 'libre') {
                // Effectuer la réservation
                $stmtUpdate = $pdo->prepare("UPDATE place SET statut = 'occupee', id_personne_reservee = :id_p WHERE id_place = :id_pl");
                $stmtUpdate->execute([
                    ':id_p' => $id_personne,
                    ':id_pl' => $id_place
                ]);
                $success = "La place a été réservée avec succès !";
                
                // Rafraîchir la liste des places libres
                $stmtPlaces = $pdo->query("SELECT id_place, numero_place, niveau FROM place WHERE statut = 'libre' ORDER BY niveau, numero_place");
                $placesLibres = $stmtPlaces->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $error = "Cette place n'est plus disponible.";
            }
        } catch (PDOException $e) {
            $error = "Erreur de base de données : " . $e->getMessage();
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
    <title>Réserver une place - Parking Pro</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.4">
</head>

<body>
    <?php include("../../includes/header.php"); ?>

    <div class="hero-banner hero-place">
        <div class="hero-overlay">
            <span style="display: inline-block; padding: 0.5rem 1rem; background: rgba(99, 102, 241, 0.2); border: 1px solid rgba(99, 102, 241, 0.3); border-radius: 100px; color: #818cf8; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem; width: fit-content;">Attribution de Place</span>
            <h2>Réserver une Place</h2>
            <p>Associez définitivement ou temporairement un emplacement à un utilisateur enregistré.</p>
        </div>
    </div>

    <div class="container" style="max-width: 800px;">
        <div class="section-header" style="margin-bottom: 2rem;">
            <div></div>
            <p style="color: var(--text-muted);">Configurez la réservation ci-dessous.</p>
        </div>

        <?php if($success) echo "<div class='success' style='margin-bottom: 2rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; padding: 1.5rem; border-radius: 16px; font-size: 1.1rem;'>$success</div>"; ?>
        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 1rem; border-radius: 12px;'>$error</div>"; ?>

        <form method="POST" action="" style="max-width: 100%;">
            <div class="card" style="border: none; box-shadow: none; padding: 0;">
                
                <div class="form-group" style="margin-bottom: 2rem;">
                    <label for="id_place">Choisir une place disponible :</label>
                    <select name="id_place" id="id_place" required>
                        <option value="">-- Sélectionnez une place --</option>
                        <?php foreach($placesLibres as $pl): ?>
                            <option value="<?php echo $pl['id_place']; ?>">
                                <?php echo "Place n°" . htmlspecialchars($pl['numero_place']) . " (Niveau " . htmlspecialchars($pl['niveau']) . ")"; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 2.5rem;">
                    <label for="id_personne">Choisir la personne :</label>
                    <select name="id_personne" id="id_personne" required>
                        <option value="">-- Sélectionnez une personne --</option>
                        <?php foreach($personnes as $p): ?>
                            <option value="<?php echo $p['id_personne']; ?>">
                                <?php echo htmlspecialchars($p['nom'] . " " . $p['prenom'] . " [" . $p['type_personne'] . "]"); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 1.25rem; font-size: 1.1rem;">
                    Confirmer la Réservation
                </button>
            </div>
        </form>

        <p style="margin-top: 2rem;"><a href="liste_place.php" style="color: var(--text-muted);">← Retour à la liste des places</a></p>
    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>
