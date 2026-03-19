<?php
$titre_page = "Espace Employé";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';

// Protection : employé ou admin uniquement
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['employe', 'admin'])) {
    header('Location: /pages/login.php');
    exit;
}

$pdo    = getDB();
$uid    = $_SESSION['user_id'];
$errors = [];
$ok_msg = '';

// ============================================================
// ACTIONS POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // --- Mettre à jour le statut d'une commande ---
    if ($_POST['action'] === 'update_statut') {
        $cid    = filter_input(INPUT_POST, 'commande_id', FILTER_VALIDATE_INT);
        $statut = trim($_POST['statut'] ?? '');
        $comment= trim($_POST['commentaire'] ?? '');

        $statuts_valides = ['accepte','en_preparation','en_cours_livraison','livre','attente_retour_materiel','terminee','annulee'];

        if ($cid && in_array($statut, $statuts_valides)) {
            // Vérification annulation : motif + mode contact obligatoires
            if ($statut === 'annulee') {
                $motif = trim($_POST['motif_annulation'] ?? '');
                $mode  = trim($_POST['mode_contact']    ?? '');
                if (empty($motif) || empty($mode)) {
                    $errors[] = "Pour annuler une commande, le motif et le mode de contact sont obligatoires.";
                } else {
                    $pdo->prepare("
                        UPDATE commande SET statut=?, motif_annulation=?, mode_contact=? WHERE commande_id=?
                    ")->execute([$statut, $motif, $mode, $cid]);
                }
            } else {
                $pdo->prepare("UPDATE commande SET statut=? WHERE commande_id=?")
                    ->execute([$statut, $cid]);
            }

            if (empty($errors)) {
                $pdo->prepare("
                    INSERT INTO suivi_commande (commande_id, statut, commentaire, modifie_par)
                    VALUES (?, ?, ?, ?)
                ")->execute([$cid, $statut, $comment, $uid]);

                // Mail automatique si "attente_retour_materiel"
                if ($statut === 'attente_retour_materiel') {
                    // TODO : PHPMailer — notifier le client retour matériel sous 10 jours ouvrés / 600€
                }
                // Mail automatique si "terminee"
                if ($statut === 'terminee') {
                    // TODO : PHPMailer — notifier le client qu'il peut laisser un avis
                }

                $ok_msg = "Statut mis à jour avec succès.";
            }
        } else {
            $errors[] = "Données invalides.";
        }
    }

    // --- Valider / refuser un avis ---
    if ($_POST['action'] === 'moderer_avis') {
        $aid    = filter_input(INPUT_POST, 'avis_id',  FILTER_VALIDATE_INT);
        $statut = in_array($_POST['statut'] ?? '', ['valide','refuse']) ? $_POST['statut'] : null;
        if ($aid && $statut) {
            $pdo->prepare("UPDATE avis SET statut=? WHERE avis_id=?")->execute([$statut, $aid]);
            $ok_msg = $statut === 'valide' ? "Avis publié avec succès." : "Avis refusé.";
        }
    }

    // --- Supprimer un menu ---
    if ($_POST['action'] === 'supprimer_menu') {
        $mid = filter_input(INPUT_POST, 'menu_id', FILTER_VALIDATE_INT);
        if ($mid) {
            $pdo->prepare("UPDATE menu SET actif=0 WHERE menu_id=?")->execute([$mid]);
            $ok_msg = "Menu désactivé avec succès.";
        }
    }

    // --- Modifier les horaires ---
    if ($_POST['action'] === 'update_horaires') {
        $horaires = $_POST['horaires'] ?? [];
        foreach ($horaires as $hid => $h) {
            $ferme  = isset($h['ferme']) ? 1 : 0;
            $ouv    = $ferme ? null : ($h['ouverture'] ?? null);
            $ferm   = $ferme ? null : ($h['fermeture'] ?? null);
            $pdo->prepare("UPDATE horaire SET heure_ouverture=?, heure_fermeture=?, ferme=? WHERE horaire_id=?")
                ->execute([$ouv, $ferm, $ferme, (int)$hid]);
        }
        $ok_msg = "Horaires mis à jour.";
    }
}

// ============================================================
// DONNÉES
// ============================================================
$onglet = $_GET['onglet'] ?? 'commandes';

// Filtres commandes
$filtre_statut  = $_GET['statut']  ?? '';
$filtre_client  = trim($_GET['client'] ?? '');

// Commandes
$sql = "
    SELECT c.*, m.titre AS menu_titre,
           u.prenom, u.nom, u.email, u.telephone
    FROM commande c
    JOIN menu m ON c.menu_id = m.menu_id
    JOIN utilisateur u ON c.utilisateur_id = u.utilisateur_id
    WHERE 1=1
";
$params = [];
if ($filtre_statut) { $sql .= " AND c.statut = ?"; $params[] = $filtre_statut; }
if ($filtre_client) { $sql .= " AND (u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)"; $params[] = "%$filtre_client%"; $params[] = "%$filtre_client%"; $params[] = "%$filtre_client%"; }
$sql .= " ORDER BY c.date_commande DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$commandes = $stmt->fetchAll();

// Avis en attente
$avis_attente = $pdo->query("
    SELECT a.*, u.prenom, u.nom, m.titre AS menu_titre
    FROM avis a
    JOIN utilisateur u ON a.utilisateur_id = u.utilisateur_id
    JOIN commande c ON a.commande_id = c.commande_id
    JOIN menu m ON c.menu_id = m.menu_id
    WHERE a.statut = 'en_attente'
    ORDER BY a.created_at DESC
")->fetchAll();

// Menus
$menus = $pdo->query("
    SELECT m.*, t.libelle AS theme, r.libelle AS regime
    FROM menu m
    JOIN theme  t ON m.theme_id  = t.theme_id
    JOIN regime r ON m.regime_id = r.regime_id
    WHERE m.actif = 1
    ORDER BY m.titre
")->fetchAll();

// Horaires
$horaires = $pdo->query("SELECT * FROM horaire ORDER BY horaire_id")->fetchAll();

$statuts_labels = [
    'en_attente'             => ['label'=>'En attente',            'color'=>'#856404','bg'=>'#fff3cd'],
    'accepte'                => ['label'=>'Acceptée',              'color'=>'#0c5460','bg'=>'#d1ecf1'],
    'en_preparation'         => ['label'=>'En préparation',        'color'=>'#155724','bg'=>'#d4edda'],
    'en_cours_livraison'     => ['label'=>'En cours de livraison', 'color'=>'#004085','bg'=>'#cce5ff'],
    'livre'                  => ['label'=>'Livrée',                'color'=>'#155724','bg'=>'#d4edda'],
    'attente_retour_materiel'=> ['label'=>'Retour matériel',       'color'=>'#721c24','bg'=>'#f8d7da'],
    'terminee'               => ['label'=>'Terminée',              'color'=>'#383d41','bg'=>'#e2e3e5'],
    'annulee'                => ['label'=>'Annulée',               'color'=>'#721c24','bg'=>'#f8d7da'],
];

$statuts_suivants = [
    'en_attente'             => ['accepte','annulee'],
    'accepte'                => ['en_preparation'],
    'en_preparation'         => ['en_cours_livraison'],
    'en_cours_livraison'     => ['livre'],
    'livre'                  => ['attente_retour_materiel','terminee'],
    'attente_retour_materiel'=> ['terminee'],
];
?>

<main id="contenu-principal" style="padding-top:90px; background:var(--creme); min-height:100vh;">

  <!-- En-tête -->
  <section style="background:#2c1a1a; padding:40px 0 24px; color:#fff;">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
      <div>
        <h1 style="font-family:'Playfair Display',serif; font-size:clamp(1.5rem,4vw,2rem); margin-bottom:4px;">
          <i class="bi bi-briefcase" aria-hidden="true"></i> Espace Employé
        </h1>
        <p style="opacity:0.7; font-size:0.9rem;">
          Connecté en tant que <strong><?= htmlspecialchars($_SESSION['prenom'].' '.$_SESSION['nom']) ?></strong>
          · Rôle : <strong><?= htmlspecialchars($_SESSION['role']) ?></strong>
        </p>
      </div>
    </div>
  </section>

  <div class="container" style="padding:30px 20px 80px;">

    <!-- Messages -->
    <?php if (!empty($errors)): ?>
      <div role="alert" style="background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;border-radius:var(--radius);padding:14px 18px;margin-bottom:20px;">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
      </div>
    <?php endif; ?>
    <?php if ($ok_msg): ?>
      <div role="status" style="background:#d4edda;border:1px solid #c3e6cb;color:#155724;border-radius:var(--radius);padding:14px 18px;margin-bottom:20px;">
        <i class="bi bi-check-circle" aria-hidden="true"></i> <?= htmlspecialchars($ok_msg) ?>
      </div>
    <?php endif; ?>

    <!-- Onglets -->
    <nav aria-label="Sections espace employé" style="display:flex; gap:4px; margin-bottom:28px; background:var(--blanc); border-radius:var(--radius); padding:6px; box-shadow:var(--ombre); flex-wrap:wrap;">
      <?php
      $tabs = [
          'commandes' => ['icon'=>'bi-bag',          'label'=>'Commandes ('.count($commandes).')'],
          'avis'      => ['icon'=>'bi-star',          'label'=>'Avis ('.count($avis_attente).' en attente)'],
          'menus'     => ['icon'=>'bi-book',          'label'=>'Menus ('.count($menus).')'],
          'horaires'  => ['icon'=>'bi-clock',         'label'=>'Horaires'],
      ];
      foreach ($tabs as $key => $tab): ?>
        <a href="?onglet=<?= $key ?>"
          style="padding:10px 18px; border-radius:8px; font-size:0.88rem; font-weight:700; text-decoration:none; transition:all 0.2s;
            <?= $onglet === $key ? 'background:var(--bordeaux); color:#fff;' : 'color:var(--texte-leger);' ?>">
          <i class="bi <?= $tab['icon'] ?>" aria-hidden="true"></i> <?= $tab['label'] ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <!-- ============================================================
         ONGLET COMMANDES
    ============================================================ -->
    <?php if ($onglet === 'commandes'): ?>

      <!-- Filtres -->
      <div style="background:var(--blanc); border-radius:var(--radius); padding:20px 24px; box-shadow:var(--ombre); margin-bottom:24px; display:flex; gap:16px; flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1; min-width:200px;">
          <label for="filtre-client" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:5px;">Rechercher un client</label>
          <input type="text" id="filtre-client" placeholder="Nom, prénom ou email..."
            value="<?= htmlspecialchars($filtre_client) ?>"
            style="width:100%; padding:9px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem; font-family:inherit;"
            oninput="filtrerCommandes()">
        </div>
        <div style="min-width:200px;">
          <label for="filtre-statut" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:5px;">Filtrer par statut</label>
          <select id="filtre-statut"
            style="width:100%; padding:9px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem; font-family:inherit; background:var(--blanc);"
            onchange="filtrerCommandes()">
            <option value="">Tous les statuts</option>
            <?php foreach ($statuts_labels as $k => $s): ?>
              <option value="<?= $k ?>" <?= $filtre_statut === $k ? 'selected' : '' ?>><?= $s['label'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <a href="?onglet=commandes" style="font-size:0.85rem; color:var(--bordeaux); font-weight:700; align-self:center;">
          Réinitialiser
        </a>
      </div>

      <!-- Liste commandes -->
      <?php if (empty($commandes)): ?>
        <div style="text-align:center; padding:60px; background:var(--blanc); border-radius:var(--radius);">
          <p style="color:var(--texte-leger);">Aucune commande trouvée.</p>
        </div>
      <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:16px;" id="liste-commandes">
          <?php foreach ($commandes as $cmd):
            $st = $statuts_labels[$cmd['statut']] ?? ['label'=>$cmd['statut'],'color'=>'#333','bg'=>'#eee'];
            $suivants = $statuts_suivants[$cmd['statut']] ?? [];
          ?>
            <article style="background:var(--blanc); border-radius:var(--radius); box-shadow:var(--ombre); overflow:hidden;"
              data-client="<?= strtolower($cmd['prenom'].' '.$cmd['nom'].' '.$cmd['email']) ?>"
              data-statut="<?= $cmd['statut'] ?>">

              <!-- Header -->
              <div style="padding:16px 22px; border-bottom:1px solid var(--gris-clair); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <div>
                  <p style="font-weight:700; color:var(--bordeaux);"><?= htmlspecialchars($cmd['menu_titre']) ?></p>
                  <p style="font-size:0.82rem; color:var(--texte-leger);">
                    N° <?= htmlspecialchars($cmd['numero_commande']) ?> ·
                    <?= htmlspecialchars($cmd['prenom'].' '.$cmd['nom']) ?> ·
                    <a href="mailto:<?= htmlspecialchars($cmd['email']) ?>" style="color:var(--bordeaux);"><?= htmlspecialchars($cmd['email']) ?></a>
                    <?php if ($cmd['telephone']): ?> · <a href="tel:<?= htmlspecialchars($cmd['telephone']) ?>" style="color:var(--bordeaux);"><?= htmlspecialchars($cmd['telephone']) ?></a><?php endif; ?>
                  </p>
                </div>
                <span style="background:<?= $st['bg'] ?>; color:<?= $st['color'] ?>; padding:4px 12px; border-radius:50px; font-size:0.8rem; font-weight:700;">
                  <?= $st['label'] ?>
                </span>
              </div>

              <!-- Détails -->
              <div style="padding:14px 22px; display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:10px; font-size:0.88rem;">
                <div>
                  <span style="color:var(--texte-leger);">Prestation</span><br>
                  <strong><?= date('d/m/Y', strtotime($cmd['date_prestation'])) ?> à <?= substr($cmd['heure_livraison'],0,5) ?></strong>
                </div>
                <div>
                  <span style="color:var(--texte-leger);">Livraison</span><br>
                  <strong><?= htmlspecialchars($cmd['adresse_livraison'].', '.$cmd['ville_livraison']) ?></strong>
                </div>
                <div>
                  <span style="color:var(--texte-leger);">Personnes</span><br>
                  <strong><?= $cmd['nombre_personnes'] ?></strong>
                </div>
                <div>
                  <span style="color:var(--texte-leger);">Total</span><br>
                  <strong style="color:var(--bordeaux);"><?= number_format($cmd['prix_total'],2,',',' ') ?> €</strong>
                </div>
              </div>

              <!-- Actions statut -->
              <?php if (!empty($suivants) || in_array($cmd['statut'], ['en_attente'])): ?>
                <div style="padding:14px 22px; background:var(--creme); border-top:1px solid var(--gris-clair);">
                  <form method="POST" id="form-<?= $cmd['commande_id'] ?>">
                    <input type="hidden" name="action"      value="update_statut">
                    <input type="hidden" name="commande_id" value="<?= $cmd['commande_id'] ?>">

                    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                      <?php foreach ($suivants as $s):
                        $sl = $statuts_labels[$s];
                      ?>
                        <?php if ($s === 'annulee'): ?>
                          <button type="button"
                            onclick="ouvrirModalAnnulation(<?= $cmd['commande_id'] ?>)"
                            style="padding:7px 16px; border:1.5px solid #dc3545; color:#dc3545; background:none; border-radius:50px; font-size:0.82rem; font-weight:700; cursor:pointer;">
                            <i class="bi bi-x-circle" aria-hidden="true"></i> Annuler
                          </button>
                        <?php else: ?>
                          <button type="submit" name="statut" value="<?= $s ?>"
                            style="padding:7px 16px; background:<?= $sl['bg'] ?>; color:<?= $sl['color'] ?>; border:1.5px solid <?= $sl['color'] ?>; border-radius:50px; font-size:0.82rem; font-weight:700; cursor:pointer;"
                            onclick="document.getElementById('form-<?= $cmd['commande_id'] ?>').querySelector('[name=statut]') || this.setAttribute('name','statut')">
                            → <?= $sl['label'] ?>
                          </button>
                        <?php endif; ?>
                      <?php endforeach; ?>

                      <!-- Commentaire optionnel -->
                      <input type="text" name="commentaire" placeholder="Commentaire (optionnel)..."
                        style="flex:1; min-width:180px; padding:7px 12px; border:1.5px solid #ddd; border-radius:50px; font-size:0.82rem; font-family:inherit;">
                    </div>
                  </form>
                </div>
              <?php endif; ?>

            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <!-- ============================================================
         ONGLET AVIS
    ============================================================ -->
    <?php elseif ($onglet === 'avis'): ?>

      <?php if (empty($avis_attente)): ?>
        <div style="text-align:center; padding:60px; background:var(--blanc); border-radius:var(--radius); box-shadow:var(--ombre);">
          <i class="bi bi-check-circle" style="font-size:2.5rem; color:var(--or); display:block; margin-bottom:12px;" aria-hidden="true"></i>
          <p style="color:var(--texte-leger);">Aucun avis en attente de modération.</p>
        </div>
      <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:16px;">
          <?php foreach ($avis_attente as $avis): ?>
            <article style="background:var(--blanc); border-radius:var(--radius); padding:24px; box-shadow:var(--ombre);">
              <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; margin-bottom:12px;">
                <div>
                  <p style="font-weight:700; color:var(--bordeaux); margin-bottom:2px;">
                    <?= htmlspecialchars($avis['prenom'].' '.$avis['nom']) ?>
                  </p>
                  <p style="font-size:0.82rem; color:var(--texte-leger);">
                    Menu : <?= htmlspecialchars($avis['menu_titre']) ?> ·
                    <time datetime="<?= $avis['created_at'] ?>"><?= date('d/m/Y', strtotime($avis['created_at'])) ?></time>
                  </p>
                </div>
                <div style="color:var(--or); font-size:1.2rem;" aria-label="Note : <?= $avis['note'] ?>/5">
                  <?= str_repeat('★', $avis['note']) ?><?= str_repeat('☆', 5 - $avis['note']) ?>
                </div>
              </div>
              <p style="font-style:italic; color:var(--texte); margin-bottom:16px; line-height:1.7;">
                "<?= htmlspecialchars($avis['description']) ?>"
              </p>
              <div style="display:flex; gap:10px;">
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action"  value="moderer_avis">
                  <input type="hidden" name="avis_id" value="<?= $avis['avis_id'] ?>">
                  <input type="hidden" name="statut"  value="valide">
                  <button type="submit" style="padding:8px 18px; background:#d4edda; color:#155724; border:1.5px solid #c3e6cb; border-radius:50px; font-size:0.85rem; font-weight:700; cursor:pointer;">
                    <i class="bi bi-check-lg" aria-hidden="true"></i> Publier
                  </button>
                </form>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action"  value="moderer_avis">
                  <input type="hidden" name="avis_id" value="<?= $avis['avis_id'] ?>">
                  <input type="hidden" name="statut"  value="refuse">
                  <button type="submit" style="padding:8px 18px; background:#f8d7da; color:#721c24; border:1.5px solid #f5c6cb; border-radius:50px; font-size:0.85rem; font-weight:700; cursor:pointer;">
                    <i class="bi bi-x-lg" aria-hidden="true"></i> Refuser
                  </button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <!-- ============================================================
         ONGLET MENUS
    ============================================================ -->
    <?php elseif ($onglet === 'menus'): ?>

      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:12px;">
        <h2 style="font-family:'Playfair Display',serif; font-size:1.3rem; color:var(--bordeaux);">
          Gestion des menus
        </h2>
        <a href="/pages/menu-form.php" class="btn btn-primary" style="padding:10px 20px; font-size:0.9rem;">
          <i class="bi bi-plus-circle" aria-hidden="true"></i> Nouveau menu
        </a>
      </div>

      <div style="display:flex; flex-direction:column; gap:14px;">
        <?php foreach ($menus as $m): ?>
          <div style="background:var(--blanc); border-radius:var(--radius); padding:20px 24px; box-shadow:var(--ombre); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
            <div style="flex:1;">
              <p style="font-weight:700; color:var(--bordeaux); margin-bottom:4px;"><?= htmlspecialchars($m['titre']) ?></p>
              <p style="font-size:0.82rem; color:var(--texte-leger);">
                <?= htmlspecialchars($m['theme']) ?> · <?= htmlspecialchars($m['regime']) ?> ·
                <?= number_format($m['prix_par_personne'],2,',',' ') ?>€/pers. ·
                Min. <?= $m['nombre_personne_min'] ?> pers. ·
                <span style="color:<?= $m['quantite_restante'] <= 3 ? '#721c24' : '#155724' ?>; font-weight:700;">
                  Stock : <?= $m['quantite_restante'] ?>
                </span>
              </p>
            </div>
            <div style="display:flex; gap:8px;">
              <a href="/pages/menu-form.php?id=<?= $m['menu_id'] ?>"
                style="padding:7px 14px; background:var(--gris-clair); color:var(--texte); border-radius:50px; font-size:0.82rem; font-weight:700; text-decoration:none;">
                <i class="bi bi-pencil" aria-hidden="true"></i> Modifier
              </a>
              <form method="POST" onsubmit="return confirm('Désactiver ce menu ?');" style="display:inline;">
                <input type="hidden" name="action"  value="supprimer_menu">
                <input type="hidden" name="menu_id" value="<?= $m['menu_id'] ?>">
                <button type="submit" style="padding:7px 14px; background:#f8d7da; color:#721c24; border:none; border-radius:50px; font-size:0.82rem; font-weight:700; cursor:pointer;">
                  <i class="bi bi-trash" aria-hidden="true"></i> Désactiver
                </button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <!-- ============================================================
         ONGLET HORAIRES
    ============================================================ -->
    <?php elseif ($onglet === 'horaires'): ?>

      <div style="max-width:560px;">
        <h2 style="font-family:'Playfair Display',serif; font-size:1.3rem; color:var(--bordeaux); margin-bottom:20px;">
          <i class="bi bi-clock" aria-hidden="true"></i> Modifier les horaires
        </h2>
        <form method="POST">
          <input type="hidden" name="action" value="update_horaires">
          <div style="background:var(--blanc); border-radius:var(--radius); padding:28px; box-shadow:var(--ombre); display:flex; flex-direction:column; gap:14px;">
            <?php foreach ($horaires as $h): ?>
              <div style="display:grid; grid-template-columns:100px 1fr 1fr auto; gap:10px; align-items:center;">
                <span style="font-weight:700; font-size:0.9rem;"><?= htmlspecialchars($h['jour']) ?></span>
                <input type="time" name="horaires[<?= $h['horaire_id'] ?>][ouverture]"
                  value="<?= htmlspecialchars($h['heure_ouverture'] ?? '09:00') ?>"
                  <?= $h['ferme'] ? 'disabled' : '' ?>
                  style="padding:7px 10px; border:1.5px solid #ddd; border-radius:8px; font-size:0.88rem; font-family:inherit;">
                <input type="time" name="horaires[<?= $h['horaire_id'] ?>][fermeture]"
                  value="<?= htmlspecialchars($h['heure_fermeture'] ?? '18:00') ?>"
                  <?= $h['ferme'] ? 'disabled' : '' ?>
                  style="padding:7px 10px; border:1.5px solid #ddd; border-radius:8px; font-size:0.88rem; font-family:inherit;">
                <label style="display:flex; align-items:center; gap:6px; font-size:0.82rem; cursor:pointer; white-space:nowrap;">
                  <input type="checkbox" name="horaires[<?= $h['horaire_id'] ?>][ferme]"
                    <?= $h['ferme'] ? 'checked' : '' ?>
                    style="accent-color:var(--bordeaux);"
                    onchange="toggleJour(this)">
                  Fermé
                </label>
              </div>
            <?php endforeach; ?>
            <button type="submit" class="btn btn-primary" style="margin-top:10px; width:100%;">
              <i class="bi bi-save" aria-hidden="true"></i> Enregistrer les horaires
            </button>
          </div>
        </form>
      </div>

    <?php endif; ?>

  </div>
</main>

<!-- Modal annulation commande -->
<div id="modal-annulation" role="dialog" aria-modal="true" aria-labelledby="titre-modal-annulation"
  style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center; padding:20px;">
  <div style="background:var(--blanc); border-radius:var(--radius); padding:32px; max-width:460px; width:100%; box-shadow:var(--ombre-forte);">
    <h2 id="titre-modal-annulation" style="font-family:'Playfair Display',serif; color:var(--bordeaux); margin-bottom:20px;">
      Annuler la commande
    </h2>
    <form method="POST">
      <input type="hidden" name="action"      value="update_statut">
      <input type="hidden" name="statut"      value="annulee">
      <input type="hidden" name="commande_id" id="annul-commande-id" value="">

      <div style="margin-bottom:16px;">
        <label for="mode_contact" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
          Mode de contact utilisé * <small style="color:var(--texte-leger);">(obligatoire)</small>
        </label>
        <select name="mode_contact" id="mode_contact" required
          style="width:100%; padding:10px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem; font-family:inherit; background:var(--blanc);">
          <option value="">— Choisir —</option>
          <option value="GSM">Appel téléphonique (GSM)</option>
          <option value="mail">E-mail</option>
        </select>
      </div>

      <div style="margin-bottom:24px;">
        <label for="motif_annulation" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
          Motif d'annulation * <small style="color:var(--texte-leger);">(obligatoire)</small>
        </label>
        <textarea name="motif_annulation" id="motif_annulation" required rows="3"
          placeholder="Décrivez le motif de l'annulation..."
          style="width:100%; padding:10px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem; font-family:inherit; resize:vertical;"></textarea>
      </div>

      <div style="display:flex; gap:12px;">
        <button type="submit" style="flex:1; padding:12px; background:#dc3545; color:#fff; border:none; border-radius:50px; font-weight:700; cursor:pointer; font-family:inherit;">
          Confirmer l'annulation
        </button>
        <button type="button" onclick="fermerModalAnnulation()"
          style="flex:1; padding:12px; background:none; border:1.5px solid #ddd; border-radius:50px; font-family:inherit; font-weight:700; color:var(--texte-leger); cursor:pointer;">
          Retour
        </button>
      </div>
    </form>
  </div>
</div>

<script>
// Filtrage côté client des commandes
function filtrerCommandes() {
  const client = document.getElementById('filtre-client').value.toLowerCase();
  const statut = document.getElementById('filtre-statut').value;
  document.querySelectorAll('#liste-commandes article').forEach(article => {
    const matchClient = !client || article.dataset.client.includes(client);
    const matchStatut = !statut || article.dataset.statut === statut;
    article.style.display = (matchClient && matchStatut) ? '' : 'none';
  });
}

// Modal annulation
function ouvrirModalAnnulation(id) {
  document.getElementById('annul-commande-id').value = id;
  document.getElementById('modal-annulation').style.display = 'flex';
}
function fermerModalAnnulation() {
  document.getElementById('modal-annulation').style.display = 'none';
}
document.getElementById('modal-annulation').addEventListener('click', function(e) {
  if (e.target === this) fermerModalAnnulation();
});
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') fermerModalAnnulation();
});

// Toggle jour fermé dans horaires
function toggleJour(cb) {
  const row = cb.closest('div');
  row.querySelectorAll('input[type="time"]').forEach(i => i.disabled = cb.checked);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
