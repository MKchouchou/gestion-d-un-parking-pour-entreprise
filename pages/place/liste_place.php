<?php
require_once("../../connexion.php");

// Supprimer une place si "delete" est présent dans l'URL
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM place WHERE id_place = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    header("Location: liste_place.php");
    exit;
}

// Récupérer toutes les places avec le nom du réservataire
$stmt = $pdo->query("
    SELECT pl.*, p.nom, p.prenom, p.type_personne
    FROM place pl
    LEFT JOIN personne p ON pl.id_personne_reservee = p.id_personne
    ORDER BY pl.niveau ASC, pl.numero_place ASC
");
$places = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des places</title>
    <link rel="stylesheet" href="../../CSS/style.css?v=2.3">
</head>

<body>
    <?php include("../../includes/header.php"); ?>

    <div class="hero-banner hero-place">
        <div class="hero-overlay">
            <span style="display: inline-block; padding: 0.5rem 1rem; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 100px; color: #10b981; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem; width: fit-content;">Plan d'Occupation</span>
            <h2>Places de Parking</h2>
            <p>Visonnez la disponibilité de vos emplacements et gérez les réservations en un clic.</p>
        </div>
    </div>

    <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
        <div></div>
        <div style="display: flex; gap: 1rem;">
            <a href="reserver_place.php" class="btn" style="background: rgba(99, 102, 241, 0.1); color: #818cf8; border: 1px solid rgba(99, 102, 241, 0.2);">Réserver une place</a>
            <a href="ajouter_place.php" class="btn btn-primary">Nouvelle place</a>
        </div>
    </div>

    <div class="table-wrapper">
        <table border="0">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Numéro</th>
                    <th>Niveau</th>
                    <th>Statut</th>
                    <th>Réservée à</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($places) > 0): ?>
                    <?php foreach($places as $pl): ?>
                        <tr>
                            <td><?php echo $pl['id_place']; ?></td>
                            <td><?php echo htmlspecialchars($pl['numero_place']); ?></td>
                            <td><?php echo htmlspecialchars($pl['niveau']); ?></td>
                            <td>
                                <span class="badge" style="background: <?php echo $pl['statut'] == 'libre' ? 'rgba(16, 185, 129, 0.2)' : 'rgba(239, 68, 68, 0.2)'; ?>; color: <?php echo $pl['statut'] == 'libre' ? '#10b981' : '#ef4444'; ?>; padding: 6px 12px; border-radius: 8px; font-size: 11px; font-weight: 700; border: 1px solid <?php echo $pl['statut'] == 'libre' ? 'rgba(16, 185, 129, 0.3)' : 'rgba(239, 68, 68, 0.3)'; ?>;">
                                    <?php echo ucfirst($pl['statut']); ?>
                                </span>
                            </td>

                            <td>
                                <?php 
                                    if ($pl['id_personne_reservee']) {
                                        echo htmlspecialchars($pl['nom'] . " " . $pl['prenom'] . " (" . $pl['type_personne'] . ")");
                                    } else {
                                        echo "Aucune";
                                    }
                                ?>
                            </td>
                            <td class="action-links">
                                <a href="modifier_place.php?id=<?php echo $pl['id_place']; ?>">Modifier</a>
                                <a href="liste_place.php?delete=<?php echo $pl['id_place']; ?>" 
                                   onclick="return confirm('Voulez-vous vraiment supprimer cette place ?');" style="color: var(--danger);">Supprimer</a>
                            </td>

                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">Aucune place trouvée.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php include("../../includes/footer.php"); ?>
</body>
</html>

