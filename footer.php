<!-- ===== FOOTER ===== -->
<footer role="contentinfo">
  <div class="container">
    <div class="footer-grid">

      <!-- Colonne 1 : Présentation -->
      <div>
        <p class="footer-brand">Vite &amp; <span>Gourmand</span></p>
        <p class="footer-desc">
          Votre traiteur bordelais depuis 25 ans. Julie et José mettent tout leur savoir-faire
          à votre service pour rendre chaque événement inoubliable.
        </p>
        <address style="font-style:normal; font-size:0.88rem; opacity:0.7;">
          <i class="bi bi-geo-alt" aria-hidden="true"></i> Bordeaux, Gironde (33)<br>
          <i class="bi bi-telephone" aria-hidden="true"></i>
          <a href="tel:+33500000000" style="color:inherit;">05 00 00 00 00</a><br>
          <i class="bi bi-envelope" aria-hidden="true"></i>
          <a href="mailto:contact@vite-gourmand.fr" style="color:inherit;">contact@vite-gourmand.fr</a>
        </address>
      </div>

      <!-- Colonne 2 : Navigation rapide -->
      <nav aria-label="Navigation secondaire">
        <p class="footer-title">Navigation</p>
        <ul class="footer-links">
          <li><a href="/index.php">Accueil</a></li>
          <li><a href="/pages/menus.php">Nos Menus</a></li>
          <li><a href="/pages/contact.php">Contact</a></li>
          <li><a href="/pages/mentions-legales.php">Mentions légales</a></li>
          <li><a href="/pages/cgv.php">Conditions générales de vente</a></li>
        </ul>
      </nav>

      <!-- Colonne 3 : Horaires -->
      <div>
        <p class="footer-title">Nos Horaires</p>
        <ul class="horaires-list" aria-label="Horaires d'ouverture">
          <li><span>Lundi</span>     <span>09h – 18h</span></li>
          <li><span>Mardi</span>     <span>09h – 18h</span></li>
          <li><span>Mercredi</span>  <span>09h – 18h</span></li>
          <li><span>Jeudi</span>     <span>09h – 18h</span></li>
          <li><span>Vendredi</span>  <span>09h – 20h</span></li>
          <li><span>Samedi</span>    <span>10h – 17h</span></li>
          <li><span>Dimanche</span>  <span>Fermé</span></li>
        </ul>
      </div>

    </div>
  </div>

  <!-- Barre du bas -->
  <div class="footer-bottom">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
      <p>&copy; <?= date('Y') ?> Vite &amp; Gourmand — Tous droits réservés</p>
      <nav class="footer-legal" aria-label="Liens légaux">
        <a href="/pages/mentions-legales.php">Mentions légales</a>
        <a href="/pages/cgv.php">CGV</a>
        <a href="/pages/confidentialite.php">Confidentialité (RGPD)</a>
      </nav>
    </div>
  </div>
</footer>
<!-- ===== FIN FOOTER ===== -->

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- JS personnalisé -->
<script src="/assets/js/main.js"></script>
</body>
</html>
