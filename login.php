<?php
$titre_page = "Connexion";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';

// Rediriger si déjà connecté
if (isset($_SESSION['user_id'])) {
    header('Location: /pages/espace-utilisateur.php');
    exit;
}

$erreur  = '';
$email_v = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';
    $email_v  = htmlspecialchars($email);

    if (empty($email) || empty($password)) {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("
            SELECT u.utilisateur_id, u.email, u.password, u.prenom, u.nom, u.actif, r.libelle AS role
            FROM utilisateur u
            JOIN role r ON u.role_id = r.role_id
            WHERE u.email = ?
            LIMIT 1
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            // Message volontairement vague pour la sécurité
            $erreur = "Identifiants incorrects. Veuillez réessayer.";
        } elseif (!$user['actif']) {
            $erreur = "Ce compte a été désactivé. Veuillez contacter l'équipe.";
        } else {
            // Connexion réussie — régénérer l'ID de session (sécurité)
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['utilisateur_id'];
            $_SESSION['prenom']  = $user['prenom'];
            $_SESSION['nom']     = $user['nom'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];

            // Redirection selon le rôle
            switch ($user['role']) {
                case 'admin':
                    header('Location: /pages/espace-admin.php');
                    break;
                case 'employe':
                    header('Location: /pages/espace-employe.php');
                    break;
                default:
                    // Redirection vers la page demandée avant connexion (si mémorisée)
                    $redirect = $_SESSION['redirect_apres_login'] ?? '/pages/espace-utilisateur.php';
                    unset($_SESSION['redirect_apres_login']);
                    header('Location: ' . $redirect);
            }
            exit;
        }
    }
}
?>

<main id="contenu-principal" style="padding-top: 100px; min-height: 80vh; background: var(--creme); display:flex; align-items:center;">
  <div class="container" style="max-width: 480px; padding: 50px 20px;">

    <!-- En-tête -->
    <div class="text-center" style="margin-bottom: 36px;">
      <div style="width:64px; height:64px; background:var(--bordeaux); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px;">
        <i class="bi bi-person" style="color:#fff; font-size:1.8rem;" aria-hidden="true"></i>
      </div>
      <h1 class="titre-section">Connexion</h1>
      <div class="separateur"></div>
      <p style="color: var(--texte-leger);">
        Pas encore de compte ?
        <a href="/pages/inscription.php" style="color:var(--bordeaux); font-weight:700;">S'inscrire</a>
      </p>
    </div>

    <!-- Erreur -->
    <?php if ($erreur): ?>
      <div role="alert" aria-live="assertive"
        style="background:#f8d7da; border:1px solid #f5c6cb; color:#721c24; border-radius:var(--radius); padding:16px; margin-bottom:24px; display:flex; gap:10px; align-items:center;">
        <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
        <?= htmlspecialchars($erreur) ?>
      </div>
    <?php endif; ?>

    <!-- Formulaire -->
    <div style="background:var(--blanc); border-radius:var(--radius); padding:36px; box-shadow:var(--ombre);">
      <form method="POST" action="/pages/login.php" novalidate>

        <!-- Email -->
        <div style="margin-bottom:20px;">
          <label for="email" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
            Adresse e-mail
          </label>
          <input
            type="email" id="email" name="email" required
            value="<?= $email_v ?>"
            autocomplete="email"
            style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
            aria-required="true"
          >
        </div>

        <!-- Mot de passe -->
        <div style="margin-bottom:10px;">
          <label for="password" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
            Mot de passe
          </label>
          <div style="position:relative;">
            <input
              type="password" id="password" name="password" required
              autocomplete="current-password"
              style="width:100%; padding:12px 46px 12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:1rem; font-family:inherit;"
              aria-required="true"
            >
            <button type="button" onclick="toggleMdp()"
              style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:var(--texte-leger);"
              aria-label="Afficher ou masquer le mot de passe">
              <i class="bi bi-eye" id="icone-oeil" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <!-- Mot de passe oublié -->
        <div style="text-align:right; margin-bottom:28px;">
          <a href="/pages/mot-de-passe-oublie.php"
            style="font-size:0.85rem; color:var(--bordeaux);">
            Mot de passe oublié ?
          </a>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%; font-size:1.05rem; padding:15px;">
          <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Se connecter
        </button>

      </form>
    </div>

  </div>
</main>

<script>
function toggleMdp() {
  const input = document.getElementById('password');
  const icone = document.getElementById('icone-oeil');
  const btn   = icone.closest('button');
  if (input.type === 'password') {
    input.type     = 'text';
    icone.className = 'bi bi-eye-slash';
    btn.setAttribute('aria-label', 'Masquer le mot de passe');
  } else {
    input.type     = 'password';
    icone.className = 'bi bi-eye';
    btn.setAttribute('aria-label', 'Afficher le mot de passe');
  }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
