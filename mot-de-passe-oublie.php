<?php
$titre_page = "Mot de passe oublié";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';

$message = '';
$type    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Veuillez saisir une adresse e-mail valide.";
        $type    = 'erreur';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT utilisateur_id FROM utilisateur WHERE email = ? AND actif = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Toujours afficher le même message (sécurité anti-énumération)
        $message = "Si cette adresse existe dans notre système, vous recevrez un e-mail avec un lien de réinitialisation.";
        $type    = 'succes';

        if ($user) {
            // Générer un token sécurisé
            $token     = bin2hex(random_bytes(32));
            $expires   = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Supprimer les anciens tokens pour cet email
            $pdo->prepare("DELETE FROM reset_password WHERE email = ?")->execute([$email]);

            // Insérer le nouveau token
            $pdo->prepare("INSERT INTO reset_password (email, token, expires_at) VALUES (?, ?, ?)")
                ->execute([$email, $token, $expires]);

            // TODO : envoyer le mail avec PHPMailer
            // $lien = "https://votre-domaine.fr/pages/reinitialiser-mdp.php?token=" . $token;
            // envoyerMailReinitialisation($email, $lien);
        }
    }
}
?>

<main id="contenu-principal" style="padding-top:100px; min-height:80vh; background:var(--creme); display:flex; align-items:center;">
  <div class="container" style="max-width:460px; padding:50px 20px;">

    <div class="text-center" style="margin-bottom:32px;">
      <div style="width:64px;height:64px;background:var(--or);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;">
        <i class="bi bi-key" style="color:#fff;font-size:1.8rem;" aria-hidden="true"></i>
      </div>
      <h1 class="titre-section">Mot de passe oublié</h1>
      <div class="separateur"></div>
      <p style="color:var(--texte-leger);">Saisissez votre e-mail et nous vous enverrons un lien de réinitialisation.</p>
    </div>

    <?php if ($message): ?>
      <div role="alert" style="background:<?= $type === 'succes' ? '#d4edda' : '#f8d7da' ?>;
        border:1px solid <?= $type === 'succes' ? '#c3e6cb' : '#f5c6cb' ?>;
        color:<?= $type === 'succes' ? '#155724' : '#721c24' ?>;
        border-radius:var(--radius); padding:16px; margin-bottom:24px; display:flex; gap:10px; align-items:center;">
        <i class="bi bi-<?= $type === 'succes' ? 'check-circle' : 'exclamation-circle' ?>-fill" aria-hidden="true"></i>
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <div style="background:var(--blanc);border-radius:var(--radius);padding:36px;box-shadow:var(--ombre);">
      <form method="POST" novalidate>
        <div style="margin-bottom:24px;">
          <label for="email" style="font-weight:700;font-size:0.9rem;display:block;margin-bottom:6px;">
            Adresse e-mail
          </label>
          <input type="email" id="email" name="email" required
            style="width:100%;padding:12px 14px;border:1.5px solid #ddd;border-radius:8px;font-size:1rem;font-family:inherit;"
            aria-required="true">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;font-size:1.05rem;padding:15px;">
          <i class="bi bi-envelope" aria-hidden="true"></i> Envoyer le lien
        </button>
      </form>

      <div style="text-align:center;margin-top:20px;">
        <a href="/pages/login.php" style="color:var(--bordeaux);font-size:0.9rem;">
          <i class="bi bi-arrow-left" aria-hidden="true"></i> Retour à la connexion
        </a>
      </div>
    </div>

  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
