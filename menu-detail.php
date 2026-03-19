<?php
require_once __DIR__ . '/../config/db.php';

$pdo = getDB();
$id  = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: /pages/menus.php');
    exit;
}

// Récupérer le menu
$stmt = $pdo->prepare("
    SELECT m.*, t.libelle AS theme, r.libelle AS regime
    FROM menu m
    JOIN theme  t ON m.theme_id  = t.theme_id
    JOIN regime r ON m.regime_id = r.regime_id
    WHERE m.menu_id = ? AND m.actif = 1
");
$stmt->execute([$id]);
$menu = $stmt->fetch();

if (!$menu) {
    header('Location: /pages/menus.php');
    exit;
}

// Images
$images = $pdo->prepare("SELECT * FROM image_menu WHERE menu_id = ? ORDER BY principale DESC");
$images->execute([$id]);
$images = $images->fetchAll();

// Plats du menu
$plats = $pdo->prepare("
    SELECT p.*, GROUP_CONCAT(a.libelle ORDER BY a.libelle SEPARATOR ', ') AS allergenes
    FROM plat p
    JOIN menu_plat mp ON p.plat_id = mp.plat_id
    LEFT JOIN plat_allergene pa ON p.plat_id = pa.plat_id
    LEFT JOIN allergene a ON pa.allergene_id = a.allergene_id
    WHERE mp.menu_id = ?
    GROUP BY p.plat_id
    ORDER BY FIELD(p.type_plat,'entree','plat','dessert')
");
$plats->execute([$id]);
$plats = $plats->fetchAll();

// Grouper par type
$plats_groupes = ['entree' => [], 'plat' => [], 'dessert' => []];
foreach ($plats as $p) {
    $plats_groupes[$p['type_plat']][] = $p;
}

$titre_page = htmlspecialchars($menu['titre']);
require_once __DIR__ . '/../includes/header.php';
?>

<main id="contenu-principal" style="padding-top:90px; background:var(--creme); min-height:100vh;">

  <!-- Fil d'Ariane -->
  <nav aria-label="Fil d'Ariane" style="background:var(--blanc); border-bottom:1px solid var(--gris-clair); padding:12px 0;">
    <div class="container">
      <ol style="display:flex; gap:8px; align-items:center; font-size:0.88rem; color:var(--texte-leger); list-style:none; flex-wrap:wrap;">
        <li><a href="/index.php" style="color:var(--bordeaux);">Accueil</a></li>
        <li aria-hidden="true"> / </li>
        <li><a href="/pages/menus.php" style="color:var(--bordeaux);">Nos Menus</a></li>
        <li aria-hidden="true"> / </li>
        <li aria-current="page" style="color:var(--texte);"><?= htmlspecialchars($menu['titre']) ?></li>
      </ol>
    </div>
  </nav>

  <div class="container" style="padding:40px 20px 80px; max-width:960px;">

    <!-- ===== EN-TÊTE MENU ===== -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:40px; align-items:start; margin-bottom:40px;">

      <!-- Image principale / Galerie -->
      <div>
        <?php if (!empty($images)): ?>
          <img src="<?= htmlspecialchars($images[0]['chemin']) ?>"
            alt="<?= htmlspecialchars($images[0]['alt'] ?: $menu['titre']) ?>"
            style="width:100%; border-radius:var(--radius); box-shadow:var(--ombre-forte); aspect-ratio:4/3; object-fit:cover;"
            loading="eager">
          <?php if (count($images) > 1): ?>
            <div style="display:flex; gap:8px; margin-top:10px; flex-wrap:wrap;">
              <?php foreach (array_slice($images, 1) as $img): ?>
                <img src="<?= htmlspecialchars($img['chemin']) ?>"
                  alt="<?= htmlspecialchars($img['alt'] ?: $menu['titre']) ?>"
                  style="width:80px; height:60px; object-fit:cover; border-radius:6px; cursor:pointer; border:2px solid transparent; transition:border-color 0.2s;"
                  loading="lazy"
                  onclick="document.querySelector('img[loading=eager]').src = this.src">
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        <?php else: ?>
          <div style="width:100%; aspect-ratio:4/3; background:var(--gris-clair); border-radius:var(--radius); display:flex; align-items:center; justify-content:center; font-size:5rem;" aria-hidden="true">
            🍽️
          </div>
        <?php endif; ?>
      </div>

      <!-- Infos principales -->
      <div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px;">
          <span class="hero-badge" style="background:var(--or); color:#fff; font-size:0.75rem;">
            <?= htmlspecialchars($menu['theme']) ?>
          </span>
          <span class="hero-badge" style="background:var(--gris-clair); color:var(--bordeaux); font-size:0.75rem;">
            <?= htmlspecialchars($menu['regime']) ?>
          </span>
        </div>

        <h1 style="font-family:'Playfair Display',serif; font-size:clamp(1.6rem,4vw,2.2rem); color:var(--bordeaux); margin-bottom:14px;">
          <?= htmlspecialchars($menu['titre']) ?>
        </h1>

        <p style="color:var(--texte-leger); line-height:1.8; margin-bottom:24px;">
          <?= nl2br(htmlspecialchars($menu['description'])) ?>
        </p>

        <!-- Prix & personnes -->
        <div style="background:var(--gris-clair); border-radius:var(--radius); padding:20px; margin-bottom:20px;">
          <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div>
              <p style="font-size:0.82rem; color:var(--texte-leger); margin-bottom:2px;">Prix par personne</p>
              <p style="font-family:'Playfair Display',serif; font-size:2rem; color:var(--bordeaux); font-weight:700;">
                <?= number_format($menu['prix_par_personne'], 2, ',', ' ') ?> €
              </p>
            </div>
            <div style="text-align:right;">
              <p style="font-size:0.82rem; color:var(--texte-leger); margin-bottom:2px;">Minimum</p>
              <p style="font-size:1.3rem; font-weight:700; color:var(--texte);">
                <i class="bi bi-people" aria-hidden="true"></i>
                <?= $menu['nombre_personne_min'] ?> personnes
              </p>
            </div>
          </div>

          <!-- Stock -->
          <?php
          $stock = (int)$menu['quantite_restante'];
          if ($stock === 0):      $sc = '#f8d7da'; $tc = '#721c24'; $st = 'Complet — plus de disponibilité';
          elseif ($stock <= 3):   $sc = '#fff3cd'; $tc = '#856404'; $st = "Plus que $stock commande(s) disponible(s) !";
          else:                   $sc = '#d4edda'; $tc = '#155724'; $st = "$stock commandes disponibles";
          endif;
          ?>
          <div style="margin-top:14px; background:<?= $sc ?>; color:<?= $tc ?>; border-radius:8px; padding:10px 14px; font-size:0.88rem; font-weight:700;" role="status" aria-live="polite">
            <i class="bi bi-box" aria-hidden="true"></i> <?= $st ?>
          </div>
        </div>

        <!-- CONDITIONS — mis en évidence comme demandé dans l'énoncé -->
        <?php if (!empty($menu['conditions'])): ?>
          <div role="note" aria-label="Conditions importantes du menu"
            style="background:#fff8e1; border:2px solid var(--or); border-radius:var(--radius); padding:18px 20px; margin-bottom:20px;">
            <p style="font-weight:700; color:var(--bordeaux); margin-bottom:8px;">
              <i class="bi bi-exclamation-triangle-fill" style="color:var(--or);" aria-hidden="true"></i>
              Conditions importantes à lire
            </p>
            <p style="font-size:0.9rem; color:var(--texte); line-height:1.7;">
              <?= nl2br(htmlspecialchars($menu['conditions'])) ?>
            </p>
          </div>
        <?php endif; ?>

        <!-- Bouton Commander -->
        <?php if ($stock > 0): ?>
          <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/pages/commande.php?menu_id=<?= $menu['menu_id'] ?>"
              class="btn btn-or" style="width:100%; text-align:center; font-size:1.05rem; padding:15px;">
              <i class="bi bi-cart-plus" aria-hidden="true"></i> Commander ce menu
            </a>
          <?php else: ?>
            <a href="/pages/login.php?redirect=<?= urlencode('/pages/commande.php?menu_id=' . $menu['menu_id']) ?>"
              class="btn btn-primary" style="width:100%; text-align:center; font-size:1.05rem; padding:15px;">
              <i class="bi bi-person" aria-hidden="true"></i> Se connecter pour commander
            </a>
            <p style="text-align:center; font-size:0.85rem; color:var(--texte-leger); margin-top:10px;">
              Pas encore de compte ?
              <a href="/pages/inscription.php" style="color:var(--bordeaux);">S'inscrire gratuitement</a>
            </p>
          <?php endif; ?>
        <?php else: ?>
          <button class="btn btn-primary" disabled style="width:100%; opacity:0.5; cursor:not-allowed; padding:15px;" aria-disabled="true">
            Menu indisponible
          </button>
        <?php endif; ?>

      </div>
    </div>

    <!-- ===== COMPOSITION DU MENU ===== -->
    <section aria-labelledby="titre-composition" style="margin-bottom:40px;">
      <h2 id="titre-composition" class="titre-section" style="margin-bottom:8px;">Composition du menu</h2>
      <div class="separateur" style="margin-left:0;"></div>

      <?php
      $icones = ['entree' => '🥗', 'plat' => '🍽️', 'dessert' => '🍮'];
      $labels = ['entree' => 'Entrées', 'plat' => 'Plats', 'dessert' => 'Desserts'];
      foreach (['entree','plat','dessert'] as $type):
        if (empty($plats_groupes[$type])) continue;
      ?>
        <div style="margin-bottom:28px;">
          <h3 style="font-size:1rem; font-weight:700; color:var(--or); text-transform:uppercase; letter-spacing:1px; margin-bottom:14px;">
            <?= $icones[$type] ?> <?= $labels[$type] ?>
          </h3>
          <div style="display:flex; flex-direction:column; gap:12px;">
            <?php foreach ($plats_groupes[$type] as $plat): ?>
              <div style="background:var(--blanc); border-radius:10px; padding:16px 20px; box-shadow:var(--ombre); display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
                <div>
                  <p style="font-weight:700; color:var(--texte); margin-bottom:4px;">
                    <?= htmlspecialchars($plat['nom']) ?>
                  </p>
                  <?php if (!empty($plat['allergenes'])): ?>
                    <p style="font-size:0.8rem; color:var(--texte-leger);">
                      <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                      <strong>Allergènes :</strong> <?= htmlspecialchars($plat['allergenes']) ?>
                    </p>
                  <?php else: ?>
                    <p style="font-size:0.8rem; color:#155724;">
                      <i class="bi bi-check-circle" aria-hidden="true"></i> Aucun allergène majeur
                    </p>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </section>

    <!-- Retour -->
    <div>
      <a href="/pages/menus.php" style="color:var(--bordeaux); font-weight:700; font-size:0.95rem;">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Retour à tous les menus
      </a>
    </div>

  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
