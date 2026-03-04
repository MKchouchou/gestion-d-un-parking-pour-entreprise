<?php
require_once 'connexion.php';

// Initialisation des variables pour éviter les warnings
$total_places = 0;
$places_libres = 0;
$places_occupees = 0;
$vehicules_present = 0;
$total_ca = 0.0;
$ca_jour = 0.0;
$derniers_vehicules = [];

try {
    // Compter le nombre total de places
    $total_places = (int)$pdo->query("SELECT COUNT(*) FROM place")->fetchColumn();

    // Compter les places libres
    $places_libres = (int)$pdo->query("SELECT COUNT(*) FROM place WHERE statut='libre'")->fetchColumn();

    // Compter les places occupées
    $places_occupees = (int)$pdo->query("SELECT COUNT(*) FROM place WHERE statut='occupee' OR statut='occupé'")->fetchColumn();

    // Nombre de véhicules actuellement dans le parking (date_sortie IS NULL)
    $vehicules_present = (int)$pdo->query("SELECT COUNT(*) FROM stationnement WHERE date_sortie IS NULL")->fetchColumn();

    // Chiffre d'affaires total
    $total_ca = (float)$pdo->query("SELECT SUM(montant_total) FROM stationnement")->fetchColumn() ?: 0;

    // Chiffre d'affaires du jour (CURDATE())
    $ca_jour = (float)$pdo->query("SELECT SUM(montant_total) FROM stationnement WHERE date_sortie = CURDATE()")->fetchColumn() ?: 0;

    // Les 5 derniers véhicules entrés (Activité récente)
    $stmt = $pdo->query("
        SELECT v.immatriculation, p.nom, p.prenom, s.date_entree
        FROM stationnement s
        JOIN vehicule v ON s.id_vehicule = v.id_vehicule
        JOIN personne p ON v.id_personne = p.id_personne
        ORDER BY s.id_stationnement DESC
        LIMIT 5
    ");
    $derniers_vehicules = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // En cas d'erreur SQL, on garde les valeurs par défaut
    error_log("Erreur Dashboard : " . $e->getMessage());
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord - Parking</title>
    <link rel="stylesheet" href="CSS/style.css?v=2.3">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <?php include("includes/header.php"); ?>

    <div class="hero-banner">
        <div class="hero-overlay">
            <span style="display: inline-block; padding: 0.5rem 1rem; background: rgba(99, 102, 241, 0.2); border: 1px solid rgba(99, 102, 241, 0.3); border-radius: 100px; color: #818cf8; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 1rem; width: fit-content;">Vision Panoramique</span>
            <h2>Bienvenue sur Parking Pro</h2>
            <p>Optimisez l'espace, sécurisez les flux et visualisez vos revenus en temps réel avec notre interface nouvelle génération.</p>
        </div>
    </div>

    <div class="card-container">
        <div class="card">
            <div class="card-icon"><i class="ph ph-parking"></i></div>
            <h3>Places Totales</h3>
            <p><?php echo $total_places; ?></p>
        </div>
        <div class="card">
            <div class="card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--success);"><i class="ph ph-check-circle"></i></div>
            <h3 style="color: var(--success);">Disponibles</h3>
            <p style="color: var(--success);"><?php echo $places_libres; ?></p>
        </div>
        <div class="card">
            <div class="card-icon" style="background: rgba(239, 68, 68, 0.1); color: var(--danger);"><i class="ph ph-warning-circle"></i></div>
            <h3 style="color: var(--danger);">Occupées</h3>
            <p style="color: var(--danger);"><?php echo $places_occupees; ?></p>
        </div>
        <div class="card">
            <div class="card-icon"><i class="ph ph-car"></i></div>
            <h3>Véhicules en site</h3>
            <p><?php echo $vehicules_present; ?></p>
        </div>
        <div class="card" style="background: linear-gradient(135deg, var(--primary) 0%, #a855f7 100%); color: white;">
            <div class="card-icon" style="background: rgba(255,255,255,0.1); color: white;"><i class="ph ph-currency-circle-dollar"></i></div>
            <h3 style="color: rgba(255,255,255,0.8);">Revenu Total</h3>
            <p style="color: white;"><?php echo number_format($total_ca, 0, ',', ' '); ?> <span style="font-size: 1rem;">FCFA</span></p>
        </div>
        <div class="card">
            <div class="card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--success);"><i class="ph ph-trend-up"></i></div>
            <h3>Recette du Jour</h3>
            <p style="color: var(--success);"><?php echo number_format($ca_jour, 0, ',', ' '); ?> <span style="font-size: 1rem;">FCFA</span></p>
        </div>
    </div>


    <div class="card-container" style="grid-template-columns: 2fr 1fr;">
        <div class="card" style="min-height: 400px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h3 style="margin: 0;">Activité d'occupation</h3>
                <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">Dernières 24 heures</span>
            </div>
            <div style="height: 300px;">
                <canvas id="occupancyChart"></canvas>
            </div>
        </div>
        <div class="card">
            <h3>Statut de Capacité</h3>
            <div style="text-align: center; padding: 2rem 0;">
                <div style="font-size: 3.5rem; font-weight: 800; color: #6366f1; margin-bottom: 0.5rem;">
                    <?php echo $total_places > 0 ? round(($places_occupees / $total_places) * 100) : 0; ?>%
                </div>
                <div style="font-size: 0.875rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em;">Remplissage</div>
                
                <div style="margin-top: 2.5rem; text-align: left;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.875rem;">
                        <span style="color: var(--text-muted);">En ce moment</span>
                        <strong style="color: #fff;"><?php echo $vehicules_present; ?> / <?php echo $total_places; ?></strong>
                    </div>
                    <div style="width: 100%; height: 8px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden;">
                        <div style="width: <?php echo $total_places > 0 ? ($places_occupees / $total_places) * 100 : 0; ?>%; height: 100%; background: var(--primary); border-radius: 10px;"></div>
                    </div>
                </div>

                <a href="pages/stationnement/enregistrer_entree.php" class="btn btn-primary" style="width: 100%; justify-content: center; margin-top: 2.5rem; padding: 1.25rem; font-size: 1rem;">
                    <i class="ph-bold ph-plus" style="margin-right: 0.5rem;"></i> Nouvelle Entrée
                </a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('occupancyChart').getContext('2d');
            
            // Créer un dégradé pour le graphique
            const gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, 'rgba(79, 70, 229, 0.4)');
            gradient.addColorStop(1, 'rgba(79, 70, 229, 0.0)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00'],
                    datasets: [{
                        label: 'Occupation',
                        data: [5, 12, 18, 22, 15, 10, 4],
                        borderColor: '#4f46e5',
                        backgroundColor: gradient,
                        fill: true,
                        tension: 0.4,
                        borderWidth: 4,
                        pointRadius: 0,
                        pointHoverRadius: 6,
                        pointHoverBackgroundColor: '#4f46e5',
                        pointHoverBorderColor: '#fff',
                        pointHoverBorderWidth: 3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#1e293b',
                            titleFont: { family: 'Plus Jakarta Sans', size: 13 },
                            bodyFont: { family: 'Plus Jakarta Sans', size: 13 },
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: false
                        }
                    },
                    scales: { 
                        y: { 
                            beginAtZero: true, 
                            max: <?php echo $total_places > 0 ? $total_places + 5 : 10; ?>,
                            grid: { color: 'rgba(226, 232, 240, 0.5)', drawBorder: false },
                            ticks: { 
                                font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' },
                                color: '#94a3b8',
                                padding: 10
                            }
                        }, 
                        x: { 
                            grid: { display: false },
                            ticks: { 
                                font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' },
                                color: '#94a3b8',
                                padding: 10
                            }
                        } 
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index',
                    }
                }
            });
        });
    </script>

    <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; margin-top: 2rem;">
        <h2 style="margin: 0; color: #fff;">Activités récentes</h2>
        <a href="pages/stationnement/liste_stationnement.php" class="btn btn-primary" style="background: rgba(255,255,255,0.05); color: #fff; border: 1px solid var(--glass-border);">Historique complet</a>
    </div>

    <div class="card" style="padding: 2.5rem;">
        <div class="timeline">
            <?php if(count($derniers_vehicules) > 0): ?>
                <?php foreach($derniers_vehicules as $v): ?>
                    <div class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="timeline-content">
                            <span class="timeline-time"><?php echo date('H:i', strtotime($v['date_entree'])); ?> — <?php echo date('d/m/Y', strtotime($v['date_entree'])); ?></span>
                            <div class="timeline-title">
                                <i class="ph ph-car" style="color: var(--primary); margin-right: 0.5rem;"></i>
                                Arrivée de <strong><?php echo htmlspecialchars($v['immatriculation']); ?></strong>
                            </div>
                            <div class="timeline-desc">
                                Propriétaire : <?php echo htmlspecialchars($v['nom'] . " " . $v['prenom']); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: var(--text-muted);">Aucune activité récente.</p>
            <?php endif; ?>
        </div>
    </div>


    <?php include("includes/footer.php"); ?>
</body>
</html>
