<?php
$titre_page = "Accueil";
require_once __DIR__ . '/includes/header.php';

// Simulation d'avis validés (remplacer par requête BDD)
$avis = [
  [
    'note'      => 5,
    'texte'     => "Une prestation absolument exceptionnelle pour notre mariage. Julie et José ont su créer une ambiance magique avec des plats savoureux et un service impeccable.",
    'prenom_nom'=> "Sophie M.",
    'date'      => "Décembre 2024"
  ],
  [
    'note'      => 5,
    'texte'     => "Nous avons commandé le menu Noël pour 20 personnes. Tout était parfait, du premier plat au dessert. Je recommande vivement !",
    'prenom_nom'=> "Pierre L.",
    'date'      => "Janvier 2025"
  ],
  [
    'note'      => 4,
    'texte'     => "Très bonne prestation pour notre séminaire d'entreprise. Ponctuel, professionnel, et les mets étaient délicieux. On fera appel à eux sans hésiter.",
    'prenom_nom'=> "Marie-Claire D.",
    'date'      => "Février 2025"
  ],
];
?>

<!-- ===== SECTION HERO ===== -->
<section class="hero" aria-label="Bienvenue chez Vite et Gourmand">
  <div class="hero-content">
    <span class="hero-badge" role="text">Traiteur Bordelais depuis 25 ans</span>
    <h1>L'art de cuisiner<br><em>vos moments</em></h1>
    <p>
      Julie et José mettent leur passion au service de votre table pour Noël,
      Pâques, mariages et tous vos événements.
    </p>
    <div class="hero-btns">
      <a href="/pages/menus.php" class="btn btn-or">
        <i class="bi bi-book" aria-hidden="true"></i> Découvrir nos menus
      </a>
      <a href="/pages/contact.php" class="btn btn-outline">
        <i class="bi bi-envelope" aria-hidden="true"></i> Nous contacter
      </a>
    </div>
  </div>
</section>

<!-- ===== BANDE STATS ===== -->
<section class="stats-band" aria-label="Chiffres clés">
  <div class="container">
    <div class="stats-grid">
      <div class="stat-item">
        <span class="stat-number" aria-label="25 ans d'expérience">25</span>
        <span class="stat-label">Ans d'expérience</span>
      </div>
      <div class="stat-item">
        <span class="stat-number" aria-label="Plus de 500 événements">500+</span>
        <span class="stat-label">Événements réalisés</span>
      </div>
      <div class="stat-item">
        <span class="stat-number" aria-label="Plus de 20 menus">20+</span>
        <span class="stat-label">Menus disponibles</span>
      </div>
      <div class="stat-item">
        <span class="stat-number" aria-label="98% de satisfaction">98%</span>
        <span class="stat-label">Clients satisfaits</span>
      </div>
    </div>
  </div>
</section>

<!-- ===== PRÉSENTATION ENTREPRISE ===== -->
<section class="presentation section-padding" id="presentation" aria-labelledby="titre-presentation">
  <div class="container">
    <div class="presentation-grid">

      <!-- Image -->
      <div class="presentation-img" aria-hidden="true">
        <img
          src="https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=700&q=80"
          alt="Julie et José en cuisine, préparant un repas traiteur"
          loading="lazy"
          width="600" height="500"
        />
      </div>

      <!-- Texte -->
      <div class="presentation-text">
        <h2 class="titre-section" id="titre-presentation">Notre histoire,<br>votre plaisir</h2>
        <div class="separateur" role="presentation"></div>
        <p>
          Fondée il y a 25 ans à Bordeaux, <strong>Vite &amp; Gourmand</strong> est née de
          la passion de Julie et José pour la gastronomie. Ce duo complice allie créativité
          culinaire et rigueur professionnelle pour offrir des prestations de traiteur
          d'exception.
        </p>
        <p>
          Que ce soit pour un simple repas de Noël en famille ou un grand événement
          d'entreprise, nos menus sont pensés pour s'adapter à chaque occasion, chaque
          budget et chaque régime alimentaire.
        </p>
        <div class="tags" aria-label="Spécialités">
          <span class="tag"><i class="bi bi-check-circle" aria-hidden="true"></i> Végétarien</span>
          <span class="tag"><i class="bi bi-check-circle" aria-hidden="true"></i> Vegan</span>
          <span class="tag"><i class="bi bi-check-circle" aria-hidden="true"></i> Classique</span>
          <span class="tag"><i class="bi bi-check-circle" aria-hidden="true"></i> Sans allergènes</span>
          <span class="tag"><i class="bi bi-check-circle" aria-hidden="true"></i> Sur-mesure</span>
        </div>
        <a href="/pages/menus.php" class="btn btn-primary">
          Voir tous nos menus <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>

    </div>
  </div>
</section>

<!-- ===== SECTION ÉQUIPE ===== -->
<section class="equipe section-padding" id="equipe" aria-labelledby="titre-equipe">
  <div class="container text-center">
    <h2 class="titre-section" id="titre-equipe">Notre équipe</h2>
    <div class="separateur" role="presentation"></div>
    <p class="sous-titre-section">
      Deux passionnés au service de votre table
    </p>

    <div class="equipe-grid">

      <!-- Julie -->
      <article class="carte-membre">
        <div class="membre-avatar" aria-hidden="true">J</div>
        <h3>Julie</h3>
        <p class="membre-role">Chef cuisinière &amp; co-fondatrice</p>
        <p>
          Formée dans les plus grandes tables bordelaises, Julie apporte sa créativité
          et sa maîtrise des saveurs à chaque prestation. Spécialiste des menus de saison
          et des plats végétariens.
        </p>
      </article>

      <!-- José -->
      <article class="carte-membre">
        <div class="membre-avatar" aria-hidden="true">J</div>
        <h3>José</h3>
        <p class="membre-role">Logistique &amp; co-fondateur</p>
        <p>
          Véritable pilier organisationnel, José assure que chaque livraison se déroule
          dans les meilleures conditions. Sa rigueur et son sens du service font de chaque
          événement une réussite.
        </p>
      </article>

    </div>
  </div>
</section>

<!-- ===== AVIS CLIENTS ===== -->
<section class="avis section-padding" id="avis" aria-labelledby="titre-avis">
  <div class="container text-center">
    <h2 class="titre-section" id="titre-avis">Ce que disent nos clients</h2>
    <div class="separateur" role="presentation"></div>
    <p class="sous-titre-section">
      Des avis authentiques, validés par notre équipe
    </p>

    <div class="avis-grid">
      <?php foreach ($avis as $a): ?>
        <article class="carte-avis">
          <!-- Étoiles -->
          <div class="etoiles" aria-label="Note : <?= $a['note'] ?> étoiles sur 5">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <i class="bi bi-star<?= $i <= $a['note'] ? '-fill' : '' ?>" aria-hidden="true"></i>
            <?php endfor; ?>
          </div>

          <p><?= htmlspecialchars($a['texte']) ?></p>

          <div class="avis-auteur">
            <div class="avis-initiale" aria-hidden="true">
              <?= strtoupper(substr($a['prenom_nom'], 0, 1)) ?>
            </div>
            <div>
              <p class="avis-nom"><?= htmlspecialchars($a['prenom_nom']) ?></p>
              <time class="avis-date"><?= htmlspecialchars($a['date']) ?></time>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

  </div>
</section>

<!-- ===== APPEL À L'ACTION ===== -->
<section
  style="background: linear-gradient(135deg, var(--bordeaux) 0%, var(--bordeaux-dark) 100%); padding: 80px 0; text-align: center; color: #fff;"
  aria-labelledby="titre-cta"
>
  <div class="container">
    <h2 id="titre-cta" style="font-family:'Playfair Display',serif; font-size:2.2rem; margin-bottom:16px;">
      Prêt à vivre une expérience culinaire unique ?
    </h2>
    <p style="font-size:1.1rem; opacity:0.88; margin-bottom:36px; max-width:560px; margin-left:auto; margin-right:auto;">
      Découvrez nos menus et passez commande en quelques clics.
      Livraison possible partout en Gironde.
    </p>
    <a href="/pages/menus.php" class="btn btn-or" style="font-size:1.05rem; padding:16px 40px;">
      Commander un menu <i class="bi bi-arrow-right" aria-hidden="true"></i>
    </a>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
