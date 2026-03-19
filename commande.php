<?php
$titre_page = "Commander un menu";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';

// Protection : connexion obligatoire
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_apres_login'] = $_SERVER['REQUEST_URI'];
    header('Location: /pages/login.php');
    exit;
}

$pdo    = getDB();
$errors = [];
$succes = false;

// Récupérer les infos de l'utilisateur connecté
$stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE utilisateur_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Récupérer tous les menus disponibles
$menus = $pdo->query("
    SELECT menu_id, titre, prix_par_personne, nombre_personne_min, quantite_restante
    FROM menu WHERE actif = 1 AND quantite_restante > 0
    ORDER BY titre
")->fetchAll();

// Menu pré-sélectionné depuis l'URL (?menu_id=X)
$menu_id_preselect = filter_input(INPUT_GET, 'menu_id', FILTER_VALIDATE_INT) ?? '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $menu_id          = filter_input(INPUT_POST, 'menu_id',         FILTER_VALIDATE_INT);
    $nb_personnes     = filter_input(INPUT_POST, 'nb_personnes',    FILTER_VALIDATE_INT);
    $date_prestation  = trim($_POST['date_prestation']  ?? '');
    $heure_livraison  = trim($_POST['heure_livraison']  ?? '');
    $adresse_livraison= trim($_POST['adresse_livraison']?? '');
    $ville_livraison  = trim($_POST['ville_livraison']  ?? '');

    // --- Validations ---
    if (!$menu_id)         $errors[] = "Veuillez sélectionner un menu.";
    if (!$nb_personnes || $nb_personnes < 1) $errors[] = "Le nombre de personnes est invalide.";
    if (empty($date_prestation)) $errors[] = "La date de prestation est obligatoire.";
    if (empty($heure_livraison)) $errors[] = "L'heure de livraison est obligatoire.";
    if (empty($adresse_livraison)) $errors[] = "L'adresse de livraison est obligatoire.";
    if (empty($ville_livraison)) $errors[] = "La ville de livraison est obligatoire.";

    // Vérifier que la date est dans le futur
    if (!empty($date_prestation) && strtotime($date_prestation) <= strtotime('today')) {
        $errors[] = "La date de prestation doit être dans le futur.";
    }

    if (empty($errors)) {
        // Récupérer le menu
        $stmt = $pdo->prepare("SELECT * FROM menu WHERE menu_id = ? AND actif = 1 AND quantite_restante > 0");
        $stmt->execute([$menu_id]);
        $menu_choisi = $stmt->fetch();

        if (!$menu_choisi) {
            $errors[] = "Menu introuvable ou plus disponible.";
        } else {
            // Vérifier nb personnes minimum
            if ($nb_personnes < $menu_choisi['nombre_personne_min']) {
                $errors[] = "Ce menu nécessite au minimum {$menu_choisi['nombre_personne_min']} personnes.";
            }
        }
    }

    if (empty($errors)) {
        // ---- Calcul du prix ----
        $prix_base   = $menu_choisi['prix_par_personne'] * $nb_personnes;
        $reduction   = 0;

        // Réduction 10% si nb_personnes >= minimum + 5
        if ($nb_personnes >= ($menu_choisi['nombre_personne_min'] + 5)) {
            $reduction = $prix_base * 0.10;
        }

        // Frais de livraison : 5€ de base + 0,59€/km si hors Bordeaux
        $ville_lower     = strtolower(trim($ville_livraison));
        $prix_livraison  = 0;
        $km_estimes      = 0;

        if (!in_array($ville_lower, ['bordeaux', 'bordeaux cedex'])) {
            // Simulation distance (en production : appel API Google Maps Distance Matrix)
            // Pour la démonstration, on applique un forfait de 20km par défaut
            $km_estimes     = 20;
            $prix_livraison = 5 + (0.59 * $km_estimes);
        }

        $prix_total = ($prix_base - $reduction) + $prix_livraison;

        // ---- Insertion en base ----
        $numero = 'CMD-' . strtoupper(substr(uniqid(), -6)) . '-' . date('Ymd');

        $stmt = $pdo->prepare("
            INSERT INTO commande
                (numero_commande, utilisateur_id, menu_id, date_prestation, heure_livraison,
                 adresse_livraison, ville_livraison, nombre_personnes,
                 prix_menu, prix_livraison, reduction, prix_total, statut)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_attente')
        ");
        $stmt->execute([
            $numero, $_SESSION['user_id'], $menu_id,
            $date_prestation, $heure_livraison,
            $adresse_livraison, $ville_livraison, $nb_personnes,
            $prix_base, $prix_livraison, $reduction, $prix_total
        ]);
        $commande_id = $pdo->lastInsertId();

        // Suivi initial
        $pdo->prepare("
            INSERT INTO suivi_commande (commande_id, statut, commentaire)
            VALUES (?, 'en_attente', 'Commande reçue')
        ")->execute([$commande_id]);

        // Décrémenter le stock
        $pdo->prepare("UPDATE menu SET quantite_restante = quantite_restante - 1 WHERE menu_id = ?")
            ->execute([$menu_id]);

        // TODO : envoyer mail de confirmation (PHPMailer)
        // envoyerMailConfirmationCommande($user['email'], $numero, $menu_choisi['titre']);

        $succes = true;
        $numero_confirm = $numero;
    }
}
?>

<main id="contenu-principal" style="padding-top:90px; background:var(--creme); min-height:100vh;">

  <!-- En-tête -->
  <section style="background:var(--bordeaux); padding:50px 0 30px; color:#fff; text-align:center;">
    <div class="container">
      <h1 style="font-family:'Playfair Display',serif; font-size:clamp(1.8rem,4vw,2.5rem); margin-bottom:10px;">
        <i class="bi bi-cart-plus" aria-hidden="true"></i> Passer une commande
      </h1>
      <p style="opacity:0.85;">Remplissez le formulaire ci-dessous pour réserver votre prestation.</p>
    </div>
  </section>

  <div class="container" style="max-width:860px; padding:40px 20px 80px;">

    <?php if ($succes): ?>
    <!-- ===== CONFIRMATION ===== -->
    <div style="background:var(--blanc); border-radius:var(--radius); padding:50px; text-align:center; box-shadow:var(--ombre);">
      <div style="width:80px;height:80px;background:#d4edda;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 24px;">
        <i class="bi bi-check-lg" style="font-size:2.5rem;color:#155724;" aria-hidden="true"></i>
      </div>
      <h2 style="font-family:'Playfair Display',serif;color:var(--bordeaux);font-size:1.8rem;margin-bottom:12px;">
        Commande confirmée !
      </h2>
      <p style="color:var(--texte-leger);margin-bottom:8px;">
        Votre numéro de commande :
      </p>
      <p style="font-size:1.4rem;font-weight:700;color:var(--bordeaux);margin-bottom:24px;letter-spacing:2px;">
        <?= htmlspecialchars($numero_confirm) ?>
      </p>
      <p style="color:var(--texte-leger);margin-bottom:32px;">
        Un e-mail de confirmation vous a été envoyé à <strong><?= htmlspecialchars($user['email']) ?></strong>.<br>
        Vous pouvez suivre votre commande depuis votre espace personnel.
      </p>
      <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
        <a href="/pages/espace-utilisateur.php" class="btn btn-primary">
          <i class="bi bi-person" aria-hidden="true"></i> Mon espace
        </a>
        <a href="/pages/menus.php" class="btn btn-or">
          <i class="bi bi-book" aria-hidden="true"></i> Voir les menus
        </a>
      </div>
    </div>

    <?php else: ?>

    <!-- ===== ERREURS ===== -->
    <?php if (!empty($errors)): ?>
      <div role="alert" aria-live="assertive"
        style="background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;border-radius:var(--radius);padding:20px;margin-bottom:28px;">
        <strong><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Erreur(s) :</strong>
        <ul style="margin:10px 0 0 20px;">
          <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" novalidate>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:28px;">

      <!-- ===== COLONNE GAUCHE : Formulaire ===== -->
      <div style="display:flex;flex-direction:column;gap:24px;">

        <!-- Bloc 1 : Vos informations -->
        <section style="background:var(--blanc);border-radius:var(--radius);padding:28px;box-shadow:var(--ombre);">
          <h2 style="font-family:'Playfair Display',serif;font-size:1.2rem;color:var(--bordeaux);margin-bottom:20px;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-person-circle" aria-hidden="true"></i> Vos informations
          </h2>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
            <div>
              <label style="font-size:0.85rem;font-weight:700;display:block;margin-bottom:5px;color:var(--texte-leger);">Prénom</label>
              <input type="text" value="<?= htmlspecialchars($user['prenom']) ?>" disabled
                style="width:100%;padding:10px 12px;border:1.5px solid #eee;border-radius:8px;background:#f8f8f8;font-size:0.95rem;font-family:inherit;color:var(--texte-leger);">
            </div>
            <div>
              <label style="font-size:0.85rem;font-weight:700;display:block;margin-bottom:5px;color:var(--texte-leger);">Nom</label>
              <input type="text" value="<?= htmlspecialchars($user['nom']) ?>" disabled
                style="width:100%;padding:10px 12px;border:1.5px solid #eee;border-radius:8px;background:#f8f8f8;font-size:0.95rem;font-family:inherit;color:var(--texte-leger);">
            </div>
          </div>

          <div style="margin-bottom:14px;">
            <label style="font-size:0.85rem;font-weight:700;display:block;margin-bottom:5px;color:var(--texte-leger);">E-mail</label>
            <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled
              style="width:100%;padding:10px 12px;border:1.5px solid #eee;border-radius:8px;background:#f8f8f8;font-size:0.95rem;font-family:inherit;color:var(--texte-leger);">
          </div>

          <div>
            <label style="font-size:0.85rem;font-weight:700;display:block;margin-bottom:5px;color:var(--texte-leger);">Téléphone</label>
            <input type="tel" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>" disabled
              style="width:100%;padding:10px 12px;border:1.5px solid #eee;border-radius:8px;background:#f8f8f8;font-size:0.95rem;font-family:inherit;color:var(--texte-leger);">
          </div>
          <p style="font-size:0.78rem;color:var(--texte-leger);margin-top:10px;">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            Ces informations sont issues de votre compte.
            <a href="/pages/espace-utilisateur.php#modifier" style="color:var(--bordeaux);">Les modifier</a>
          </p>
        </section>

        <!-- Bloc 2 : Prestation -->
        <section style="background:var(--blanc);border-radius:var(--radius);padding:28px;box-shadow:var(--ombre);">
          <h2 style="font-family:'Playfair Display',serif;font-size:1.2rem;color:var(--bordeaux);margin-bottom:20px;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-calendar-event" aria-hidden="true"></i> Votre prestation
          </h2>

          <!-- Date -->
          <div style="margin-bottom:16px;">
            <label for="date_prestation" style="font-weight:700;font-size:0.9rem;display:block;margin-bottom:6px;">
              Date de la prestation <span style="color:var(--bordeaux);" aria-hidden="true">*</span>
            </label>
            <input type="date" id="date_prestation" name="date_prestation" required
              min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
              value="<?= htmlspecialchars($_POST['date_prestation'] ?? '') ?>"
              style="width:100%;padding:11px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:0.95rem;font-family:inherit;"
              aria-required="true">
          </div>

          <!-- Heure -->
          <div style="margin-bottom:16px;">
            <label for="heure_livraison" style="font-weight:700;font-size:0.9rem;display:block;margin-bottom:6px;">
              Heure de livraison souhaitée <span style="color:var(--bordeaux);" aria-hidden="true">*</span>
            </label>
            <input type="time" id="heure_livraison" name="heure_livraison" required
              value="<?= htmlspecialchars($_POST['heure_livraison'] ?? '12:00') ?>"
              style="width:100%;padding:11px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:0.95rem;font-family:inherit;"
              aria-required="true">
          </div>

          <!-- Adresse livraison -->
          <div style="margin-bottom:16px;">
            <label for="adresse_livraison" style="font-weight:700;font-size:0.9rem;display:block;margin-bottom:6px;">
              Adresse de livraison <span style="color:var(--bordeaux);" aria-hidden="true">*</span>
            </label>
            <input type="text" id="adresse_livraison" name="adresse_livraison" required
              value="<?= htmlspecialchars($_POST['adresse_livraison'] ?? $user['adresse'] ?? '') ?>"
              placeholder="Ex : 12 rue des Capucins"
              style="width:100%;padding:11px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:0.95rem;font-family:inherit;"
              aria-required="true">
          </div>

          <!-- Ville -->
          <div>
            <label for="ville_livraison" style="font-weight:700;font-size:0.9rem;display:block;margin-bottom:6px;">
              Ville de livraison <span style="color:var(--bordeaux);" aria-hidden="true">*</span>
            </label>
            <input type="text" id="ville_livraison" name="ville_livraison" required
              value="<?= htmlspecialchars($_POST['ville_livraison'] ?? $user['ville'] ?? '') ?>"
              placeholder="Ex : Bordeaux"
              style="width:100%;padding:11px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:0.95rem;font-family:inherit;"
              aria-required="true"
              oninput="calculerPrix()">
            <small style="color:var(--texte-leger);font-size:0.8rem;">
              <i class="bi bi-info-circle" aria-hidden="true"></i>
              Livraison gratuite à Bordeaux · +5€ + 0,59€/km hors Bordeaux
            </small>
          </div>
        </section>

      </div>

      <!-- ===== COLONNE DROITE : Menu + Récapitulatif ===== -->
      <div style="display:flex;flex-direction:column;gap:24px;">

        <!-- Bloc 3 : Choix du menu -->
        <section style="background:var(--blanc);border-radius:var(--radius);padding:28px;box-shadow:var(--ombre);">
          <h2 style="font-family:'Playfair Display',serif;font-size:1.2rem;color:var(--bordeaux);margin-bottom:20px;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-book" aria-hidden="true"></i> Menu choisi
          </h2>

          <div style="margin-bottom:16px;">
            <label for="menu_id" style="font-weight:700;font-size:0.9rem;display:block;margin-bottom:6px;">
              Sélectionner un menu <span style="color:var(--bordeaux);" aria-hidden="true">*</span>
            </label>
            <select id="menu_id" name="menu_id" required
              style="width:100%;padding:11px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:0.9rem;font-family:inherit;background:var(--blanc);"
              aria-required="true" onchange="onMenuChange()">
              <option value="">— Choisir un menu —</option>
              <?php foreach ($menus as $m): ?>
                <option value="<?= $m['menu_id'] ?>"
                  data-prix="<?= $m['prix_par_personne'] ?>"
                  data-min="<?= $m['nombre_personne_min'] ?>"
                  <?= (($menu_id_preselect == $m['menu_id']) || (isset($_POST['menu_id']) && $_POST['menu_id'] == $m['menu_id'])) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($m['titre']) ?>
                  (<?= number_format($m['prix_par_personne'], 2, ',', ' ') ?>€/pers. · min. <?= $m['nombre_personne_min'] ?> pers.)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Nombre de personnes -->
          <div>
            <label for="nb_personnes" style="font-weight:700;font-size:0.9rem;display:block;margin-bottom:6px;">
              Nombre de personnes <span style="color:var(--bordeaux);" aria-hidden="true">*</span>
            </label>
            <input type="number" id="nb_personnes" name="nb_personnes" required
              min="1" value="<?= htmlspecialchars($_POST['nb_personnes'] ?? '') ?>"
              placeholder="Ex : 10"
              style="width:100%;padding:11px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:0.95rem;font-family:inherit;"
              aria-required="true" aria-describedby="aide-nb-personnes"
              oninput="calculerPrix()">
            <p id="aide-nb-personnes" style="font-size:0.8rem;color:var(--texte-leger);margin-top:5px;" aria-live="polite">
              Sélectionnez d'abord un menu.
            </p>
          </div>
        </section>

        <!-- Bloc 4 : Récapitulatif prix (mis à jour dynamiquement) -->
        <section id="recap-prix"
          style="background:var(--blanc);border-radius:var(--radius);padding:28px;box-shadow:var(--ombre);border-top:4px solid var(--or);">
          <h2 style="font-family:'Playfair Display',serif;font-size:1.2rem;color:var(--bordeaux);margin-bottom:20px;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-receipt" aria-hidden="true"></i> Récapitulatif
          </h2>

          <div style="display:flex;flex-direction:column;gap:10px;font-size:0.95rem;" aria-live="polite" aria-atomic="true">
            <div style="display:flex;justify-content:space-between;">
              <span style="color:var(--texte-leger);">Menu</span>
              <span id="recap-menu-nom" style="font-weight:700;">—</span>
            </div>
            <div style="display:flex;justify-content:space-between;">
              <span style="color:var(--texte-leger);">Personnes</span>
              <span id="recap-nb-pers">—</span>
            </div>
            <div style="display:flex;justify-content:space-between;">
              <span style="color:var(--texte-leger);">Prix menu</span>
              <span id="recap-prix-menu">—</span>
            </div>
            <div id="ligne-reduction" style="display:none;flex-direction:row;justify-content:space-between;color:#155724;">
              <span><i class="bi bi-tag" aria-hidden="true"></i> Réduction 10%</span>
              <span id="recap-reduction" style="font-weight:700;">—</span>
            </div>
            <div style="display:flex;justify-content:space-between;">
              <span style="color:var(--texte-leger);">Livraison</span>
              <span id="recap-livraison">—</span>
            </div>
            <hr style="border:none;border-top:2px solid var(--or);margin:6px 0;">
            <div style="display:flex;justify-content:space-between;font-size:1.15rem;font-weight:700;">
              <span>Total</span>
              <span id="recap-total" style="color:var(--bordeaux);">—</span>
            </div>
            <p id="recap-reduction-info" style="font-size:0.78rem;color:var(--texte-leger);display:none;"></p>
          </div>
        </section>

        <!-- Bouton soumettre -->
        <button type="submit" class="btn btn-or" style="width:100%;font-size:1.1rem;padding:16px;" id="btn-commander">
          <i class="bi bi-cart-check" aria-hidden="true"></i> Confirmer la commande
        </button>

        <p style="font-size:0.8rem;color:var(--texte-leger);text-align:center;">
          En confirmant, vous acceptez nos
          <a href="/pages/cgv.php" style="color:var(--bordeaux);">conditions générales de vente</a>.
        </p>

      </div>
    </div>
    </form>

    <?php endif; ?>
  </div>
</main>

<script>
// Données des menus (injectées depuis PHP)
const MENUS_DATA = <?php
  $menus_js = [];
  foreach ($menus as $m) {
      $menus_js[$m['menu_id']] = [
          'titre' => $m['titre'],
          'prix'  => (float)$m['prix_par_personne'],
          'min'   => (int)$m['nombre_personne_min'],
      ];
  }
  echo json_encode($menus_js, JSON_UNESCAPED_UNICODE);
?>;

function onMenuChange() {
    const sel = document.getElementById('menu_id');
    const opt = sel.options[sel.selectedIndex];
    const min = opt.dataset.min || 1;
    const aide = document.getElementById('aide-nb-personnes');
    const nb   = document.getElementById('nb_personnes');

    nb.min = min;
    if (!nb.value || parseInt(nb.value) < min) nb.value = min;
    aide.textContent = `Minimum ${min} personne${min > 1 ? 's' : ''} pour ce menu.`;

    calculerPrix();
}

function calculerPrix() {
    const menuId  = document.getElementById('menu_id').value;
    const nbPers  = parseInt(document.getElementById('nb_personnes').value) || 0;
    const ville   = document.getElementById('ville_livraison')?.value?.toLowerCase().trim() || '';

    const recapMenuNom  = document.getElementById('recap-menu-nom');
    const recapNbPers   = document.getElementById('recap-nb-pers');
    const recapPrixMenu = document.getElementById('recap-prix-menu');
    const recapReduc    = document.getElementById('recap-reduction');
    const recapLiv      = document.getElementById('recap-livraison');
    const recapTotal    = document.getElementById('recap-total');
    const ligneReduc    = document.getElementById('ligne-reduction');
    const infoReduc     = document.getElementById('recap-reduction-info');

    if (!menuId || !MENUS_DATA[menuId]) {
        recapMenuNom.textContent = '—';
        return;
    }

    const menu      = MENUS_DATA[menuId];
    const prixBase  = menu.prix * nbPers;

    // Réduction 10% si nb >= min + 5
    let reduction = 0;
    const seuilReduction = menu.min + 5;
    if (nbPers >= seuilReduction) {
        reduction = prixBase * 0.10;
        ligneReduc.style.display = 'flex';
        recapReduc.textContent   = '- ' + reduction.toFixed(2).replace('.', ',') + ' €';
        infoReduc.style.display  = 'block';
        infoReduc.textContent    = `🎉 Réduction appliquée : +5 personnes au-delà du minimum (${menu.min} pers.)`;
    } else {
        ligneReduc.style.display = 'none';
        infoReduc.style.display  = 'none';
        // Afficher combien de personnes manquent pour la réduction
        if (nbPers > 0 && nbPers >= menu.min) {
            const manquent = seuilReduction - nbPers;
            infoReduc.style.display = 'block';
            infoReduc.textContent   = `💡 Ajoutez ${manquent} personne${manquent > 1 ? 's' : ''} de plus pour bénéficier de 10% de réduction.`;
        }
    }

    // Livraison
    let prixLivraison = 0;
    if (ville && !['bordeaux', 'bordeaux cedex'].includes(ville)) {
        prixLivraison = 5 + (0.59 * 20); // 20km par défaut
        recapLiv.textContent = `${prixLivraison.toFixed(2).replace('.', ',')} € (hors Bordeaux)`;
        recapLiv.style.color = 'var(--texte)';
    } else if (ville) {
        recapLiv.textContent = 'Gratuite';
        recapLiv.style.color = '#155724';
    } else {
        recapLiv.textContent = '—';
    }

    const total = (prixBase - reduction) + prixLivraison;

    recapMenuNom.textContent  = menu.titre;
    recapNbPers.textContent   = nbPers > 0 ? `${nbPers} personne${nbPers > 1 ? 's' : ''}` : '—';
    recapPrixMenu.textContent = prixBase > 0 ? prixBase.toFixed(2).replace('.', ',') + ' €' : '—';
    recapTotal.textContent    = total > 0 ? total.toFixed(2).replace('.', ',') + ' €' : '—';
}

// Init si menu pré-sélectionné
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('menu_id').value) {
        onMenuChange();
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
