<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Calculer dynamiquement le chemin vers la racine du projet
$script_name = $_SERVER['SCRIPT_NAME'];
$base_path = "";
if (strpos($script_name, '/pages/') !== false) {
    $base_path = "../../";
} else {
    $base_path = "";
}

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['user_id'])) {
    header("Location: " . $base_path . "index.php");
    exit;
}
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <i class="ph-fill ph-car-profile" style="font-size: 2rem; color: var(--primary);"></i>
        <span>Parking Pro</span>
    </div>

    
    <nav class="sidebar-nav">
        <div class="nav-group">Principal</div>
        <ul>
            <li><a href="<?php echo $base_path; ?>dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="ph ph-squares-four"></i> Tableau de bord
            </a></li>
        </ul>

        <div class="nav-group">Gestion</div>
        <ul>
            <li><a href="<?php echo $base_path; ?>pages/stationnement/enregistrer_entree.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'enregistrer_entree.php' ? 'active' : ''; ?>">
                <i class="ph ph-arrow-square-in"></i> Arrivées
            </a></li>
            <li><a href="<?php echo $base_path; ?>pages/stationnement/enregistrer_sortie.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'enregistrer_sortie.php' ? 'active' : ''; ?>">
                <i class="ph ph-arrow-square-out"></i> Départs
            </a></li>
            <li><a href="<?php echo $base_path; ?>pages/stationnement/liste_stationnement.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'liste_stationnement.php' ? 'active' : ''; ?>">
                <i class="ph ph-clock-counter-clockwise"></i> Historique
            </a></li>
        </ul>

        <div class="nav-group">Configuration</div>
        <ul>
            <li><a href="<?php echo $base_path; ?>pages/personne/liste_personne.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'liste_personne.php' ? 'active' : ''; ?>">
                <i class="ph ph-users"></i> Personnes
            </a></li>
            <li><a href="<?php echo $base_path; ?>pages/vehicule/liste_vehicule.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'liste_vehicule.php' ? 'active' : ''; ?>">
                <i class="ph ph-car"></i> Véhicules
            </a></li>
            <li><a href="<?php echo $base_path; ?>pages/place/liste_place.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'liste_place.php' ? 'active' : ''; ?>">
                <i class="ph ph-map-pin"></i> Places
            </a></li>
        </ul>
    </nav>


    <div class="sidebar-footer">
        <a href="<?php echo $base_path; ?>logout.php" class="logout-btn">
            <i class="ph ph-sign-out"></i> Déconnexion
        </a>
    </div>

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</aside>


<div class="main-content">
    <header>
        <h1><?php 
            // Titre dynamique basé sur la page
            $page = basename($_SERVER['PHP_SELF'], ".php");
            echo ucwords(str_replace("_", " ", $page));
        ?></h1>

        <div class="header-actions">
            <div class="search-bar">
                <i class="ph ph-magnifying-glass"></i>
                <input type="text" placeholder="Rechercher...">
            </div>
            
            <div class="user-profile">
                <div class="user-info">
                    <span><?php echo $_SESSION['username'] ?? 'Admin'; ?></span>
                    <small>Administrateur</small>
                </div>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)); ?>
                </div>
            </div>
        </div>
    </header>

