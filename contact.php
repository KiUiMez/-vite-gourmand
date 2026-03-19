<?php
$titre_page = "Contact";
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/db.php';

$errors  = [];
$succes  = false;
$donnees = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre       = trim($_POST['titre']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $email       = trim($_POST['email']       ?? '');
    $donnees     = compact('titre', 'description', 'email');

    if (empty($titre))                                    $errors[] = "Le titre est obligatoire.";
    if (empty($description))                              $errors[] = "La description est obligatoire.";
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL))
                                                          $errors[] = "L'adresse e-mail est invalide.";

    if (empty($errors)) {
        $pdo = getDB();
        $pdo->prepare("INSERT INTO contact (titre, description, email) VALUES (?, ?, ?)")
            ->execute([$titre, $description, $email]);

        // TODO : PHPMailer — envoyer le message à l'entreprise
        // envoyerMailContact('contact@vite-gourmand.fr', $titre, $description, $email);

        $succes  = true;
        $donnees = [];
    }
}
?>

<main id="contenu-principal" style="padding-top:90px; background:var(--creme); min-height:100vh;">

  <!-- En-tête -->
  <section style="background:var(--bordeaux); padding:60px 0 40px; text-align:center; color:#fff;">
    <div class="container">
      <span class="hero-badge" style="background:rgba(255,255,255,0.15); color:#fff;">Nous écrire</span>
      <h1 style="font-family:'Playfair Display',serif; font-size:clamp(2rem,5vw,3rem); margin:16px 0 12px;">
        Contactez-nous
      </h1>
      <p style="opacity:0.85; max-width:520px; margin:0 auto; font-size:1.05rem;">
        Une question, un projet ? Notre équipe vous répond sous 24h.
      </p>
    </div>
  </section>

  <div class="container" style="padding:60px 20px 80px;">
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:50px; align-items:start; max-width:960px; margin:0 auto;">

      <!-- ===== FORMULAIRE ===== -->
      <div>
        <?php if ($succes): ?>
          <div role="status" style="background:#d4edda; border:1px solid #c3e6cb; color:#155724; border-radius:var(--radius); padding:28px; text-align:center;">
            <i class="bi bi-check-circle-fill" style="font-size:2.2rem; display:block; margin-bottom:12px;" aria-hidden="true"></i>
            <strong>Message envoyé !</strong><br><br>
            Merci pour votre message. Notre équipe vous répondra dans les plus brefs délais à l'adresse indiquée.
            <br><br>
            <a href="/index.php" class="btn btn-primary" style="margin-top:8px;">Retour à l'accueil</a>
          </div>

        <?php else: ?>

          <?php if (!empty($errors)): ?>
            <div role="alert" aria-live="assertive"
              style="background:#f8d7da; border:1px solid #f5c6cb; color:#721c24; border-radius:var(--radius); padding:16px; margin-bottom:24px;">
              <strong><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Erreur(s) :</strong>
              <ul style="margin:8px 0 0 20px;">
                <?php foreach ($errors as $e): ?>
                  <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <div style="background:var(--blanc); border-radius:var(--radius); padding:36px; box-shadow:var(--ombre);">
            <h2 style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.3rem; margin-bottom:24px;">
              Envoyer un message
            </h2>

            <form method="POST" novalidate>

              <div style="margin-bottom:18px;">
                <label for="titre" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
                  Titre / Sujet <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
                </label>
                <input type="text" id="titre" name="titre" required
                  value="<?= htmlspecialchars($donnees['titre'] ?? '') ?>"
                  placeholder="Ex : Demande de devis pour un mariage"
                  style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit;"
                  aria-required="true">
              </div>

              <div style="margin-bottom:18px;">
                <label for="description" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
                  Votre message <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
                </label>
                <textarea id="description" name="description" required rows="6"
                  placeholder="Décrivez votre demande, votre projet, vos questions..."
                  style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit; resize:vertical; line-height:1.7;"
                  aria-required="true"><?= htmlspecialchars($donnees['description'] ?? '') ?></textarea>
              </div>

              <div style="margin-bottom:28px;">
                <label for="email" style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:6px;">
                  Votre adresse e-mail <span aria-hidden="true" style="color:var(--bordeaux);">*</span>
                </label>
                <input type="email" id="email" name="email" required
                  value="<?= htmlspecialchars($donnees['email'] ?? (isset($_SESSION['email']) ? $_SESSION['email'] : '')) ?>"
                  placeholder="votre@email.fr"
                  style="width:100%; padding:12px 14px; border:1.5px solid #ddd; border-radius:8px; font-size:0.95rem; font-family:inherit;"
                  aria-required="true" aria-describedby="email-contact-aide">
                <small id="email-contact-aide" style="color:var(--texte-leger);">
                  Nous utiliserons cette adresse pour vous répondre.
                </small>
              </div>

              <button type="submit" class="btn btn-primary" style="width:100%; font-size:1.05rem; padding:14px;">
                <i class="bi bi-send" aria-hidden="true"></i> Envoyer le message
              </button>

            </form>
          </div>
        <?php endif; ?>
      </div>

      <!-- ===== INFORMATIONS CONTACT ===== -->
      <aside aria-label="Informations de contact">

        <div style="background:var(--blanc); border-radius:var(--radius); padding:32px; box-shadow:var(--ombre); margin-bottom:24px;">
          <h2 style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.2rem; margin-bottom:20px;">
            Nos coordonnées
          </h2>
          <address style="font-style:normal; display:flex; flex-direction:column; gap:16px;">
            <div style="display:flex; gap:14px; align-items:flex-start;">
              <i class="bi bi-geo-alt-fill" style="color:var(--or); font-size:1.2rem; margin-top:2px;" aria-hidden="true"></i>
              <div>
                <p style="font-weight:700; margin-bottom:2px;">Adresse</p>
                <p style="color:var(--texte-leger); font-size:0.9rem;">Bordeaux, Gironde (33)<br>France</p>
              </div>
            </div>
            <div style="display:flex; gap:14px; align-items:flex-start;">
              <i class="bi bi-telephone-fill" style="color:var(--or); font-size:1.2rem; margin-top:2px;" aria-hidden="true"></i>
              <div>
                <p style="font-weight:700; margin-bottom:2px;">Téléphone</p>
                <a href="tel:+33500000000" style="color:var(--bordeaux); font-size:0.9rem;">05 00 00 00 00</a>
              </div>
            </div>
            <div style="display:flex; gap:14px; align-items:flex-start;">
              <i class="bi bi-envelope-fill" style="color:var(--or); font-size:1.2rem; margin-top:2px;" aria-hidden="true"></i>
              <div>
                <p style="font-weight:700; margin-bottom:2px;">E-mail</p>
                <a href="mailto:contact@vite-gourmand.fr" style="color:var(--bordeaux); font-size:0.9rem;">contact@vite-gourmand.fr</a>
              </div>
            </div>
          </address>
        </div>

        <!-- Horaires -->
        <div style="background:var(--blanc); border-radius:var(--radius); padding:32px; box-shadow:var(--ombre);">
          <h2 style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.2rem; margin-bottom:16px;">
            <i class="bi bi-clock" aria-hidden="true"></i> Nos horaires
          </h2>
          <?php
          $pdo      = getDB();
          $horaires = $pdo->query("SELECT * FROM horaire ORDER BY horaire_id")->fetchAll();
          ?>
          <ul style="list-style:none;" aria-label="Horaires d'ouverture">
            <?php foreach ($horaires as $h): ?>
              <li style="display:flex; justify-content:space-between; padding:7px 0; border-bottom:1px solid var(--gris-clair); font-size:0.88rem;">
                <span style="font-weight:700;"><?= htmlspecialchars($h['jour']) ?></span>
                <span style="color:<?= $h['ferme'] ? '#721c24' : 'var(--texte-leger)' ?>;">
                  <?= $h['ferme'] ? 'Fermé' : htmlspecialchars($h['heure_ouverture']).' – '.htmlspecialchars($h['heure_fermeture']) ?>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

      </aside>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
