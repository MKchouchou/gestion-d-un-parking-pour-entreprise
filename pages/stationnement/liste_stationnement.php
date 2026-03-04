<?php
require_once("../../connexion.php");

// Récupérer les paramètres de recherche
$search = isset($_GET['search']) ? htmlspecialchars(trim($_GET['search'])) : '';
$status_filter = isset($_GET['status']) ? htmlspecialchars(trim($_GET['status'])) : '';

// Construire la requête SQL dynamiquement
$sql = "
    SELECT s.id_stationnement, v.immatriculation, p.nom, p.prenom, 
           s.date_entree, s.heure_entree, s.date_sortie, s.heure_sortie,
           pl.numero_place, s.montant_total
    FROM stationnement s
    JOIN vehicule v ON s.id_vehicule = v.id_vehicule
    JOIN personne p ON v.id_personne = p.id_personne
    JOIN place pl ON s.id_place = pl.id_place
    WHERE 1=1
";
$params = [];

if ($search != '') {
    $sql .= " AND (v.immatriculation LIKE :search OR p.nom LIKE :search OR p.prenom LIKE :search OR pl.numero_place LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($status_filter == 'en_cours') {
    $sql .= " AND s.date_sortie IS NULL";
} elseif ($status_filter == 'termine') {
    $sql .= " AND s.date_sortie IS NOT NULL";
}

$sql .= " ORDER BY s.date_entree DESC, s.heure_entree DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stationnements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Historique des stationnements</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>
<body>
    <?php include("../../includes/header.php"); ?>

    <div class="hero-banner hero-stats">
        <div class="hero-overlay">
            <span style="display: inline-block; padding: 0.5rem 1rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 100px; color: #10b981; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem; width: fit-content;">Flux & Trafic</span>
            <h2>Historique des Mouvements</h2>
            <p>Suivez en temps réel les entrées et sorties de véhicules pour une gestion optimale.</p>
        </div>
    </div>

    <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <h2 style="margin: 0; color: #fff;">Historique Stationnement</h2>
        <div class="actions" style="display: flex; gap: 1rem;">
            <a href="enregistrer_entree.php" class="btn btn-primary">
                <i class="ph-bold ph-arrow-square-in" style="margin-right: 0.5rem;"></i> Nouvelle Arrivée
            </a>
            <a href="enregistrer_sortie.php" class="btn btn-primary" style="background-color: var(--secondary);">
                <i class="ph-bold ph-arrow-square-out" style="margin-right: 0.5rem;"></i> Gérer le Départ
            </a>
        </div>
    </div>


    <div class="card" style="margin-bottom: 2rem; padding: 1.5rem;">
        <form method="GET" action="" style="display: flex; gap: 1rem; align-items: flex-end; background: none; padding: 0; box-shadow: none; max-width: 100%;">
            <div style="flex: 1;">
                <label for="search" style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem; display: block;">Rechercher</label>
                <div class="search-bar" style="width: 100%;">
                    <i class="ph ph-magnifying-glass"></i>
                    <input type="text" name="search" id="search" placeholder="Immatriculation, propriétaire ou place..." value="<?php echo $search; ?>">
                </div>
            </div>
            <div style="width: 200px;">
                <label for="status" style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem; display: block;">Statut</label>
                <select name="status" id="status" style="margin: 0; padding: 0.625rem;">
                    <option value="">Tous les statuts</option>
                    <option value="en_cours" <?php echo $status_filter == 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                    <option value="termine" <?php echo $status_filter == 'termine' ? 'selected' : ''; ?>>Terminé</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="height: 42px;">Filtrer</button>
            <?php if($search != '' || $status_filter != ''): ?>
                <a href="liste_stationnement.php" class="btn" style="height: 42px; background: rgba(255,255,255,0.05); color: #fff; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">Effacer</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-wrapper">

        <table border="0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Véhicule</th>
                    <th>Place</th>
                    <th>Propriétaire</th>
                    <th>Entrée</th>
                    <th>Sortie</th>
                    <th>Montant</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($stationnements) > 0): ?>
                    <?php foreach($stationnements as $s): ?>
                        <tr>
                            <td><?php echo $s['id_stationnement']; ?></td>
                            <td><strong><?php echo htmlspecialchars($s['immatriculation']); ?></strong></td>
                            <td><?php echo htmlspecialchars($s['numero_place']); ?></td>
                            <td><?php echo htmlspecialchars($s['nom'] . " " . $s['prenom']); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($s['date_entree'] . ' ' . $s['heure_entree'])); ?></td>
                            <td>
                                <?php if ($s['date_sortie']): ?>
                                    <?php echo date('d/m/Y H:i', strtotime($s['date_sortie'] . ' ' . $s['heure_sortie'])); ?>
                                <?php else: ?>
                                    <span class="badge" style="background: rgba(245, 158, 11, 0.1); color: var(--warning); border: 1px solid rgba(245, 158, 11, 0.2);">
                                        <i class="ph ph-clock" style="margin-right: 0.25rem;"></i> En cours
                                    </span>
                                <?php endif; ?>

                            </td>
                            <td style="font-weight: 700; color: var(--primary);">
                                <?php echo $s['montant_total'] > 0 ? (number_format($s['montant_total'], 0, ',', ' ') . " FCFA") : "-"; ?>
                            </td>
                            <td>
                                <?php if($s['date_sortie']): ?>
                                    <span style="font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); font-weight: 800;">
                                        <?php 
                                            $mode = $s['mode_paiement'] ?? 'especes';
                                            echo ($mode == 'momo' ? '🟠 MoMo' : ($mode == 'orange' ? '🍊 Orange' : ($mode == 'carte' ? '💳 Carte' : '💵 Espèces')));
                                        ?>
                                    </span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">Aucun stationnement trouvé.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>


    <?php include("../../includes/footer.php"); ?>
</body>
</html>
