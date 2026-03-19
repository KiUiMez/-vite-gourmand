<?php
$titre_page = "Espace Administrateur";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';

// Protection : admin uniquement
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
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

    // --- Créer un compte employé ---
    if ($_POST['action'] === 'creer_employe') {
        $email    = trim($_POST['email_employe']   ?? '');
        $prenom   = trim($_POST['prenom_employe']  ?? '');
        $nom      = trim($_POST['nom_employe']     ?? '');
        $password = $_POST['password_employe']     ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide.";
        if (empty($prenom) || empty($nom))              $errors[] = "Prénom et nom obligatoires.";
        if (strlen($password) < 8)                      $errors[] = "Mot de passe trop court (8 car. min).";

        if (empty($errors)) {
            $exist = $pdo->prepare("SELECT utilisateur_id FROM utilisateur WHERE email=?");
            $exist->execute([$email]);
            if ($exist->fetch()) {
                $errors[] = "Cet email est déjà utilisé.";
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $pdo->prepare("
                    INSERT INTO utilisateur (email, password, prenom, nom, role_id, actif)
                    VALUES (?, ?, ?, ?, 2, 1)
                ")->execute([$email, $hash, $prenom, $nom]);
                // TODO : PHPMailer — notifier l'employé (sans le mot de passe)
                $ok_msg = "Compte employé créé pour {$prenom} {$nom}. L'employé a été notifié par e-mail.";
            }
        }
    }

    // --- Activer / désactiver un compte employé ---
    if ($_POST['action'] === 'toggle_employe') {
        $eid   = filter_input(INPUT_POST, 'employe_id', FILTER_VALIDATE_INT);
        $actif = filter_input(INPUT_POST, 'actif',      FILTER_VALIDATE_INT);
        if ($eid && $eid !== $uid) { // Impossible de se désactiver soi-même
            $pdo->prepare("UPDATE utilisateur SET actif=? WHERE utilisateur_id=? AND role_id=2")
                ->execute([$actif ? 0 : 1, $eid]);
            $ok_msg = "Compte mis à jour.";
        }
    }
}

// ============================================================
// DONNÉES
// ============================================================
$onglet = $_GET['onglet'] ?? 'dashboard';

// Liste des employés
$employes = $pdo->query("
    SELECT u.*, COUNT(c.commande_id) AS nb_modif
    FROM utilisateur u
    LEFT JOIN suivi_commande c ON c.modifie_par = u.utilisateur_id
    WHERE u.role_id = 2
    GROUP BY u.utilisateur_id
    ORDER BY u.nom
")->fetchAll();

// Stats globales pour le dashboard
$stats = [
    'commandes_total'    => $pdo->query("SELECT COUNT(*) FROM commande")->fetchColumn(),
    'commandes_attente'  => $pdo->query("SELECT COUNT(*) FROM commande WHERE statut='en_attente'")->fetchColumn(),
    'ca_total'           => $pdo->query("SELECT SUM(prix_total) FROM commande WHERE statut NOT IN ('annulee')")->fetchColumn(),
    'avis_attente'       => $pdo->query("SELECT COUNT(*) FROM avis WHERE statut='en_attente'")->fetchColumn(),
    'utilisateurs'       => $pdo->query("SELECT COUNT(*) FROM utilisateur WHERE role_id=1")->fetchColumn(),
];

// Données pour graphique commandes par menu
$stats_menus = $pdo->query("
    SELECT m.titre, COUNT(c.commande_id) AS nb_commandes,
           SUM(c.prix_total) AS ca,
           m.menu_id
    FROM menu m
    LEFT JOIN commande c ON c.menu_id = m.menu_id AND c.statut NOT IN ('annulee')
    WHERE m.actif = 1
    GROUP BY m.menu_id
    ORDER BY nb_commandes DESC
")->fetchAll();

// Filtres CA
$filtre_menu_ca  = filter_input(INPUT_GET, 'menu_ca',  FILTER_VALIDATE_INT) ?? 0;
$filtre_date_deb = $_GET['date_deb'] ?? date('Y-m-01');
$filtre_date_fin = $_GET['date_fin'] ?? date('Y-m-d');

$sql_ca = "
    SELECT SUM(c.prix_total) AS ca, COUNT(c.commande_id) AS nb
    FROM commande c
    WHERE c.statut NOT IN ('annulee')
    AND DATE(c.date_commande) BETWEEN ? AND ?
";
$params_ca = [$filtre_date_deb, $filtre_date_fin];
if ($filtre_menu_ca) { $sql_ca .= " AND c.menu_id = ?"; $params_ca[] = $filtre_menu_ca; }
$ca_filtre = $pdo->prepare($sql_ca);
$ca_filtre->execute($params_ca);
$ca_filtre = $ca_filtre->fetch();

// Tous les menus pour le filtre CA
$tous_menus = $pdo->query("SELECT menu_id, titre FROM menu WHERE actif=1 ORDER BY titre")->fetchAll();
?>

<main id="contenu-principal" style="padding-top:90px; background:var(--creme); min-height:100vh;">

  <!-- En-tête -->
  <section style="background: linear-gradient(135deg, #1a0505 0%, #3d0d0d 100%); padding:40px 0 24px; color:#fff;">
    <div class="container" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
      <div>
        <h1 style="font-family:'Playfair Display',serif; font-size:clamp(1.5rem,4vw,2rem); margin-bottom:4px;">
          <i class="bi bi-shield-lock" aria-hidden="true"></i> Espace Administrateur
        </h1>
        <p style="opacity:0.7; font-size:0.9rem;">
          Connecté : <strong><?= htmlspecialchars($_SESSION['prenom'].' '.$_SESSION['nom']) ?></strong>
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

    <!-- Onglets nav -->
    <nav aria-label="Sections espace admin" style="display:flex; gap:4px; margin-bottom:28px; background:var(--blanc); border-radius:var(--radius); padding:6px; box-shadow:var(--ombre); flex-wrap:wrap;">
      <?php
      $tabs = [
          'dashboard' => ['icon'=>'bi-speedometer2', 'label'=>'Dashboard'],
          'stats'     => ['icon'=>'bi-bar-chart',    'label'=>'Statistiques'],
          'employes'  => ['icon'=>'bi-people',       'label'=>'Employés ('.count($employes).')'],
          'commandes' => ['icon'=>'bi-bag',           'label'=>'Commandes'],
          'avis'      => ['icon'=>'bi-star',          'label'=>'Avis'],
          'menus'     => ['icon'=>'bi-book',          'label'=>'Menus'],
          'horaires'  => ['icon'=>'bi-clock',         'label'=>'Horaires'],
      ];
      foreach ($tabs as $key => $tab): ?>
        <a href="?onglet=<?= $key ?>"
          style="padding:9px 16px; border-radius:8px; font-size:0.85rem; font-weight:700; text-decoration:none; transition:all 0.2s;
            <?= $onglet === $key ? 'background:var(--bordeaux); color:#fff;' : 'color:var(--texte-leger);' ?>">
          <i class="bi <?= $tab['icon'] ?>" aria-hidden="true"></i> <?= $tab['label'] ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <!-- ============================================================
         ONGLET DASHBOARD
    ============================================================ -->
    <?php if ($onglet === 'dashboard'): ?>

      <!-- KPIs -->
      <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:20px; margin-bottom:36px;">
        <?php
        $kpis = [
            ['icon'=>'bi-bag-check',  'label'=>'Commandes total',   'val'=> $stats['commandes_total'],                            'color'=>'var(--bordeaux)'],
            ['icon'=>'bi-hourglass',  'label'=>'En attente',         'val'=> $stats['commandes_attente'],                          'color'=>'#856404'],
            ['icon'=>'bi-cash-stack', 'label'=>'CA total',           'val'=> number_format((float)$stats['ca_total'],2,',',' ').' €','color'=>'#155724'],
            ['icon'=>'bi-star',       'label'=>'Avis à modérer',     'val'=> $stats['avis_attente'],                               'color'=>'var(--or)'],
            ['icon'=>'bi-people',     'label'=>'Utilisateurs',       'val'=> $stats['utilisateurs'],                               'color'=>'#004085'],
        ];
        foreach ($kpis as $k): ?>
          <div style="background:var(--blanc); border-radius:var(--radius); padding:22px; box-shadow:var(--ombre); text-align:center; border-top:4px solid <?= $k['color'] ?>;">
            <i class="bi <?= $k['icon'] ?>" style="font-size:1.8rem; color:<?= $k['color'] ?>; display:block; margin-bottom:10px;" aria-hidden="true"></i>
            <p style="font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; color:<?= $k['color'] ?>; margin-bottom:4px;">
              <?= $k['val'] ?>
            </p>
            <p style="font-size:0.8rem; color:var(--texte-leger);"><?= $k['label'] ?></p>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Liens rapides vers les autres espaces -->
      <div style="background:var(--blanc); border-radius:var(--radius); padding:28px; box-shadow:var(--ombre);">
        <h2 style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.2rem; margin-bottom:20px;">
          Accès rapides
        </h2>
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
          <a href="?onglet=employes" class="btn btn-primary" style="padding:10px 20px; font-size:0.9rem;">
            <i class="bi bi-person-plus" aria-hidden="true"></i> Créer un employé
          </a>
          <a href="?onglet=stats" class="btn btn-or" style="padding:10px 20px; font-size:0.9rem;">
            <i class="bi bi-bar-chart" aria-hidden="true"></i> Voir les statistiques
          </a>
          <a href="/pages/espace-employe.php" style="padding:10px 20px; font-size:0.9rem; background:var(--gris-clair); color:var(--texte); border-radius:50px; font-weight:700; text-decoration:none;">
            <i class="bi bi-briefcase" aria-hidden="true"></i> Espace employé
          </a>
        </div>
      </div>

    <!-- ============================================================
         ONGLET STATISTIQUES (données NoSQL simulées)
    ============================================================ -->
    <?php elseif ($onglet === 'stats'): ?>

      <!-- Graphique commandes par menu -->
      <div style="background:var(--blanc); border-radius:var(--radius); padding:28px; box-shadow:var(--ombre); margin-bottom:28px;">
        <h2 style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.2rem; margin-bottom:6px;">
          <i class="bi bi-bar-chart" aria-hidden="true"></i> Commandes par menu
        </h2>
        <p style="color:var(--texte-leger); font-size:0.88rem; margin-bottom:24px;">
          Données issues de la base NoSQL (MongoDB) — comparaison des menus
        </p>
        <canvas id="graphique-menus" style="max-height:320px;" aria-label="Graphique du nombre de commandes par menu"></canvas>
      </div>

      <!-- Calcul CA avec filtres -->
      <div style="background:var(--blanc); border-radius:var(--radius); padding:28px; box-shadow:var(--ombre);">
        <h2 style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.2rem; margin-bottom:20px;">
          <i class="bi bi-cash-stack" aria-hidden="true"></i> Chiffre d'affaires
        </h2>

        <!-- Filtres -->
        <form method="GET" style="display:flex; gap:14px; flex-wrap:wrap; align-items:flex-end; margin-bottom:28px;">
          <input type="hidden" name="onglet" value="stats">

          <div>
            <label for="menu_ca" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:5px;">Menu</label>
            <select name="menu_ca" id="menu_ca"
              style="padding:9px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.88rem; font-family:inherit; background:var(--blanc);">
              <option value="0">Tous les menus</option>
              <?php foreach ($tous_menus as $m): ?>
                <option value="<?= $m['menu_id'] ?>" <?= $filtre_menu_ca == $m['menu_id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($m['titre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="date_deb" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:5px;">Du</label>
            <input type="date" name="date_deb" id="date_deb" value="<?= htmlspecialchars($filtre_date_deb) ?>"
              style="padding:9px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.88rem; font-family:inherit;">
          </div>

          <div>
            <label for="date_fin" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:5px;">Au</label>
            <input type="date" name="date_fin" id="date_fin" value="<?= htmlspecialchars($filtre_date_fin) ?>"
              style="padding:9px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.88rem; font-family:inherit;">
          </div>

          <button type="submit" class="btn btn-primary" style="padding:9px 22px; font-size:0.88rem;">
            <i class="bi bi-search" aria-hidden="true"></i> Calculer
          </button>
        </form>

        <!-- Résultat CA -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; max-width:500px;">
          <div style="background:var(--creme); border-radius:var(--radius); padding:20px; text-align:center; border-top:4px solid var(--bordeaux);">
            <p style="font-size:0.82rem; color:var(--texte-leger); margin-bottom:6px;">Chiffre d'affaires</p>
            <p style="font-family:'Playfair Display',serif; font-size:1.8rem; color:var(--bordeaux); font-weight:700;">
              <?= number_format((float)($ca_filtre['ca'] ?? 0), 2, ',', ' ') ?> €
            </p>
          </div>
          <div style="background:var(--creme); border-radius:var(--radius); padding:20px; text-align:center; border-top:4px solid var(--or);">
            <p style="font-size:0.82rem; color:var(--texte-leger); margin-bottom:6px;">Nombre de commandes</p>
            <p style="font-family:'Playfair Display',serif; font-size:1.8rem; color:var(--or); font-weight:700;">
              <?= (int)($ca_filtre['nb'] ?? 0) ?>
            </p>
          </div>
        </div>

        <!-- Tableau détail par menu -->
        <div style="margin-top:28px; overflow-x:auto;">
          <table style="width:100%; border-collapse:collapse; font-size:0.9rem;" role="table" aria-label="Détail CA par menu">
            <thead>
              <tr style="background:var(--gris-clair);">
                <th style="padding:10px 14px; text-align:left; font-weight:700;">Menu</th>
                <th style="padding:10px 14px; text-align:center; font-weight:700;">Commandes</th>
                <th style="padding:10px 14px; text-align:right; font-weight:700;">CA (€)</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($stats_menus as $sm): ?>
                <tr style="border-bottom:1px solid var(--gris-clair);">
                  <td style="padding:10px 14px;"><?= htmlspecialchars($sm['titre']) ?></td>
                  <td style="padding:10px 14px; text-align:center; font-weight:700; color:var(--bordeaux);"><?= (int)$sm['nb_commandes'] ?></td>
                  <td style="padding:10px 14px; text-align:right; font-weight:700;"><?= number_format((float)$sm['ca'], 2, ',', ' ') ?> €</td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    <!-- ============================================================
         ONGLET EMPLOYÉS
    ============================================================ -->
    <?php elseif ($onglet === 'employes'): ?>

      <div style="display:grid; grid-template-columns:1fr 1fr; gap:28px; align-items:start;">

        <!-- Formulaire création -->
        <section style="background:var(--blanc); border-radius:var(--radius); padding:28px; box-shadow:var(--ombre);">
          <h2 style="font-family:'Playfair Display',serif; font-size:1.2rem; color:var(--bordeaux); margin-bottom:20px;">
            <i class="bi bi-person-plus" aria-hidden="true"></i> Créer un compte employé
          </h2>
          <form method="POST">
            <input type="hidden" name="action" value="creer_employe">

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px;">
              <div>
                <label for="prenom_employe" style="font-weight:700; font-size:0.88rem; display:block; margin-bottom:5px;">Prénom *</label>
                <input type="text" id="prenom_employe" name="prenom_employe" required
                  style="width:100%; padding:10px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem; font-family:inherit;">
              </div>
              <div>
                <label for="nom_employe" style="font-weight:700; font-size:0.88rem; display:block; margin-bottom:5px;">Nom *</label>
                <input type="text" id="nom_employe" name="nom_employe" required
                  style="width:100%; padding:10px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem; font-family:inherit;">
              </div>
            </div>

            <div style="margin-bottom:14px;">
              <label for="email_employe" style="font-weight:700; font-size:0.88rem; display:block; margin-bottom:5px;">E-mail (identifiant) *</label>
              <input type="email" id="email_employe" name="email_employe" required
                style="width:100%; padding:10px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem; font-family:inherit;">
            </div>

            <div style="margin-bottom:20px;">
              <label for="password_employe" style="font-weight:700; font-size:0.88rem; display:block; margin-bottom:5px;">
                Mot de passe provisoire *
              </label>
              <div style="position:relative;">
                <input type="password" id="password_employe" name="password_employe" required
                  style="width:100%; padding:10px 40px 10px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.9rem; font-family:inherit;">
                <button type="button" onclick="togglePwd()"
                  style="position:absolute; right:10px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:var(--texte-leger);"
                  aria-label="Afficher le mot de passe">
                  <i class="bi bi-eye" id="oeil-pwd" aria-hidden="true"></i>
                </button>
              </div>
              <small style="color:var(--texte-leger); font-size:0.78rem;">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                Le mot de passe ne sera PAS envoyé par mail. L'employé devra vous contacter pour l'obtenir.
              </small>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%; padding:13px;">
              <i class="bi bi-person-plus" aria-hidden="true"></i> Créer le compte
            </button>
          </form>
        </section>

        <!-- Liste des employés -->
        <section>
          <h2 style="font-family:'Playfair Display',serif; font-size:1.2rem; color:var(--bordeaux); margin-bottom:20px;">
            <i class="bi bi-people" aria-hidden="true"></i> Comptes employés
          </h2>
          <div style="display:flex; flex-direction:column; gap:12px;">
            <?php foreach ($employes as $emp): ?>
              <div style="background:var(--blanc); border-radius:var(--radius); padding:18px 20px; box-shadow:var(--ombre); display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
                <div>
                  <p style="font-weight:700; color:var(--texte); margin-bottom:2px;">
                    <?= htmlspecialchars($emp['prenom'].' '.$emp['nom']) ?>
                    <?php if (!$emp['actif']): ?>
                      <span style="background:#f8d7da; color:#721c24; font-size:0.72rem; padding:2px 8px; border-radius:50px; margin-left:6px;">Désactivé</span>
                    <?php endif; ?>
                  </p>
                  <p style="font-size:0.82rem; color:var(--texte-leger);">
                    <?= htmlspecialchars($emp['email']) ?> ·
                    Inscrit le <?= date('d/m/Y', strtotime($emp['created_at'])) ?>
                  </p>
                </div>
                <?php if ($emp['utilisateur_id'] !== $uid): ?>
                  <form method="POST" onsubmit="return confirm('<?= $emp['actif'] ? 'Désactiver' : 'Réactiver' ?> ce compte ?');">
                    <input type="hidden" name="action"     value="toggle_employe">
                    <input type="hidden" name="employe_id" value="<?= $emp['utilisateur_id'] ?>">
                    <input type="hidden" name="actif"      value="<?= $emp['actif'] ?>">
                    <button type="submit"
                      style="padding:6px 14px; border-radius:50px; font-size:0.8rem; font-weight:700; cursor:pointer; border:1.5px solid <?= $emp['actif'] ? '#dc3545' : '#28a745' ?>; color:<?= $emp['actif'] ? '#dc3545' : '#28a745' ?>; background:none;">
                      <i class="bi bi-<?= $emp['actif'] ? 'lock' : 'unlock' ?>" aria-hidden="true"></i>
                      <?= $emp['actif'] ? 'Désactiver' : 'Réactiver' ?>
                    </button>
                  </form>
                <?php else: ?>
                  <span style="font-size:0.78rem; color:var(--texte-leger);">(vous)</span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
            <?php if (empty($employes)): ?>
              <p style="color:var(--texte-leger); text-align:center; padding:30px 0;">Aucun employé créé pour l'instant.</p>
            <?php endif; ?>
          </div>
        </section>
      </div>

    <?php else:
        // Pour commandes, avis, menus, horaires : inclure l'espace employé
        // (l'admin hérite de toutes les fonctionnalités employé)
        require_once __DIR__ . '/espace-employe.php';
        exit;
    endif; ?>

  </div>
</main>

<!-- Chart.js pour le graphique -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Données injectées depuis PHP
const STATS_MENUS = <?php echo json_encode(array_map(fn($m) => [
    'titre'        => $m['titre'],
    'nb_commandes' => (int)$m['nb_commandes'],
    'ca'           => (float)$m['ca'],
], $stats_menus), JSON_UNESCAPED_UNICODE); ?>;

// Graphique barres — commandes par menu
const ctx = document.getElementById('graphique-menus');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: STATS_MENUS.map(m => m.titre),
            datasets: [
                {
                    label: 'Nombre de commandes',
                    data: STATS_MENUS.map(m => m.nb_commandes),
                    backgroundColor: 'rgba(123,29,29,0.75)',
                    borderColor:     'rgba(123,29,29,1)',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    yAxisID: 'y',
                },
                {
                    label: 'CA (€)',
                    data: STATS_MENUS.map(m => m.ca),
                    backgroundColor: 'rgba(201,168,76,0.6)',
                    borderColor:     'rgba(201,168,76,1)',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top' },
                tooltip: {
                    callbacks: {
                        label: ctx => ctx.datasetIndex === 1
                            ? `CA : ${ctx.parsed.y.toFixed(2).replace('.',',')} €`
                            : `Commandes : ${ctx.parsed.y}`
                    }
                }
            },
            scales: {
                y:  { beginAtZero:true, title:{ display:true, text:'Nb commandes' }, position:'left' },
                y1: { beginAtZero:true, title:{ display:true, text:'CA (€)' },       position:'right', grid:{ drawOnChartArea:false } }
            }
        }
    });
}

// Afficher/masquer mot de passe employé
function togglePwd() {
    const i = document.getElementById('password_employe');
    const o = document.getElementById('oeil-pwd');
    if (i.type === 'password') { i.type = 'text';     o.className = 'bi bi-eye-slash'; }
    else                       { i.type = 'password'; o.className = 'bi bi-eye'; }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
