<?php
$titre_page = "Mentions légales";
require_once __DIR__ . '/../includes/header.php';
?>

<main id="contenu-principal" style="padding-top:90px; background:var(--creme); min-height:100vh;">

  <section style="background:var(--bordeaux); padding:50px 0 30px; text-align:center; color:#fff;">
    <div class="container">
      <h1 style="font-family:'Playfair Display',serif; font-size:2.2rem; margin-bottom:8px;">Mentions légales</h1>
      <p style="opacity:0.8;">Conformément à la loi n°2004-575 du 21 juin 2004 pour la confiance dans l'économie numérique.</p>
    </div>
  </section>

  <div class="container" style="max-width:800px; padding:60px 20px 80px;">
    <div style="background:var(--blanc); border-radius:var(--radius); padding:44px; box-shadow:var(--ombre); line-height:1.9; color:var(--texte);">

      <section aria-labelledby="ml-editeur" style="margin-bottom:36px;">
        <h2 id="ml-editeur" style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.3rem; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid var(--or);">
          1. Éditeur du site
        </h2>
        <p>Le site <strong>vite-gourmand.fr</strong> est édité par :</p>
        <ul style="margin:12px 0 0 20px; color:var(--texte-leger);">
          <li><strong>Raison sociale :</strong> Vite &amp; Gourmand</li>
          <li><strong>Fondateurs :</strong> Julie et José</li>
          <li><strong>Adresse :</strong> Bordeaux, Gironde (33), France</li>
          <li><strong>E-mail :</strong> <a href="mailto:contact@vite-gourmand.fr" style="color:var(--bordeaux);">contact@vite-gourmand.fr</a></li>
          <li><strong>Téléphone :</strong> 05 00 00 00 00</li>
          <li><strong>Activité :</strong> Traiteur événementiel</li>
        </ul>
      </section>

      <section aria-labelledby="ml-hebergeur" style="margin-bottom:36px;">
        <h2 id="ml-hebergeur" style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.3rem; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid var(--or);">
          2. Hébergeur
        </h2>
        <p style="color:var(--texte-leger);">
          Le site est hébergé par <strong>InfinityFree</strong> — www.infinityfree.com<br>
          Service d'hébergement gratuit.
        </p>
      </section>

      <section aria-labelledby="ml-propriete" style="margin-bottom:36px;">
        <h2 id="ml-propriete" style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.3rem; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid var(--or);">
          3. Propriété intellectuelle
        </h2>
        <p style="color:var(--texte-leger);">
          L'ensemble des contenus présents sur ce site (textes, images, graphismes, logo, icônes, sons, logiciels…)
          sont la propriété exclusive de Vite &amp; Gourmand ou de ses partenaires.
          Toute reproduction, représentation, modification, publication ou adaptation, totale ou partielle,
          est interdite sans autorisation écrite préalable.
        </p>
      </section>

      <section aria-labelledby="ml-donnees" style="margin-bottom:36px;">
        <h2 id="ml-donnees" style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.3rem; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid var(--or);">
          4. Protection des données personnelles (RGPD)
        </h2>
        <p style="color:var(--texte-leger);">
          Conformément au Règlement Général sur la Protection des Données (RGPD) et à la loi Informatique et Libertés,
          vous disposez d'un droit d'accès, de rectification, de suppression et de portabilité
          de vos données personnelles.<br><br>
          Pour exercer ces droits, contactez-nous à :
          <a href="mailto:contact@vite-gourmand.fr" style="color:var(--bordeaux);">contact@vite-gourmand.fr</a><br><br>
          Consulter notre <a href="/pages/confidentialite.php" style="color:var(--bordeaux); font-weight:700;">Politique de confidentialité complète</a>.
        </p>
      </section>

      <section aria-labelledby="ml-cookies">
        <h2 id="ml-cookies" style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.3rem; margin-bottom:14px; padding-bottom:8px; border-bottom:2px solid var(--or);">
          5. Cookies
        </h2>
        <p style="color:var(--texte-leger);">
          Ce site utilise uniquement des cookies de session nécessaires au bon fonctionnement
          de l'authentification. Aucun cookie publicitaire ou de tracking n'est utilisé.
        </p>
      </section>

    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
