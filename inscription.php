<?php
$titre_page = "Créer un compte";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';

$erreurs = [];
$succes  = false;
$donnees = []; // Pour re-remplir le formulaire en cas d'erreur

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- Récupération et nettoyage des données ---
    $prenom      = trim($_POST['prenom']      ?? '');
    $nom         = trim($_POST['nom']         ?? '');
    $email       = trim($_POST['email']       ?? '');
    $telephone   = trim($_POST['telephone']   ?? '');
    $adresse     = trim($_POST['adresse']     ?? '');
    $ville       = trim($_POST['ville']       ?? '');
    $code_postal = trim($_POST['code_postal'] ?? '');
    $password    = $_POST['password']         ?? '';
    $password2   = $_POST['password2']        ?? '';
    $rgpd        = isset($_POST['rgpd']);

    $donnees = compact('prenom','nom','email','telephone','adresse','ville','code_postal');

    // --- Validation ---
    if (empty($prenom))      $erreurs[] = "Le prénom est obligatoire.";
    if (empty($nom))         $erreurs[] = "Le nom est obligatoire.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
                             $erreurs[] = "L'adresse e-mail est invalide.";
    if (empty($telephone))   $erreurs[] = "Le numéro de téléphone est obligatoire.";
    if (empty($adresse))     $erreurs[] = "L'adresse postale est obligatoire.";
    if (empty($ville))       $erreurs[] = "La ville est obligatoire.";
    if (empty($code_postal)) $erreurs[] = "Le code postal est obligatoire.";
    if (!$rgpd)              $erreurs[] = "Vous devez accepter la politique de confidentialité.";

    // Validation mot de passe (10 car. min, 1 maj, 1 min, 1 chiffre, 1 spécial)
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{10,}$/', $password)) {
        $erreurs[] = "Le mot de passe doit contenir au moins 10 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.";
    }
    if ($password !== $password2) {
        $erreurs[] = "Les mots de passe ne correspondent pas.";
    }

    // Vérifier que l'email n'existe pas déjà
    if (empty($erreurs)) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT utilisateur_id FROM utilisateur WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $erreurs[] = "Cette adresse e-mail est déjà utilisée.";
        }
    }

    // --- Création du compte ---
    if (empty($erreurs)) {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $pdo->prepare("
            INSERT INTO utilisateur
                (email, password, prenom, nom, telephone, adresse, ville, code_postal, role_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([$email, $hash, $prenom, $nom, $telephone, $adresse, $ville, $code_postal]);

        // TODO : envoyer l'email de bienvenue (PHPMailer)
        // envoyerMailBienvenue($email, $prenom);

        $succes = true;
    }
}
?>

<main id="contenu-principal" style="padding-top: 100px; min-height: 80vh; background: var(--creme);">
  <div class="container" style="max-width: 680px; padding: 50px 20px;">

    <!-- En-tête -->
    <div class="text-center" style="margin-bottom: 40px;">
      <span class="hero-badge">Rejoignez-nous</span>
      <h1 class="titre-section" style="margin-top: 14px;">Créer un compte</h1>
      <div class="separateur"></div>
      <p style="color: var(--texte-leger);">
        Déjà inscrit ? <a href="/pages/login.php" style="color: var(--bordeaux); font-weight:700;">Se connecter</a>
      </p>
    </div>

    <?php if ($succes): ?>
      <!-- Message de succès -->
      <div role="alert" style="background:#d4edda; border:1px solid #c3e6cb; color:#155724; border-radius: var(--radius); padding: 24px; text-align:center;">
        <i class="bi bi-check-circle-fill" style="font-size:2rem; display:block; margin-bottom:12px;" aria-hidden="true"></i>
        <strong>Compte créé avec succès !</strong><br>
        Bienvenue <?= htmlspecialchars($donnees['prenom'] ?? '') ?> ! Un e-mail de bienvenue vous a été envoyé.<br><br>
        <a href="/pages/login.php" class="btn btn-primary">Se connecter maintenant</a>
      </div>

    <?php else: ?>

      <!-- Affichage des erreurs -->
      <?php if (!empty($erreurs)): ?>
        <div role="alert" aria-live="assertive" style="background:#f8d7da; border:1px solid #f5c6cb; color:#721c24; border-radius: var(--radius); padding: 20px; margin-bottom: 28px;">
          <strong><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Veuillez corriger les erreurs suivantes :</strong>
          <ul style="margin: 10px 0 0 20px;">
            <?php foreach ($erreurs as $e): ?>
              <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <!-- Formulaire -->
      <form method="POST" action="/pages/inscription.php" novalidate
            style="background: var(--blanc); border-radius: var(--radius); padding: 40px; box-shadow: var(--ombre);">

        <!-- Nom / Prénom -->
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
          <div>
            <label for="prenom" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
              Prénom <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
            </label>
            <input
              type="text" id="prenom" name="prenom" required autocomplete="given-name"
              value="<?= htmlspecialchars($donnees['prenom'] ?? '') ?>"
              style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
              aria-required="true"
            >
          </div>
          <div>
            <label for="nom" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
              Nom <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
            </label>
            <input
              type="text" id="nom" name="nom" required autocomplete="family-name"
              value="<?= htmlspecialchars($donnees['nom'] ?? '') ?>"
              style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
              aria-required="true"
            >
          </div>
        </div>

        <!-- Email -->
        <div style="margin-bottom:20px;">
          <label for="email" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
            Adresse e-mail <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
          </label>
          <input
            type="email" id="email" name="email" required autocomplete="email"
            value="<?= htmlspecialchars($donnees['email'] ?? '') ?>"
            style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
            aria-required="true" aria-describedby="email-aide"
          >
          <small id="email-aide" style="color:var(--texte-leger);">Cet e-mail sera votre identifiant de connexion.</small>
        </div>

        <!-- Téléphone -->
        <div style="margin-bottom:20px;">
          <label for="telephone" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
            Numéro de téléphone <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
          </label>
          <input
            type="tel" id="telephone" name="telephone" required autocomplete="tel"
            value="<?= htmlspecialchars($donnees['telephone'] ?? '') ?>"
            style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
            aria-required="true"
          >
        </div>

        <!-- Adresse postale -->
        <div style="margin-bottom:20px;">
          <label for="adresse" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
            Adresse postale <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
          </label>
          <input
            type="text" id="adresse" name="adresse" required autocomplete="street-address"
            value="<?= htmlspecialchars($donnees['adresse'] ?? '') ?>"
            style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
            aria-required="true"
          >
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:28px;">
          <div>
            <label for="ville" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
              Ville <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
            </label>
            <input
              type="text" id="ville" name="ville" required autocomplete="address-level2"
              value="<?= htmlspecialchars($donnees['ville'] ?? '') ?>"
              style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
              aria-required="true"
            >
          </div>
          <div>
            <label for="code_postal" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
              Code postal <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
            </label>
            <input
              type="text" id="code_postal" name="code_postal" required autocomplete="postal-code"
              value="<?= htmlspecialchars($donnees['code_postal'] ?? '') ?>"
              style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
              aria-required="true"
            >
          </div>
        </div>

        <!-- Séparateur -->
        <hr style="border:none; border-top:1px solid var(--gris-clair); margin: 0 0 24px;">

        <!-- Mot de passe -->
        <div style="margin-bottom:20px;">
          <label for="password" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
            Mot de passe <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
          </label>
          <div style="position:relative;">
            <input
              type="password" id="password" name="password" required autocomplete="new-password"
              style="width:100%; padding:12px 46px 12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
              aria-required="true" aria-describedby="mdp-aide"
            >
            <button type="button" onclick="toggleMdp('password', this)"
              style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:var(--texte-leger);"
              aria-label="Afficher ou masquer le mot de passe">
              <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
          </div>
          <small id="mdp-aide" style="color:var(--texte-leger);">
            10 caractères minimum · 1 majuscule · 1 minuscule · 1 chiffre · 1 caractère spécial
          </small>
          <!-- Indicateur de force -->
          <div id="force-mdp" style="margin-top:8px; height:4px; border-radius:2px; background:#eee; overflow:hidden;">
            <div id="barre-force" style="height:100%; width:0; transition:width 0.3s, background 0.3s; border-radius:2px;"></div>
          </div>
          <small id="texte-force" aria-live="polite" style="color:var(--texte-leger);"></small>
        </div>

        <!-- Confirmation mot de passe -->
        <div style="margin-bottom:28px;">
          <label for="password2" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
            Confirmer le mot de passe <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
          </label>
          <div style="position:relative;">
            <input
              type="password" id="password2" name="password2" required autocomplete="new-password"
              style="width:100%; padding:12px 46px 12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
              aria-required="true"
            >
            <button type="button" onclick="toggleMdp('password2', this)"
              style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:var(--texte-leger);"
              aria-label="Afficher ou masquer la confirmation du mot de passe">
              <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <!-- RGPD -->
        <div style="margin-bottom:28px; display:flex; align-items:flex-start; gap:12px;">
          <input type="checkbox" id="rgpd" name="rgpd" required
            style="width:18px; height:18px; margin-top:3px; accent-color:var(--bordeaux);"
            aria-required="true">
          <label for="rgpd" style="font-size:0.9rem; color:var(--texte-leger);">
            J'ai lu et j'accepte la
            <a href="/pages/confidentialite.php" style="color:var(--bordeaux);" target="_blank">politique de confidentialité</a>
            et les
            <a href="/pages/cgv.php" style="color:var(--bordeaux);" target="_blank">conditions générales de vente</a>.
            <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
          </label>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; font-size:1.05rem; padding:15px;">
          <i class="bi bi-person-plus" aria-hidden="true"></i> Créer mon compte
        </button>

      </form>

    <?php endif; ?>

  </div>
</main>

<script>
// Afficher/masquer mot de passe
function toggleMdp(id, btn) {
  const input = document.getElementById(id);
  const icon  = btn.querySelector('i');
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'bi bi-eye-slash';
    btn.setAttribute('aria-label', 'Masquer le mot de passe');
  } else {
    input.type = 'password';
    icon.className = 'bi bi-eye';
    btn.setAttribute('aria-label', 'Afficher le mot de passe');
  }
}

// Indicateur de force du mot de passe
const inputMdp   = document.getElementById('password');
const barre      = document.getElementById('barre-force');
const textForce  = document.getElementById('texte-force');

inputMdp && inputMdp.addEventListener('input', () => {
  const v = inputMdp.value;
  let score = 0;
  if (v.length >= 10)           score++;
  if (/[A-Z]/.test(v))          score++;
  if (/[a-z]/.test(v))          score++;
  if (/\d/.test(v))              score++;
  if (/[\W_]/.test(v))          score++;

  const niveaux = [
    { pct: '20%', couleur: '#e74c3c', label: 'Très faible' },
    { pct: '40%', couleur: '#e67e22', label: 'Faible'      },
    { pct: '60%', couleur: '#f1c40f', label: 'Moyen'       },
    { pct: '80%', couleur: '#2ecc71', label: 'Fort'        },
    { pct: '100%',couleur: '#27ae60', label: 'Très fort'   },
  ];
  const n = niveaux[score - 1] || { pct: '0', couleur: '#eee', label: '' };
  barre.style.width      = n.pct;
  barre.style.background = n.couleur;
  textForce.textContent  = n.label;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
