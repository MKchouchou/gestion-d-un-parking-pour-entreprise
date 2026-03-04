<?php
require_once("../../connexion.php");

// Initialisation
$id_vehicule = isset($_GET['id_vehicule']) ? (int)$_GET['id_vehicule'] : "";
$id_place = "";
$success = isset($_GET['success_veh']) ? "Véhicule enregistré ! Vous pouvez maintenant lui attribuer une place." : "";
$error = "";
$id_personne_reservee = null;

// Récupérer la liste des véhicules avec l'ID du propriétaire
$stmt = $pdo->query("
    SELECT v.id_vehicule, v.immatriculation, p.id_personne, p.nom, p.prenom 
    FROM vehicule v 
    JOIN personne p ON v.id_personne = p.id_personne
    ORDER BY v.immatriculation ASC
");
$vehicules = $vehicules_json = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Préparer les données pour le JS
$vehicules_map = [];
foreach($vehicules_json as $v) {
    $vehicules_map[$v['id_vehicule']] = $v['id_personne'];
}

// Récupérer la liste des toutes les places avec info de réservation
$stmt_places = $pdo->query("
    SELECT pl.id_place, pl.numero_place, pl.niveau, pl.statut, pl.id_personne_reservee, p.nom, p.prenom 
    FROM place pl
    LEFT JOIN personne p ON pl.id_personne_reservee = p.id_personne
    ORDER BY pl.niveau, pl.numero_place ASC
");
$places = $stmt_places->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si le formulaire est soumis
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_vehicule = (int)$_POST['id_vehicule'];
    $id_place = (int)$_POST['id_place'];

    if (!empty($id_vehicule) && !empty($id_place)) {
        try {
            // 1. Vérifier si le véhicule est déjà entré et non sorti
            $stmtCheck = $pdo->prepare("SELECT * FROM stationnement WHERE id_vehicule = :id_vehicule AND date_sortie IS NULL");
            $stmtCheck->bindParam(':id_vehicule', $id_vehicule);
            $stmtCheck->execute();
            
            if ($stmtCheck->rowCount() > 0) {
                $error = "Ce véhicule est déjà dans le parking !";
            } else {
                // 2. Vérifier si la place est toujours libre
                $stmtPlaceCheck = $pdo->prepare("SELECT statut, id_personne_reservee FROM place WHERE id_place = :id_place");
                $stmtPlaceCheck->bindParam(':id_place', $id_place);
                $stmtPlaceCheck->execute();
                $place_info = $stmtPlaceCheck->fetch(PDO::FETCH_ASSOC);

                if (!$place_info || $place_info['statut'] !== 'libre') {
                    $error = "Erreur : Cette place est déjà occupée ou n'est plus disponible !";
                } else {
                    // 3. Vérifier la RÉSERVATION
                    $id_owner = $vehicules_map[$id_vehicule] ?? 0;
                    if ($place_info['id_personne_reservee'] !== null && (int)$place_info['id_personne_reservee'] !== (int)$id_owner) {
                        // Récupérer le nom du bénéficiaire pour le message d'erreur
                        $stmtBenef = $pdo->prepare("SELECT nom, prenom FROM personne WHERE id_personne = :id");
                        $stmtBenef->execute([':id' => $place_info['id_personne_reservee']]);
                        $benef = $stmtBenef->fetch(PDO::FETCH_ASSOC);
                        $error = "Erreur : Cette place est réservée pour <strong>" . htmlspecialchars($benef['nom'] . " " . $benef['prenom']) . "</strong>. Vous ne pouvez pas l'utiliser pour ce véhicule.";
                    } else {
                        // Début de transaction
                        $pdo->beginTransaction();

                        // Insérer le stationnement
                        $stmtInsert = $pdo->prepare("
                            INSERT INTO stationnement (id_vehicule, id_place, date_entree, heure_entree) 
                            VALUES (:id_vehicule, :id_place, CURDATE(), CURTIME())
                        ");
                        $stmtInsert->bindParam(':id_vehicule', $id_vehicule);
                        $stmtInsert->bindParam(':id_place', $id_place);
                        $stmtInsert->execute();

                        // Mettre à jour le statut de la place
                        $stmtUpdatePlace = $pdo->prepare("UPDATE place SET statut = 'occupee' WHERE id_place = :id_place");
                        $stmtUpdatePlace->bindParam(':id_place', $id_place);
                        $stmtUpdatePlace->execute();

                        $pdo->commit();
                        $success = "Entrée enregistrée avec succès !";
                    }
                }
            }

            // Rafraîchir la liste des places pour l'affichage
            $stmt_places = $pdo->query("
                SELECT pl.id_place, pl.numero_place, pl.niveau, pl.statut, p.nom, p.prenom 
                FROM place pl
                LEFT JOIN personne p ON pl.id_personne_reservee = p.id_personne
                ORDER BY pl.niveau, pl.numero_place ASC
            ");
            $places = $stmt_places->fetchAll(PDO::FETCH_ASSOC);
            $id_vehicule = $id_place = "";

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Erreur : " . $e->getMessage();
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
    <title>Enregistrer une entrée</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>

<body>
    <?php include("../../includes/header.php"); ?>

    <div class="hero-banner hero-stats">
        <div class="hero-overlay">
            <span style="display: inline-block; padding: 0.5rem 1rem; background: rgba(99, 102, 241, 0.2); border: 1px solid rgba(99, 102, 241, 0.3); border-radius: 100px; color: #818cf8; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem; width: fit-content;">Nouvelle Arrivée</span>
            <h2>Enregistrer une Entrée</h2>
            <p>Attribuez une place de parking à un véhicule entrant avec rapidité et précision.</p>
        </div>
    </div>

    <div class="container" style="max-width: 800px;">
        <div class="section-header" style="margin-bottom: 2rem;">
            <div></div>
            <p style="color: var(--text-muted);">Attribuez une place de parking à un véhicule entrant.</p>
        </div>

        <?php if($success) echo "<div class='success' style='margin-bottom: 2rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; padding: 1rem; border-radius: 12px;'>$success</div>"; ?>
        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 1rem; border-radius: 12px;'>$error</div>"; ?>


        <form method="POST" action="">
            <label for="id_vehicule">Véhicule :</label>
            <select name="id_vehicule" id="id_vehicule" required>
                <option value="">--Sélectionnez un véhicule--</option>
                <?php foreach($vehicules as $v): ?>
                    <option value="<?php echo $v['id_vehicule']; ?>" <?php if($id_vehicule == $v['id_vehicule']) echo "selected"; ?>>
                        <?php echo htmlspecialchars($v['immatriculation'] . " - " . $v['nom'] . " " . $v['prenom']); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="id_place">Place de parking :</label>
            <select name="id_place" id="id_place" required>
                <option value="" data-status="none">--Sélectionnez une place--</option>
                <?php foreach($places as $p): ?>
                    <?php 
                        $is_occupee = ($p['statut'] == 'occupee' || $p['statut'] == 'occupé');
                        $id_res = $p['id_personne_reservee'] ?? 0;
                        $reservation_label = $p['nom'] ? " (Réservée : " . $p['nom'] . ")" : "";
                        $status_text = $is_occupee ? " [OCCUPÉE]" : " [LIBRE]";
                    ?>
                    <option value="<?php echo $p['id_place']; ?>" 
                            data-reserve="<?php echo $id_res; ?>"
                            data-status="<?php echo $is_occupee ? 'occupee' : 'libre'; ?>"
                            <?php echo $is_occupee ? 'disabled' : ''; ?> 
                            <?php if($id_place == $p['id_place']) echo "selected"; ?>
                             style="<?php echo $is_occupee ? 'color: rgba(255,255,255,0.2); background: rgba(0,0,0,0.2);' : ''; ?>">
                        <?php echo htmlspecialchars("Place n°" . $p['numero_place'] . " - Niveau " . $p['niveau'] . $status_text . $reservation_label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div id="place-status-message" style="margin-top: 0.5rem; font-weight: 600; min-height: 1.5rem; font-size: 0.9rem;"></div>

            <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 1rem;">Valider l'entrée</button>
        </form>

        <script>
            const vehiculeSelect = document.getElementById('id_vehicule');
            const placeSelect = document.getElementById('id_place');
            const statusMessage = document.getElementById('place-status-message');
            const vehiculesMap = <?php echo json_encode($vehicules_map); ?>;

            function updateStatusMessage() {
                const selectedOption = placeSelect.options[placeSelect.selectedIndex];
                const status = selectedOption.getAttribute('data-status');
                const reserveId = parseInt(selectedOption.getAttribute('data-reserve')) || 0;
                const ownerId = vehiculesMap[vehiculeSelect.value] || 0;

                if (status === 'none') {
                    statusMessage.innerHTML = '';
                    return;
                }

                if (status === 'occupee') {
                    statusMessage.innerHTML = '<i class="ph ph-warning-circle"></i> Cette place est déjà occupée.';
                    statusMessage.style.color = '#dc2626'; // Rouge
                } else {
                    if (reserveId !== 0) {
                        if (reserveId == ownerId) {
                            statusMessage.innerHTML = '<i class="ph ph-check-circle"></i> Cette place est libre et vous est réservée.';
                            statusMessage.style.color = '#16a34a'; // Vert
                        } else {
                            // Normalement cette option est désactivée par le listener du véhicule,
                            // mais on garde la logique par sécurité.
                            statusMessage.innerHTML = '<i class="ph ph-prohibit"></i> Cette place est réservée pour quelqu\'un d\'autre.';
                            statusMessage.style.color = '#dc2626'; // Rouge
                        }
                    } else {
                        statusMessage.innerHTML = '<i class="ph ph-check-circle"></i> Cette place est libre et disponible.';
                        statusMessage.style.color = '#16a34a'; // Vert
                    }
                }
            }

            vehiculeSelect.addEventListener('change', function() {
                const selectedVehicule = this.value;
                const ownerId = vehiculesMap[selectedVehicule] || 0;
                
                Array.from(placeSelect.options).forEach(option => {
                    if (option.value === "") return;

                    const reserveId = parseInt(option.getAttribute('data-reserve')) || 0;
                    const OriginalText = option.innerHTML.replace(/ \(VOTRE RÉSERVATION\)/, '').replace(/ \(Réservée.*\)/, '');
                    const isOccupied = option.getAttribute('data-status') === 'occupee';
                    
                    if (reserveId !== 0) {
                        if (reserveId == ownerId) {
                            option.disabled = false;
                            option.style.backgroundColor = 'rgba(16, 163, 74, 0.2)'; 
                            option.style.color = '#16a34a';
                            option.innerHTML = OriginalText + ' (VOTRE RÉSERVATION)';
                        } else {
                            option.disabled = true;
                            option.style.backgroundColor = 'rgba(220, 38, 38, 0.1)';
                            option.style.color = 'rgba(220, 38, 38, 0.5)';
                            // Restaurer le label original avec info de réservation si besoin
                        }
                    } else if (isOccupied) {
                        option.disabled = true;
                    }
                });
                
                updateStatusMessage();
            });

            placeSelect.addEventListener('change', updateStatusMessage);

            // Initialiser au chargement
            if (vehiculeSelect.value) {
                vehiculeSelect.dispatchEvent(new Event('change'));
            }
        </script>

        <p style="margin-top: 2rem;"><a href="liste_stationnement.php" style="color: var(--text-muted);">← Retour à l'historique</a></p>

    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>
