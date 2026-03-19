<?php
// Sécurité : démarrage de session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Page courante pour le menu actif
$page_courante = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="description" content="Vite &amp; Gourmand — Traiteur bordelais depuis 25 ans. Menus sur-mesure pour tous vos événements."/>
  <title><?= isset($titre_page) ? htmlspecialchars($titre_page) . ' | ' : '' ?>Vite &amp; Gourmand</title>

  <!-- Bootstrap 5 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <!-- CSS personnalisé -->
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar" role="navigation" aria-label="Navigation principale">
  <div class="container navbar-inner">

    <!-- Logo / Marque -->
    <a href="/index.php" class="navbar-brand" aria-label="Vite et Gourmand - Retour à l'accueil">
      <i class="bi bi-stars" aria-hidden="true"></i>
      Vite &amp; <span>Gourmand</span>
    </a>

    <!-- Bouton burger (mobile) -->
    <button class="navbar-toggler" id="navToggler" aria-expanded="false" aria-controls="navMenu" aria-label="Ouvrir le menu">
      <span></span><span></span><span></span>
    </button>

    <!-- Liens de navigation -->
    <ul class="navbar-nav" id="navMenu" role="list">
      <li role="listitem">
        <a href="/index.php" class="<?= $page_courante === 'index' ? 'active' : '' ?>" aria-current="<?= $page_courante === 'index' ? 'page' : 'false' ?>">
          Accueil
        </a>
      </li>
      <li role="listitem">
        <a href="/pages/menus.php" class="<?= $page_courante === 'menus' ? 'active' : '' ?>" aria-current="<?= $page_courante === 'menus' ? 'page' : 'false' ?>">
          Nos Menus
        </a>
      </li>
      <li role="listitem">
        <a href="/pages/contact.php" class="<?= $page_courante === 'contact' ? 'active' : '' ?>" aria-current="<?= $page_courante === 'contact' ? 'page' : 'false' ?>">
          Contact
        </a>
      </li>

      <?php if (isset($_SESSION['user_id'])): ?>
        <!-- Utilisateur connecté -->
        <li role="listitem">
          <a href="/pages/espace-utilisateur.php" class="<?= $page_courante === 'espace-utilisateur' ? 'active' : '' ?>">
            Mon Espace
          </a>
        </li>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'employe'): ?>
          <li role="listitem">
            <a href="/pages/espace-employe.php">Espace Employé</a>
          </li>
        <?php endif; ?>
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
          <li role="listitem">
            <a href="/pages/espace-admin.php">Espace Admin</a>
          </li>
        <?php endif; ?>
        <li role="listitem">
          <a href="/pages/deconnexion.php" class="btn btn-primary" style="padding: 8px 20px;">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i> Déconnexion
          </a>
        </li>
      <?php else: ?>
        <li role="listitem">
          <a href="/pages/login.php" class="btn btn-primary" style="padding: 8px 20px;">
            <i class="bi bi-person" aria-hidden="true"></i> Connexion
          </a>
        </li>
      <?php endif; ?>
    </ul>

  </div>
</nav>
<!-- ===== FIN NAVBAR ===== -->
