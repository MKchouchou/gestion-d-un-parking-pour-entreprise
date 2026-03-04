<?php
require_once("../../connexion.php");

$success = $error = "";
$montant_calcule = 0;

// Récupérer le tarif horaire depuis la configuration
$stmtConfig = $pdo->query("SELECT param_value FROM configuration WHERE param_name = 'tarif_horaire'");
$tarif_horaire = $stmtConfig->fetchColumn() ?: 500;

// Récupérer les véhicules actuellement dans le parking
$stmt = $pdo->query("
    SELECT s.id_stationnement, v.immatriculation, p.nom, p.prenom, s.date_entree, s.heure_entree, s.id_place, pl.numero_place
    FROM stationnement s
    JOIN vehicule v ON s.id_vehicule = v.id_vehicule
    JOIN personne p ON v.id_personne = p.id_personne
    JOIN place pl ON s.id_place = pl.id_place
    WHERE s.date_sortie IS NULL
    ORDER BY s.date_entree ASC, s.heure_entree ASC
");
$stationnements = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_stationnement = (int)$_POST['id_stationnement'];
    $mode_paiement = htmlspecialchars($_POST['mode_paiement'] ?? 'especes');

    if (!empty($id_stationnement)) {
        try {
            // Récupérer les détails du stationnement
            $stmtDetails = $pdo->prepare("SELECT date_entree, heure_entree, id_place FROM stationnement WHERE id_stationnement = :id");
            $stmtDetails->execute([':id' => $id_stationnement]);
            $details = $stmtDetails->fetch(PDO::FETCH_ASSOC);

            if ($details) {
                // Calculer la durée et le montant
                $entree = new DateTime($details['date_entree'] . ' ' . $details['heure_entree']);
                $sortie = new DateTime();
                $interval = $entree->diff($sortie);
                
                $heures = ceil($interval->h + ($interval->days * 24) + ($interval->i / 60));
                if ($heures == 0) $heures = 1; // Minimum 1 heure
                
                $montant_calcule = $heures * $tarif_horaire;

                $pdo->beginTransaction();

                // Mettre à jour le stationnement avec la sortie, le montant et le MODE DE PAIEMENT
                $stmtUpdate = $pdo->prepare("
                    UPDATE stationnement 
                    SET date_sortie = CURDATE(), heure_sortie = CURTIME(), montant_total = :montant, mode_paiement = :mode
                    WHERE id_stationnement = :id_stationnement
                ");
                $stmtUpdate->execute([
                    ':montant' => $montant_calcule,
                    ':mode' => $mode_paiement,
                    ':id_stationnement' => $id_stationnement
                ]);

                // Libérer la place
                $stmtFreePlace = $pdo->prepare("UPDATE place SET statut = 'libre' WHERE id_place = :id_place");
                $stmtFreePlace->execute([':id_place' => $details['id_place']]);

                $pdo->commit();
                $success = "Sortie enregistrée via <strong>" . strtoupper($mode_paiement) . "</strong> ! Montant : <strong>" . number_format($montant_calcule, 0, ',', ' ') . " FCFA</strong>";

                // Rafraîchir la liste
                $stmt = $pdo->query("
                    SELECT s.id_stationnement, v.immatriculation, p.nom, p.prenom, s.date_entree, s.heure_entree, s.id_place, pl.numero_place
                    FROM stationnement s
                    JOIN vehicule v ON s.id_vehicule = v.id_vehicule
                    JOIN personne p ON v.id_personne = p.id_personne
                    JOIN place pl ON s.id_place = pl.id_place
                    WHERE s.date_sortie IS NULL
                    ORDER BY s.date_entree ASC, s.heure_entree ASC
                ");
                $stationnements = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $error = "Stationnement introuvable.";
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Erreur : " . $e->getMessage();
        }
    } else {
        $error = "Veuillez sélectionner un véhicule.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Enregistrer une sortie</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.5">
</head>
<body>
    <?php include("../../includes/header.php"); ?>

    <div class="hero-banner hero-stats">
        <div class="hero-overlay">
            <span style="display: inline-block; padding: 0.5rem 1rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); border-radius: 100px; color: #ef4444; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem; width: fit-content;">Libération de Place</span>
            <h2>Enregistrer un Départ</h2>
            <p>Clôturez la session de stationnement et procédez au paiement sécurisé.</p>
        </div>
    </div>

    <div class="container" style="max-width: 900px;">
        <div class="section-header" style="margin-bottom: 2rem;">
            <div></div>
            <p style="color: var(--text-muted);">Sélectionnez un véhicule et le mode de paiement souhaité.</p>
        </div>

        <?php if($success) echo "<div class='success' style='margin-bottom: 2rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; padding: 1.5rem; border-radius: 16px; font-size: 1.1rem;'>$success</div>"; ?>
        <?php if($error) echo "<div class='error' style='margin-bottom: 2rem; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.2); color: #ef4444; padding: 1rem; border-radius: 12px;'>$error</div>"; ?>

        <form method="POST" action="" style="max-width: 100%;" id="payment-form">
            <div class="card" style="border: none; box-shadow: none; padding: 0;">
                <label for="id_stationnement">Véhicule actuellement garé :</label>
                <select name="id_stationnement" id="id_stationnement" required style="font-size: 1rem; padding: 1rem;">
                    <option value="">-- Sélectionnez un véhicule --</option>
                    <?php foreach($stationnements as $s): ?>
                        <option value="<?php echo $s['id_stationnement']; ?>">
                            <?php echo htmlspecialchars($s['immatriculation'] . " - " . $s['nom'] . " " . $s['prenom'] . " (Place: " . $s['numero_place'] . ")"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label style="margin-top: 2rem;">Mode de paiement préféré :</label>
                <div class="payment-selector">
                    <label class="pay-btn momo active" for="pay_momo">
                        <input type="radio" name="mode_paiement" id="pay_momo" value="momo" checked>
                        <i class="ph-bold ph-smartphone"></i>
                        <span>MTN MoMo</span>
                    </label>
                    <label class="pay-btn orange" for="pay_orange">
                        <input type="radio" name="mode_paiement" id="pay_orange" value="orange">
                        <i class="ph-bold ph-device-mobile"></i>
                        <span>Orange Money</span>
                    </label>
                    <label class="pay-btn carte" for="pay_carte">
                        <input type="radio" name="mode_paiement" id="pay_carte" value="carte">
                        <i class="ph-bold ph-credit-card"></i>
                        <span>Carte Bancaire</span>
                    </label>
                    <label class="pay-btn" for="pay_cash">
                        <input type="radio" name="mode_paiement" id="pay_cash" value="especes">
                        <i class="ph-bold ph-money"></i>
                        <span>Espèces</span>
                    </label>
                </div>

                <div style="background: rgba(255,255,255,0.03); padding: 1.5rem; border-radius: var(--radius); border: 1px dashed var(--glass-border); margin-bottom: 1.5rem;">
                    <p style="margin: 0; font-size: 0.875rem; color: var(--text-muted);">Tarif : <strong style="color: #fff;"><?php echo $tarif_horaire; ?> FCFA / h</strong></p>
                    <p style="margin: 0.5rem 0 0; font-size: 0.75rem; color: rgba(255,255,255,0.3);">Une simulation de paiement sera lancée après validation.</p>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; padding: 1.25rem; font-size: 1.1rem;">
                    Enregistrer la Sortie & Facturer
                </button>
            </div>
        </form>

        <div id="payment-overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(2, 6, 23, 0.9); backdrop-filter: blur(10px); z-index: 9999; flex-direction: column; justify-content: center; align-items: center; color: #fff;">
            <div class="loader" style="width: 50px; height: 50px; border: 3px solid rgba(99, 102, 241, 0.2); border-top: 3px solid var(--primary); border-radius: 50%; animation: spin 1s linear infinite; margin-bottom: 2rem;"></div>
            <h3 id="payment-status">Initiation du paiement...</h3>
            <p style="color: var(--text-muted); font-size: 0.875rem;">Veuillez valider l'opération sur votre téléphone si nécessaire.</p>
        </div>

        <style>
            @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        </style>

        <script>
            document.querySelectorAll('.pay-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    // Désélectionner les autres
                    document.querySelectorAll('.pay-btn').forEach(b => b.classList.remove('active'));
                    // Activer celui-ci
                    this.classList.add('active');
                    // Forcer le check du radio bouton interne
                    const radio = this.querySelector('input[type="radio"]');
                    if (radio) radio.checked = true;
                });
            });

            document.getElementById('payment-form').addEventListener('submit', function(e) {
                const mode = document.querySelector('input[name="mode_paiement"]:checked').value;
                if (mode !== 'especes') {
                    e.preventDefault();
                    const overlay = document.getElementById('payment-overlay');
                    const status = document.getElementById('payment-status');
                    overlay.style.display = 'flex';
                    
                    status.innerText = "Connexion au réseau " + mode.toUpperCase() + "...";
                    
                    setTimeout(() => {
                        status.innerText = "Transaction en cours de validation...";
                        setTimeout(() => {
                            overlay.style.display = 'none';
                            this.submit(); // Finalement soumettre le formulaire
                        }, 2500);
                    }, 1500);
                }
            });
        </script>

        <p style="margin-top: 2rem;"><a href="liste_stationnement.php" style="color: var(--text-muted);">← Retour à l'historique</a></p>
    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>

