<?php
$titre_page = "Mon Espace";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';

// Protection
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_apres_login'] = '/pages/espace-utilisateur.php';
    header('Location: /pages/login.php');
    exit;
}

$pdo    = getDB();
$uid    = $_SESSION['user_id'];
$errors = [];
$ok_msg = '';

// ============================================================
// ACTION : Modifier les infos personnelles
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'modifier_profil') {
        $prenom      = trim($_POST['prenom']      ?? '');
        $nom         = trim($_POST['nom']         ?? '');
        $telephone   = trim($_POST['telephone']   ?? '');
        $adresse     = trim($_POST['adresse']     ?? '');
        $ville       = trim($_POST['ville']       ?? '');
        $code_postal = trim($_POST['code_postal'] ?? '');

        if (empty($prenom) || empty($nom)) $errors[] = "Prénom et nom sont obligatoires.";

        if (empty($errors)) {
            $pdo->prepare("
                UPDATE utilisateur SET prenom=?, nom=?, telephone=?, adresse=?, ville=?, code_postal=?
                WHERE utilisateur_id=?
            ")->execute([$prenom, $nom, $telephone, $adresse, $ville, $code_postal, $uid]);
            $_SESSION['prenom'] = $prenom;
            $_SESSION['nom']    = $nom;
            $ok_msg = "Vos informations ont été mises à jour.";
        }
    }

    // Annuler une commande
    if ($_POST['action'] === 'annuler_commande') {
        $cid = filter_input(INPUT_POST, 'commande_id', FILTER_VALIDATE_INT);
        if ($cid) {
            // Vérifier que la commande appartient à l'utilisateur et est annulable
            $stmt = $pdo->prepare("
                SELECT * FROM commande WHERE commande_id=? AND utilisateur_id=? AND statut='en_attente'
            ");
            $stmt->execute([$cid, $uid]);
            if ($stmt->fetch()) {
                $pdo->prepare("UPDATE commande SET statut='annulee' WHERE commande_id=?")
                    ->execute([$cid]);
                $pdo->prepare("
                    INSERT INTO suivi_commande (commande_id, statut, commentaire)
                    VALUES (?, 'annulee', 'Annulée par le client')
                ")->execute([$cid]);
                // Remettre le stock
                $pdo->prepare("
                    UPDATE menu SET quantite_restante = quantite_restante + 1
                    WHERE menu_id = (SELECT menu_id FROM commande WHERE commande_id=?)
                ")->execute([$cid]);
                $ok_msg = "Votre commande a été annulée.";
            } else {
                $errors[] = "Cette commande ne peut pas être annulée.";
            }
        }
    }

    // Soumettre un avis
    if ($_POST['action'] === 'soumettre_avis') {
        $cid  = filter_input(INPUT_POST, 'commande_id', FILTER_VALIDATE_INT);
        $note = filter_input(INPUT_POST, 'note',        FILTER_VALIDATE_INT);
        $desc = trim($_POST['description'] ?? '');

        if (!$cid || !$note || $note < 1 || $note > 5)
            $errors[] = "Note invalide (1 à 5).";
        if (empty($desc))
            $errors[] = "Le commentaire est obligatoire.";

        if (empty($errors)) {
            // Vérifier que la commande est terminée et appartient à l'utilisateur
            $stmt = $pdo->prepare("
                SELECT * FROM commande WHERE commande_id=? AND utilisateur_id=? AND statut='terminee'
            ");
            $stmt->execute([$cid, $uid]);
            if ($stmt->fetch()) {
                // Vérifier qu'un avis n'existe pas déjà
                $exist = $pdo->prepare("SELECT avis_id FROM avis WHERE commande_id=?");
                $exist->execute([$cid]);
                if ($exist->fetch()) {
                    $errors[] = "Vous avez déjà soumis un avis pour cette commande.";
                } else {
                    $pdo->prepare("
                        INSERT INTO avis (commande_id, utilisateur_id, note, description, statut)
                        VALUES (?, ?, ?, ?, 'en_attente')
                    ")->execute([$cid, $uid, $note, $desc]);
                    $ok_msg = "Votre avis a été soumis. Il sera visible après validation par notre équipe.";
                }
            } else {
                $errors[] = "Cette commande n'est pas éligible à un avis.";
            }
        }
    }
}

// Récupérer les données utilisateur
$user = $pdo->prepare("SELECT * FROM utilisateur WHERE utilisateur_id=?");
$user->execute([$uid]);
$user = $user->fetch();

// Récupérer les commandes avec détails
$commandes = $pdo->prepare("
    SELECT c.*, m.titre AS menu_titre, m.prix_par_personne,
           a.avis_id, a.note AS avis_note, a.statut AS avis_statut
    FROM commande c
    JOIN menu m ON c.menu_id = m.menu_id
    LEFT JOIN avis a ON a.commande_id = c.commande_id
    WHERE c.utilisateur_id = ?
    ORDER BY c.date_commande DESC
");
$commandes->execute([$uid]);
$commandes = $commandes->fetchAll();

// Onglet actif
$onglet = $_GET['onglet'] ?? 'commandes';

// Libellés statuts
$statuts = [
    'en_attente'             => ['label' => 'En attente',           'color' => '#856404', 'bg' => '#fff3cd'],
    'accepte'                => ['label' => 'Acceptée',             'color' => '#0c5460', 'bg' => '#d1ecf1'],
    'en_preparation'         => ['label' => 'En préparation',       'color' => '#155724', 'bg' => '#d4edda'],
    'en_cours_livraison'     => ['label' => 'En cours de livraison','color' => '#004085', 'bg' => '#cce5ff'],
    'livre'                  => ['label' => 'Livrée',               'color' => '#155724', 'bg' => '#d4edda'],
    'attente_retour_materiel'=> ['label' => 'Retour matériel',      'color' => '#721c24', 'bg' => '#f8d7da'],
    'terminee'               => ['label' => 'Terminée',             'color' => '#383d41', 'bg' => '#e2e3e5'],
    'annulee'                => ['label' => 'Annulée',              'color' => '#721c24', 'bg' => '#f8d7da'],
];
?>

<main id="contenu-principal" style="padding-top:90px; background:var(--creme); min-height:100vh;">

  <!-- En-tête -->
  <section style="background:var(--bordeaux); padding:50px 0 30px; color:#fff;">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
      <div>
        <h1 style="font-family:'Playfair Display',serif; font-size:clamp(1.6rem,4vw,2.2rem); margin-bottom:6px;">
          Bonjour, <?= htmlspecialchars($_SESSION['prenom']) ?> 👋
        </h1>
        <p style="opacity:0.8;">Gérez vos commandes et vos informations personnelles.</p>
      </div>
      <a href="/pages/menus.php" class="btn btn-outline">
        <i class="bi bi-book" aria-hidden="true"></i> Passer une commande
      </a>
    </div>
  </section>

  <div class="container" style="padding:36px 20px 80px;">

    <!-- Messages -->
    <?php if (!empty($errors)): ?>
      <div role="alert" style="background:#f8d7da;border:1px solid #f5c6cb;color:#721c24;border-radius:var(--radius);padding:16px;margin-bottom:24px;">
        <strong><i class="bi bi-exclamation-triangle" aria-hidden="true"></i></strong>
        <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
      </div>
    <?php endif; ?>
    <?php if ($ok_msg): ?>
      <div role="status" style="background:#d4edda;border:1px solid #c3e6cb;color:#155724;border-radius:var(--radius);padding:16px;margin-bottom:24px;">
        <i class="bi bi-check-circle" aria-hidden="true"></i>
        <?= htmlspecialchars($ok_msg) ?>
      </div>
    <?php endif; ?>

    <!-- Onglets nav -->
    <nav aria-label="Sections de l'espace utilisateur" style="display:flex; gap:4px; margin-bottom:28px; background:var(--blanc); border-radius:var(--radius); padding:6px; box-shadow:var(--ombre); width:fit-content;">
      <?php
      $tabs = [
          'commandes' => ['icon'=>'bi-bag',     'label'=>'Mes commandes ('  .count($commandes).')'],
          'profil'    => ['icon'=>'bi-person',   'label'=>'Mon profil'],
      ];
      foreach ($tabs as $key => $tab): ?>
        <a href="?onglet=<?= $key ?>"
          style="padding:10px 22px; border-radius:8px; font-size:0.9rem; font-weight:700; text-decoration:none; transition:all 0.2s;
            <?= $onglet === $key ? 'background:var(--bordeaux); color:#fff;' : 'color:var(--texte-leger);' ?>"
          <?= $onglet === $key ? 'aria-current="true"' : '' ?>>
          <i class="bi <?= $tab['icon'] ?>" aria-hidden="true"></i>
          <?= $tab['label'] ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <!-- ============================================================
         ONGLET : MES COMMANDES
    ============================================================ -->
    <?php if ($onglet === 'commandes'): ?>

      <?php if (empty($commandes)): ?>
        <div style="text-align:center; padding:80px 20px; background:var(--blanc); border-radius:var(--radius); box-shadow:var(--ombre);">
          <i class="bi bi-bag" style="font-size:3rem; color:var(--or); display:block; margin-bottom:16px;" aria-hidden="true"></i>
          <p style="color:var(--texte-leger); font-size:1.1rem; margin-bottom:24px;">Vous n'avez pas encore passé de commande.</p>
          <a href="/pages/menus.php" class="btn btn-primary">Découvrir nos menus</a>
        </div>

      <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:20px;">

          <?php foreach ($commandes as $cmd): ?>
            <?php
            $st     = $statuts[$cmd['statut']] ?? ['label'=>$cmd['statut'],'color'=>'#333','bg'=>'#eee'];
            $annulable  = ($cmd['statut'] === 'en_attente');
            $modifiable = ($cmd['statut'] === 'en_attente');
            $suivi_actif = in_array($cmd['statut'], ['accepte','en_preparation','en_cours_livraison','livre','attente_retour_materiel','terminee']);
            $peut_avis  = ($cmd['statut'] === 'terminee' && !$cmd['avis_id']);
            ?>

            <article style="background:var(--blanc); border-radius:var(--radius); box-shadow:var(--ombre); overflow:hidden;">

              <!-- En-tête commande -->
              <div style="padding:20px 24px; border-bottom:1px solid var(--gris-clair); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                <div>
                  <p style="font-weight:700; color:var(--bordeaux); font-size:1rem;"><?= htmlspecialchars($cmd['menu_titre']) ?></p>
                  <p style="font-size:0.82rem; color:var(--texte-leger);">
                    N° <?= htmlspecialchars($cmd['numero_commande']) ?> ·
                    <time datetime="<?= $cmd['date_commande'] ?>">
                      <?= date('d/m/Y à H:i', strtotime($cmd['date_commande'])) ?>
                    </time>
                  </p>
                </div>
                <span style="background:<?= $st['bg'] ?>; color:<?= $st['color'] ?>; padding:5px 14px; border-radius:50px; font-size:0.82rem; font-weight:700;">
                  <?= $st['label'] ?>
                </span>
              </div>

              <!-- Détails -->
              <div style="padding:20px 24px; display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:14px;">
                <div>
                  <p style="font-size:0.78rem; color:var(--texte-leger); margin-bottom:2px;">Date prestation</p>
                  <p style="font-weight:700; font-size:0.9rem;">
                    <time datetime="<?= $cmd['date_prestation'] ?>">
                      <?= date('d/m/Y', strtotime($cmd['date_prestation'])) ?>
                    </time>
                    à <?= substr($cmd['heure_livraison'], 0, 5) ?>
                  </p>
                </div>
                <div>
                  <p style="font-size:0.78rem; color:var(--texte-leger); margin-bottom:2px;">Livraison</p>
                  <p style="font-weight:700; font-size:0.9rem;">
                    <?= htmlspecialchars($cmd['adresse_livraison']) ?>, <?= htmlspecialchars($cmd['ville_livraison']) ?>
                  </p>
                </div>
                <div>
                  <p style="font-size:0.78rem; color:var(--texte-leger); margin-bottom:2px;">Personnes</p>
                  <p style="font-weight:700; font-size:0.9rem;"><?= $cmd['nombre_personnes'] ?></p>
                </div>
                <div>
                  <p style="font-size:0.78rem; color:var(--texte-leger); margin-bottom:2px;">Total</p>
                  <p style="font-weight:700; font-size:1rem; color:var(--bordeaux);">
                    <?= number_format($cmd['prix_total'], 2, ',', ' ') ?> €
                    <?php if ($cmd['reduction'] > 0): ?>
                      <span style="font-size:0.75rem; color:#155724; font-weight:400;">
                        (dont -<?= number_format($cmd['reduction'], 2, ',', ' ') ?>€ de réduction)
                      </span>
                    <?php endif; ?>
                  </p>
                </div>
              </div>

              <!-- Suivi de commande -->
              <?php if ($suivi_actif): ?>
                <?php
                $suivi = $pdo->prepare("
                    SELECT * FROM suivi_commande WHERE commande_id=? ORDER BY date_modif ASC
                ");
                $suivi->execute([$cmd['commande_id']]);
                $suivi = $suivi->fetchAll();
                ?>
                <div style="padding:16px 24px; background:var(--creme); border-top:1px solid var(--gris-clair);">
                  <p style="font-weight:700; font-size:0.88rem; margin-bottom:12px; color:var(--texte);">
                    <i class="bi bi-clock-history" aria-hidden="true"></i> Suivi de la commande
                  </p>
                  <ol style="list-style:none; position:relative; padding-left:20px;" aria-label="Historique de la commande">
                    <li style="position:absolute; left:7px; top:0; bottom:0; width:2px; background:var(--or); opacity:0.3;" aria-hidden="true"></li>
                    <?php foreach ($suivi as $s):
                      $sti = $statuts[$s['statut']] ?? ['label'=>$s['statut'],'color'=>'#333','bg'=>'#eee'];
                    ?>
                      <li style="position:relative; margin-bottom:12px; padding-left:16px;">
                        <span style="position:absolute; left:-6px; top:4px; width:10px; height:10px; border-radius:50%; background:var(--or);" aria-hidden="true"></span>
                        <span style="font-size:0.82rem; font-weight:700; color:<?= $sti['color'] ?>;">
                          <?= $sti['label'] ?>
                        </span>
                        <time style="font-size:0.78rem; color:var(--texte-leger); display:block;" datetime="<?= $s['date_modif'] ?>">
                          <?= date('d/m/Y à H:i', strtotime($s['date_modif'])) ?>
                        </time>
                        <?php if (!empty($s['commentaire'])): ?>
                          <p style="font-size:0.8rem; color:var(--texte-leger); margin-top:2px;"><?= htmlspecialchars($s['commentaire']) ?></p>
                        <?php endif; ?>
                      </li>
                    <?php endforeach; ?>
                  </ol>
                </div>
              <?php endif; ?>

              <!-- Actions -->
              <?php if ($annulable || $peut_avis): ?>
                <div style="padding:16px 24px; border-top:1px solid var(--gris-clair); display:flex; gap:10px; flex-wrap:wrap;">

                  <?php if ($annulable): ?>
                    <form method="POST" onsubmit="return confirm('Confirmer l\'annulation de cette commande ?');" style="display:inline;">
                      <input type="hidden" name="action"      value="annuler_commande">
                      <input type="hidden" name="commande_id" value="<?= $cmd['commande_id'] ?>">
                      <button type="submit" style="background:none; border:1.5px solid #dc3545; color:#dc3545; padding:8px 16px; border-radius:50px; font-size:0.85rem; font-weight:700; cursor:pointer; transition:all 0.2s;"
                        onmouseover="this.style.background='#dc3545';this.style.color='#fff';"
                        onmouseout="this.style.background='none';this.style.color='#dc3545';">
                        <i class="bi bi-x-circle" aria-hidden="true"></i> Annuler la commande
                      </button>
                    </form>
                  <?php endif; ?>

                  <?php if ($peut_avis): ?>
                    <button onclick="ouvrirModalAvis(<?= $cmd['commande_id'] ?>, '<?= htmlspecialchars(addslashes($cmd['menu_titre'])) ?>')"
                      class="btn btn-or" style="padding:8px 18px; font-size:0.85rem;">
                      <i class="bi bi-star" aria-hidden="true"></i> Laisser un avis
                    </button>
                  <?php endif; ?>

                  <?php if ($cmd['avis_id']): ?>
                    <span style="font-size:0.85rem; color:var(--texte-leger); padding:8px 0;">
                      <i class="bi bi-check-circle" style="color:#155724;" aria-hidden="true"></i>
                      Avis soumis (<?= $cmd['avis_statut'] === 'valide' ? 'publié' : 'en attente de validation' ?>)
                    </span>
                  <?php endif; ?>

                </div>
              <?php endif; ?>

            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <!-- ============================================================
         ONGLET : MON PROFIL
    ============================================================ -->
    <?php elseif ($onglet === 'profil'): ?>

      <div style="max-width:600px;">
        <div id="modifier" style="background:var(--blanc); border-radius:var(--radius); padding:36px; box-shadow:var(--ombre);">
          <h2 style="font-family:'Playfair Display',serif; font-size:1.3rem; color:var(--bordeaux); margin-bottom:24px;">
            <i class="bi bi-pencil" aria-hidden="true"></i> Modifier mes informations
          </h2>

          <form method="POST">
            <input type="hidden" name="action" value="modifier_profil">

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
              <div>
                <label for="prenom" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">Prénom *</label>
                <input type="text" id="prenom" name="prenom" required
                  value="<?= htmlspecialchars($user['prenom']) ?>"
                  style="width:100%; padding:11px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit;">
              </div>
              <div>
                <label for="nom" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">Nom *</label>
                <input type="text" id="nom" name="nom" required
                  value="<?= htmlspecialchars($user['nom']) ?>"
                  style="width:100%; padding:11px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit;">
              </div>
            </div>

            <div style="margin-bottom:16px;">
              <label style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">E-mail</label>
              <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled
                style="width:100%; padding:11px 14px; border:1.5px solid #eee; border-radius:8px; font-size:0.95rem; background:#f8f8f8; color:var(--texte-leger);">
              <small style="color:var(--texte-leger);">L'adresse e-mail ne peut pas être modifiée.</small>
            </div>

            <div style="margin-bottom:16px;">
              <label for="telephone" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">Téléphone</label>
              <input type="tel" id="telephone" name="telephone"
                value="<?= htmlspecialchars($user['telephone'] ?? '') ?>"
                style="width:100%; padding:11px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit;">
            </div>

            <div style="margin-bottom:16px;">
              <label for="adresse" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">Adresse</label>
              <input type="text" id="adresse" name="adresse"
                value="<?= htmlspecialchars($user['adresse'] ?? '') ?>"
                style="width:100%; padding:11px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit;">
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:28px;">
              <div>
                <label for="ville" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">Ville</label>
                <input type="text" id="ville" name="ville"
                  value="<?= htmlspecialchars($user['ville'] ?? '') ?>"
                  style="width:100%; padding:11px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit;">
              </div>
              <div>
                <label for="code_postal" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">Code postal</label>
                <input type="text" id="code_postal" name="code_postal"
                  value="<?= htmlspecialchars($user['code_postal'] ?? '') ?>"
                  style="width:100%; padding:11px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit;">
              </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding:14px;">
              <i class="bi bi-save" aria-hidden="true"></i> Enregistrer les modifications
            </button>
          </form>
        </div>
      </div>

    <?php endif; ?>

  </div>
</main>

<!-- ===== MODAL AVIS ===== -->
<div id="modal-avis" role="dialog" aria-modal="true" aria-labelledby="titre-modal-avis"
  style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:2000; align-items:center; justify-content:center; padding:20px;">
  <div style="background:var(--blanc); border-radius:var(--radius); padding:36px; max-width:480px; width:100%; box-shadow:var(--ombre-forte);">
    <h2 id="titre-modal-avis" style="font-family:'Playfair Display',serif; color:var(--bordeaux); margin-bottom:6px;">
      Laisser un avis
    </h2>
    <p id="modal-menu-nom" style="color:var(--texte-leger); font-size:0.9rem; margin-bottom:24px;"></p>

    <form method="POST">
      <input type="hidden" name="action"      value="soumettre_avis">
      <input type="hidden" name="commande_id" id="modal-commande-id" value="">

      <!-- Étoiles interactives -->
      <fieldset style="border:none; padding:0; margin-bottom:20px;">
        <legend style="font-weight:700; font-size:0.9rem; margin-bottom:12px;">Votre note *</legend>
        <div style="display:flex; gap:8px;" role="group" aria-label="Note de 1 à 5 étoiles">
          <?php for ($i = 1; $i <= 5; $i++): ?>
            <label style="cursor:pointer; font-size:2rem; color:#ddd; transition:color 0.15s;" id="etoile-label-<?= $i ?>">
              <input type="radio" name="note" value="<?= $i ?>" required
                style="position:absolute; opacity:0; width:0; height:0;"
                onchange="highlightEtoiles(<?= $i ?>)"
                aria-label="<?= $i ?> étoile<?= $i > 1 ? 's' : '' ?>">
              ★
            </label>
          <?php endfor; ?>
        </div>
      </fieldset>

      <div style="margin-bottom:20px;">
        <label for="description-avis" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
          Votre commentaire *
        </label>
        <textarea id="description-avis" name="description" required rows="4"
          placeholder="Partagez votre expérience..."
          style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit; resize:vertical;"></textarea>
      </div>

      <div style="display:flex; gap:12px;">
        <button type="submit" class="btn btn-primary" style="flex:1; padding:13px;">
          <i class="bi bi-send" aria-hidden="true"></i> Envoyer
        </button>
        <button type="button" onclick="fermerModalAvis()"
          style="flex:1; padding:13px; background:none; border:1.5px solid #ddd; border-radius:50px; font-family:inherit; font-size:0.95rem; cursor:pointer; font-weight:700; color:var(--texte-leger);">
          Annuler
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function ouvrirModalAvis(id, titre) {
  document.getElementById('modal-commande-id').value = id;
  document.getElementById('modal-menu-nom').textContent = titre;
  document.getElementById('modal-avis').style.display = 'flex';
  document.getElementById('titre-modal-avis').focus();
}
function fermerModalAvis() {
  document.getElementById('modal-avis').style.display = 'none';
}
function highlightEtoiles(n) {
  for (let i = 1; i <= 5; i++) {
    document.getElementById('etoile-label-' + i).style.color = i <= n ? 'var(--or)' : '#ddd';
  }
}
// Fermer modal sur clic extérieur
document.getElementById('modal-avis').addEventListener('click', function(e) {
  if (e.target === this) fermerModalAvis();
});
// Fermer modal sur Echap
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') fermerModalAvis();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
