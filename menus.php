<?php
$titre_page = "Nos Menus";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';

$pdo = getDB();

// Récupérer les thèmes et régimes pour les filtres
$themes  = $pdo->query("SELECT * FROM theme  ORDER BY libelle")->fetchAll();
$regimes = $pdo->query("SELECT * FROM regime ORDER BY libelle")->fetchAll();

// Prix max disponible
$prix_max_db = $pdo->query("SELECT MAX(prix_par_personne) FROM menu WHERE actif = 1")->fetchColumn();
$prix_max_db = $prix_max_db ? (int)ceil($prix_max_db) : 200;
?>

<main id="contenu-principal" style="padding-top:90px; background:var(--creme); min-height:100vh;">

  <!-- ===== EN-TÊTE ===== -->
  <section style="background:var(--bordeaux); padding:60px 0 40px; text-align:center; color:#fff;">
    <div class="container">
      <span class="hero-badge" style="background:rgba(255,255,255,0.15); color:#fff;">Traiteur Bordelais</span>
      <h1 style="font-family:'Playfair Display',serif; font-size:clamp(2rem,5vw,3rem); margin:16px 0 12px;">
        Nos Menus
      </h1>
      <p style="opacity:0.85; font-size:1.1rem; max-width:560px; margin:0 auto;">
        Découvrez notre sélection de menus pour tous vos événements.<br>
        Filtrez selon vos préférences et passez commande en quelques clics.
      </p>
    </div>
  </section>

  <div class="container" style="padding:40px 20px 80px;">
    <div style="display:grid; grid-template-columns:280px 1fr; gap:36px; align-items:start;">

      <!-- ===== SIDEBAR FILTRES ===== -->
      <aside aria-label="Filtres de recherche" style="position:sticky; top:100px;">
        <div style="background:var(--blanc); border-radius:var(--radius); padding:28px; box-shadow:var(--ombre);">

          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
            <h2 style="font-family:'Playfair Display',serif; font-size:1.2rem; color:var(--bordeaux);">
              <i class="bi bi-funnel" aria-hidden="true"></i> Filtres
            </h2>
            <button id="btn-reset" onclick="resetFiltres()"
              style="background:none; border:none; color:var(--texte-leger); font-size:0.82rem; cursor:pointer; text-decoration:underline;"
              aria-label="Réinitialiser tous les filtres">
              Tout effacer
            </button>
          </div>

          <!-- Prix maximum -->
          <fieldset style="border:none; padding:0; margin-bottom:24px;">
            <legend style="font-weight:700; font-size:0.9rem; margin-bottom:12px; color:var(--texte);">
              Prix maximum / personne
            </legend>
            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
              <span style="font-size:0.85rem; color:var(--texte-leger);">0 €</span>
              <span id="label-prix-max" style="font-weight:700; color:var(--bordeaux);" aria-live="polite">
                <?= $prix_max_db ?> €
              </span>
            </div>
            <input type="range" id="filtre-prix-max"
              min="0" max="<?= $prix_max_db ?>" value="<?= $prix_max_db ?>" step="1"
              style="width:100%; accent-color:var(--bordeaux);"
              aria-label="Prix maximum par personne"
              oninput="document.getElementById('label-prix-max').textContent = this.value + ' €'; appliquerFiltres();">
          </fieldset>

          <hr style="border:none; border-top:1px solid var(--gris-clair); margin:0 0 20px;">

          <!-- Fourchette de prix -->
          <fieldset style="border:none; padding:0; margin-bottom:24px;">
            <legend style="font-weight:700; font-size:0.9rem; margin-bottom:12px; color:var(--texte);">
              Fourchette de prix / personne
            </legend>
            <div style="display:flex; gap:10px; align-items:center;">
              <div style="flex:1;">
                <label for="filtre-prix-min" style="font-size:0.78rem; color:var(--texte-leger);">Min (€)</label>
                <input type="number" id="filtre-prix-min" min="0" max="<?= $prix_max_db ?>" value="0" placeholder="0"
                  style="width:100%; padding:8px 10px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem;"
                  oninput="appliquerFiltres()">
              </div>
              <span style="color:var(--texte-leger); margin-top:16px;">—</span>
              <div style="flex:1;">
                <label for="filtre-prix-max2" style="font-size:0.78rem; color:var(--texte-leger);">Max (€)</label>
                <input type="number" id="filtre-prix-max2" min="0" max="<?= $prix_max_db ?>" value="<?= $prix_max_db ?>" placeholder="<?= $prix_max_db ?>"
                  style="width:100%; padding:8px 10px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem;"
                  oninput="appliquerFiltres()">
              </div>
            </div>
          </fieldset>

          <hr style="border:none; border-top:1px solid var(--gris-clair); margin:0 0 20px;">

          <!-- Filtre Thème -->
          <fieldset style="border:none; padding:0; margin-bottom:24px;">
            <legend style="font-weight:700; font-size:0.9rem; margin-bottom:12px; color:var(--texte);">
              Thème
            </legend>
            <div style="display:flex; flex-direction:column; gap:8px;">
              <?php foreach ($themes as $theme): ?>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:0.9rem;">
                  <input type="checkbox" class="filtre-theme"
                    value="<?= $theme['theme_id'] ?>"
                    style="accent-color:var(--bordeaux); width:16px; height:16px;"
                    onchange="appliquerFiltres()">
                  <?= htmlspecialchars($theme['libelle']) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <hr style="border:none; border-top:1px solid var(--gris-clair); margin:0 0 20px;">

          <!-- Filtre Régime -->
          <fieldset style="border:none; padding:0; margin-bottom:24px;">
            <legend style="font-weight:700; font-size:0.9rem; margin-bottom:12px; color:var(--texte);">
              Régime alimentaire
            </legend>
            <div style="display:flex; flex-direction:column; gap:8px;">
              <?php foreach ($regimes as $regime): ?>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:0.9rem;">
                  <input type="checkbox" class="filtre-regime"
                    value="<?= $regime['regime_id'] ?>"
                    style="accent-color:var(--bordeaux); width:16px; height:16px;"
                    onchange="appliquerFiltres()">
                  <?= htmlspecialchars($regime['libelle']) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <hr style="border:none; border-top:1px solid var(--gris-clair); margin:0 0 20px;">

          <!-- Filtre Nombre de personnes -->
          <fieldset style="border:none; padding:0;">
            <legend style="font-weight:700; font-size:0.9rem; margin-bottom:12px; color:var(--texte);">
              Nombre de personnes minimum
            </legend>
            <input type="number" id="filtre-nb-personnes" min="1" placeholder="Ex: 4"
              style="width:100%; padding:10px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem;"
              oninput="appliquerFiltres()">
          </fieldset>

        </div>
      </aside>

      <!-- ===== LISTE DES MENUS ===== -->
      <section aria-label="Liste des menus" aria-live="polite" aria-atomic="true">

        <!-- Barre de résultats -->
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
          <p id="compteur-resultats" style="color:var(--texte-leger); font-size:0.95rem;" aria-live="polite"></p>
          <select id="tri-menus" onchange="appliquerFiltres()"
            style="padding:8px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem; font-family:inherit; background:var(--blanc);"
            aria-label="Trier les menus">
            <option value="prix_asc">Prix croissant</option>
            <option value="prix_desc">Prix décroissant</option>
            <option value="nom_asc">Nom A–Z</option>
            <option value="nb_personnes">Nb personnes</option>
          </select>
        </div>

        <!-- Grille des menus -->
        <div id="grille-menus" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:24px;">
          <!-- Chargé dynamiquement par JS -->
          <div style="grid-column:1/-1; text-align:center; padding:60px 0; color:var(--texte-leger);">
            <div style="width:40px;height:40px;border:3px solid var(--bordeaux);border-top-color:transparent;border-radius:50%;animation:spin 0.8s linear infinite;margin:0 auto 16px;"></div>
            Chargement des menus…
          </div>
        </div>

        <!-- Message aucun résultat -->
        <div id="aucun-resultat" style="display:none; text-align:center; padding:80px 20px; color:var(--texte-leger);">
          <i class="bi bi-search" style="font-size:3rem; display:block; margin-bottom:16px; opacity:0.4;" aria-hidden="true"></i>
          <p style="font-size:1.1rem;">Aucun menu ne correspond à vos critères.</p>
          <button onclick="resetFiltres()" class="btn btn-primary" style="margin-top:20px;">
            Réinitialiser les filtres
          </button>
        </div>

      </section>

    </div>
  </div>
</main>

<style>
@keyframes spin { to { transform: rotate(360deg); } }

.carte-menu {
  background: var(--blanc);
  border-radius: var(--radius);
  box-shadow: var(--ombre);
  overflow: hidden;
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  display: flex;
  flex-direction: column;
}
.carte-menu:hover {
  transform: translateY(-6px);
  box-shadow: var(--ombre-forte);
}
.carte-menu-img {
  width: 100%; height: 200px;
  object-fit: cover;
  background: var(--gris-clair);
}
.carte-menu-img-placeholder {
  width: 100%; height: 200px;
  background: linear-gradient(135deg, var(--gris-clair), #e8e0d5);
  display: flex; align-items: center; justify-content: center;
  font-size: 3rem; color: var(--or);
}
.carte-menu-body { padding: 22px; flex: 1; display: flex; flex-direction: column; }
.carte-menu-badge {
  display: inline-block;
  background: var(--or-light);
  color: var(--bordeaux);
  font-size: 0.75rem;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 50px;
  margin-bottom: 10px;
}
.carte-menu h3 {
  font-family: 'Playfair Display', serif;
  font-size: 1.2rem;
  color: var(--bordeaux);
  margin-bottom: 8px;
}
.carte-menu-desc {
  font-size: 0.9rem;
  color: var(--texte-leger);
  line-height: 1.6;
  margin-bottom: 16px;
  flex: 1;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.carte-menu-infos {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 14px 0;
  border-top: 1px solid var(--gris-clair);
  border-bottom: 1px solid var(--gris-clair);
  margin-bottom: 16px;
}
.carte-menu-prix {
  font-family: 'Playfair Display', serif;
  font-size: 1.4rem;
  color: var(--bordeaux);
  font-weight: 700;
}
.carte-menu-prix span { font-size: 0.8rem; font-family: 'Lato', sans-serif; color: var(--texte-leger); font-weight: 400; }
.stock-badge {
  font-size: 0.78rem;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 50px;
}
.stock-ok    { background: #d4edda; color: #155724; }
.stock-bas   { background: #fff3cd; color: #856404; }
.stock-vide  { background: #f8d7da; color: #721c24; }

@media (max-width: 900px) {
  .container > div[style*="grid-template-columns:280px"] {
    grid-template-columns: 1fr !important;
  }
  aside { position: static !important; }
}
</style>

<script>
// ============================================================
// Données menus depuis PHP (injection JSON sécurisée)
// ============================================================
const MENUS = <?php
  $stmt = $pdo->query("
    SELECT
      m.menu_id, m.titre, m.description, m.nombre_personne_min,
      m.prix_par_personne, m.quantite_restante, m.conditions,
      t.libelle AS theme, t.theme_id,
      r.libelle AS regime, r.regime_id,
      (SELECT chemin FROM image_menu WHERE menu_id = m.menu_id AND principale = 1 LIMIT 1) AS image
    FROM menu m
    JOIN theme  t ON m.theme_id  = t.theme_id
    JOIN regime r ON m.regime_id = r.regime_id
    WHERE m.actif = 1
    ORDER BY m.titre
  ");
  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
?>;

// ============================================================
// Moteur de filtrage (sans rechargement de page)
// ============================================================
function appliquerFiltres() {
  const prixMax    = parseInt(document.getElementById('filtre-prix-max').value);
  const prixMin2   = parseFloat(document.getElementById('filtre-prix-min').value)  || 0;
  const prixMax2   = parseFloat(document.getElementById('filtre-prix-max2').value) || 9999;
  const nbPers     = parseInt(document.getElementById('filtre-nb-personnes').value) || 0;
  const tri        = document.getElementById('tri-menus').value;

  const themesChecked  = [...document.querySelectorAll('.filtre-theme:checked')].map(e => parseInt(e.value));
  const regimesChecked = [...document.querySelectorAll('.filtre-regime:checked')].map(e => parseInt(e.value));

  let resultats = MENUS.filter(m => {
    const prix = parseFloat(m.prix_par_personne);
    if (prix > prixMax)  return false;
    if (prix < prixMin2) return false;
    if (prix > prixMax2) return false;
    if (nbPers && m.nombre_personne_min > nbPers) return false;
    if (themesChecked.length  && !themesChecked.includes(parseInt(m.theme_id)))   return false;
    if (regimesChecked.length && !regimesChecked.includes(parseInt(m.regime_id))) return false;
    return true;
  });

  // Tri
  resultats.sort((a, b) => {
    switch (tri) {
      case 'prix_asc':     return a.prix_par_personne - b.prix_par_personne;
      case 'prix_desc':    return b.prix_par_personne - a.prix_par_personne;
      case 'nom_asc':      return a.titre.localeCompare(b.titre);
      case 'nb_personnes': return a.nombre_personne_min - b.nombre_personne_min;
      default:             return 0;
    }
  });

  afficherMenus(resultats);
}

function afficherMenus(menus) {
  const grille  = document.getElementById('grille-menus');
  const aucun   = document.getElementById('aucun-resultat');
  const compteur = document.getElementById('compteur-resultats');

  compteur.textContent = menus.length
    ? `${menus.length} menu${menus.length > 1 ? 's' : ''} trouvé${menus.length > 1 ? 's' : ''}`
    : '';

  if (!menus.length) {
    grille.innerHTML = '';
    aucun.style.display = 'block';
    return;
  }

  aucun.style.display = 'none';
  grille.innerHTML = menus.map(m => carteMenu(m)).join('');
}

function carteMenu(m) {
  const prix  = parseFloat(m.prix_par_personne).toFixed(2).replace('.', ',');
  const stock = parseInt(m.quantite_restante);
  let stockBadge, stockClass;
  if (stock === 0)  { stockBadge = 'Complet';      stockClass = 'stock-vide'; }
  else if (stock <= 3) { stockBadge = `Plus que ${stock} !`; stockClass = 'stock-bas'; }
  else              { stockBadge = `${stock} dispo.`; stockClass = 'stock-ok'; }

  const imgHtml = m.image
    ? `<img class="carte-menu-img" src="${escHtml(m.image)}" alt="${escHtml(m.titre)}" loading="lazy">`
    : `<div class="carte-menu-img-placeholder" aria-hidden="true">🍽️</div>`;

  return `
    <article class="carte-menu" data-menu-id="${m.menu_id}">
      ${imgHtml}
      <div class="carte-menu-body">
        <span class="carte-menu-badge">${escHtml(m.theme)}</span>
        <h3>${escHtml(m.titre)}</h3>
        <p class="carte-menu-desc">${escHtml(m.description)}</p>
        <div class="carte-menu-infos">
          <div>
            <div class="carte-menu-prix">${prix} € <span>/ pers.</span></div>
            <div style="font-size:0.82rem; color:var(--texte-leger); margin-top:2px;">
              <i class="bi bi-people" aria-hidden="true"></i>
              Min. ${m.nombre_personne_min} personnes
            </div>
          </div>
          <span class="stock-badge ${stockClass}" aria-label="Stock : ${stockBadge}">${stockBadge}</span>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
          <span style="font-size:0.8rem; background:var(--gris-clair); padding:4px 10px; border-radius:50px; color:var(--texte-leger);">
            <i class="bi bi-leaf" aria-hidden="true"></i> ${escHtml(m.regime)}
          </span>
        </div>
        <a href="/pages/menu-detail.php?id=${m.menu_id}"
          class="btn btn-primary"
          style="width:100%; text-align:center; margin-top:16px;"
          ${stock === 0 ? 'aria-disabled="true" style="opacity:0.5; pointer-events:none;"' : ''}>
          Voir le détail
          <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </article>`;
}

function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str ?? '';
  return d.innerHTML;
}

function resetFiltres() {
  document.getElementById('filtre-prix-max').value = document.getElementById('filtre-prix-max').max;
  document.getElementById('label-prix-max').textContent = document.getElementById('filtre-prix-max').max + ' €';
  document.getElementById('filtre-prix-min').value  = '';
  document.getElementById('filtre-prix-max2').value = '';
  document.getElementById('filtre-nb-personnes').value = '';
  document.querySelectorAll('.filtre-theme, .filtre-regime').forEach(cb => cb.checked = false);
  appliquerFiltres();
}

// Lancement au chargement
document.addEventListener('DOMContentLoaded', appliquerFiltres);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
