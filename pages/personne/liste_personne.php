
<?php
require_once("../../connexion.php");

// Supprimer une personne si "delete" est présent dans l'URL
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM personne WHERE id_personne = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    header("Location: liste_personne.php"); // rafraîchir la page après suppression
    exit;
}

// Récupérer le terme de recherche
$search = isset($_GET['search']) ? htmlspecialchars(trim($_GET['search'])) : '';
$type_filter = isset($_GET['type_personne']) ? htmlspecialchars(trim($_GET['type_personne'])) : '';

// Construire la requête SQL dynamiquement
$sql = "SELECT * FROM personne WHERE 1=1";
$params = [];

if ($search != '') {
    $sql .= " AND (nom LIKE :search OR prenom LIKE :search OR telephone LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($type_filter != '') {
    $sql .= " AND type_personne = :type_personne";
    $params[':type_personne'] = $type_filter;
}

$sql .= " ORDER BY nom ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$personnes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des personnes</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>
<body>
    <?php include("../../includes/header.php"); ?>

    <div class="hero-banner hero-personne">
        <div class="hero-overlay">
            <span style="display: inline-block; padding: 0.5rem 1rem; background: rgba(99, 102, 241, 0.2); border: 1px solid rgba(99, 102, 241, 0.3); border-radius: 100px; color: #818cf8; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem; width: fit-content;">Répertoire Clients</span>
            <h2>Gestion des Personnes</h2>
            <p>Administrez les fiches des propriétaires et conducteurs utilisant votre parking.</p>
        </div>
    </div>

    <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div></div>
        <a href="ajouter_personne.php" class="btn btn-primary">
            <i class="ph-bold ph-plus" style="margin-right: 0.5rem;"></i> Nouvelle Personne
        </a>
    </div>


    <div class="card" style="margin-bottom: 2rem; padding: 1.5rem;">
        <form method="GET" action="" style="display: flex; gap: 1rem; align-items: flex-end; background: none; padding: 0; box-shadow: none; max-width: 100%;">
            <div style="flex: 1;">
                <label for="search" style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem; display: block;">Rechercher</label>
                <div class="search-bar" style="width: 100%;">
                    <i class="ph ph-magnifying-glass"></i>
                    <input type="text" name="search" id="search" placeholder="Nom, prénom ou téléphone..." value="<?php echo $search; ?>">
                </div>
            </div>
            <div style="width: 200px;">
                <label for="type_personne" style="font-size: 0.75rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; margin-bottom: 0.5rem; display: block;">Type</label>
                <select name="type_personne" id="type_personne" style="margin: 0; padding: 0.625rem;">
                    <option value="">Tous les types</option>
                    <option value="Permanent" <?php echo $type_filter == 'Permanent' ? 'selected' : ''; ?>>Permanent</option>
                    <option value="Occasionnel" <?php echo $type_filter == 'Occasionnel' ? 'selected' : ''; ?>>Occasionnel</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="height: 42px;">Filtrer</button>
            <?php if($search != '' || $type_filter != ''): ?>
                <a href="liste_personne.php" class="btn" style="height: 42px; background: rgba(255,255,255,0.05); color: #fff; display: flex; align-items: center; justify-content: center; border: 1px solid var(--glass-border);">Effacer</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-wrapper">

        <table border="0">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Téléphone</th>
                    <th>Type</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($personnes) > 0): ?>
                    <?php foreach($personnes as $p): ?>
                        <tr>
                            <td><?php echo $p['id_personne']; ?></td>
                            <td><?php echo htmlspecialchars($p['nom']); ?></td>
                            <td><?php echo htmlspecialchars($p['prenom']); ?></td>
                            <td><?php echo htmlspecialchars($p['telephone']); ?></td>
                            <td><?php echo $p['type_personne']; ?></td>
                            <td class="action-links">
                                <a href="modifier_personne.php?id=<?php echo $p['id_personne']; ?>" title="Modifier">
                                    <i class="ph ph-note-pencil" style="font-size: 1.25rem;"></i>
                                </a>
                                <a href="liste_personne.php?delete=<?php echo $p['id_personne']; ?>" 
                                   onclick="return confirm('Voulez-vous vraiment supprimer cette personne ?');" 
                                   style="color: var(--danger);" title="Supprimer">
                                    <i class="ph ph-trash" style="font-size: 1.25rem;"></i>
                                </a>
                            </td>


                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">Aucune personne trouvée.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>


    <?php include("../../includes/footer.php"); ?>
</body>
</html>
