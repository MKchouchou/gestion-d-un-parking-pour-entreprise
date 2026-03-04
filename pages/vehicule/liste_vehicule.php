
<?php
require_once("../../connexion.php");

// Supprimer un véhicule si "delete" est présent dans l'URL
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM vehicule WHERE id_vehicule = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    header("Location: liste_vehicule.php"); // rafraîchir la page après suppression
    exit;
}

// Récupérer le terme de recherche
$search = isset($_GET['search']) ? htmlspecialchars(trim($_GET['search'])) : '';

// Construire la requête SQL dynamiquement
$sql = "
    SELECT v.id_vehicule, v.immatriculation, v.marque, v.couleur, 
           p.nom, p.prenom, p.type_personne
    FROM vehicule v
    JOIN personne p ON v.id_personne = p.id_personne
    WHERE 1=1
";
$params = [];

if ($search != '') {
    $sql .= " AND (v.immatriculation LIKE :search OR v.marque LIKE :search OR p.nom LIKE :search OR p.prenom LIKE :search)";
    $params[':search'] = "%$search%";
}

$sql .= " ORDER BY v.immatriculation ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$vehicules = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des véhicules</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>
<body>
    <?php include("../../includes/header.php"); ?>

    <div class="hero-banner hero-vehicule">
        <div class="hero-overlay">
            <span style="display: inline-block; padding: 0.5rem 1rem; background: rgba(99, 102, 241, 0.2); border: 1px solid rgba(99, 102, 241, 0.3); border-radius: 100px; color: #818cf8; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem; width: fit-content;">Parc Automobile</span>
            <h2>Gestion des Véhicules</h2>
            <p>Consultez et gérez l'ensemble des véhicules enregistrés dans votre système.</p>
        </div>
    </div>

    <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div></div>
        <a href="ajouter_vehicule.php" class="btn btn-primary">
            <i class="ph-bold ph-plus" style="margin-right: 0.5rem;"></i> Nouveau Véhicule
        </a>
    </div>


    <div class="card" style="margin-bottom: 2rem; padding: 1.5rem;">
        <form method="GET" action="" style="display: flex; gap: 1rem; align-items: flex-end; background: none; padding: 0; box-shadow: none; max-width: 100%;">
            <div style="flex: 1;">
                <label for="search" style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem; display: block;">Rechercher</label>
                <div class="search-bar" style="width: 100%;">
                    <i class="ph ph-magnifying-glass"></i>
                    <input type="text" name="search" id="search" placeholder="Immatriculation, marque ou propriétaire..." value="<?php echo $search; ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="height: 42px;">Filtrer</button>
            <?php if($search != ''): ?>
                <a href="liste_vehicule.php" class="btn" style="height: 42px; background: rgba(255,255,255,0.05); color: #fff; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">Effacer</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-wrapper">

        <table border="0">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Immatriculation</th>
                    <th>Marque</th>
                    <th>Couleur</th>
                    <th>Propriétaire</th>
                    <th>Type</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($vehicules) > 0): ?>
                    <?php foreach($vehicules as $v): ?>
                        <tr>
                            <td><?php echo $v['id_vehicule']; ?></td>
                            <td><?php echo htmlspecialchars($v['immatriculation']); ?></td>
                            <td><?php echo htmlspecialchars($v['marque']); ?></td>
                            <td><?php echo htmlspecialchars($v['couleur']); ?></td>
                            <td><?php echo htmlspecialchars($v['nom'] . " " . $v['prenom']); ?></td>
                            <td><?php echo $v['type_personne']; ?></td>
                            <td class="action-links">
                                <a href="modifier_vehicule.php?id=<?php echo $v['id_vehicule']; ?>" title="Modifier">
                                    <i class="ph ph-note-pencil" style="font-size: 1.25rem;"></i>
                                </a>
                                <a href="liste_vehicule.php?delete=<?php echo $v['id_vehicule']; ?>" 
                                   onclick="return confirm('Voulez-vous vraiment supprimer ce véhicule ?');" 
                                   style="color: var(--danger);" title="Supprimer">
                                    <i class="ph ph-trash" style="font-size: 1.25rem;"></i>
                                </a>
                            </td>


                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">Aucun véhicule trouvé.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>
