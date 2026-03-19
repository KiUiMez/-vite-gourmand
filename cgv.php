<?php
$titre_page = "Conditions Générales de Vente";
require_once __DIR__ . '/../includes/header.php';
?>

<main id="contenu-principal" style="padding-top:90px; background:var(--creme); min-height:100vh;">

  <section style="background:var(--bordeaux); padding:50px 0 30px; text-align:center; color:#fff;">
    <div class="container">
      <h1 style="font-family:'Playfair Display',serif; font-size:2.2rem; margin-bottom:8px;">Conditions Générales de Vente</h1>
      <p style="opacity:0.8;">En vigueur à compter du 1er janvier 2025</p>
    </div>
  </section>

  <div class="container" style="max-width:800px; padding:60px 20px 80px;">
    <div style="background:var(--blanc); border-radius:var(--radius); padding:44px; box-shadow:var(--ombre); line-height:1.9; color:var(--texte);">

      <?php
      $articles = [
        ['id'=>'cgv-objet','num'=>'Article 1','titre'=>'Objet','contenu'=>'Les présentes Conditions Générales de Vente (CGV) régissent les relations contractuelles entre Vite &amp; Gourmand (ci-après "le Prestataire") et toute personne physique ou morale passant commande via le site vite-gourmand.fr (ci-après "le Client"). Toute commande implique l\'acceptation sans réserve des présentes CGV.'],
        ['id'=>'cgv-commandes','num'=>'Article 2','titre'=>'Commandes','contenu'=>'Les commandes sont passées exclusivement via le site internet. Une commande est considérée comme ferme et définitive après confirmation par e-mail de la part du Prestataire (statut "Acceptée"). Le Client s\'engage à respecter les délais minimum de commande indiqués sur chaque menu (généralement 48h à 7 jours selon le menu choisi).'],
        ['id'=>'cgv-prix','num'=>'Article 3','titre'=>'Prix et paiement','contenu'=>'Les prix sont indiqués en euros TTC. Une réduction de 10% est appliquée automatiquement pour toute commande dont le nombre de convives est supérieur ou égal au nombre minimum requis + 5 personnes. Des frais de livraison de 5€ (majorés de 0,59€ par kilomètre parcouru) sont facturés pour toute livraison en dehors de la ville de Bordeaux. Le Prestataire se réserve le droit de modifier ses tarifs à tout moment.'],
        ['id'=>'cgv-livraison','num'=>'Article 4','titre'=>'Livraison','contenu'=>'Le Prestataire s\'engage à livrer la commande à l\'adresse et à l\'heure indiquées lors de la commande. Tout retard de livraison ne saurait engager la responsabilité du Prestataire sauf en cas de faute avérée. Le Client doit s\'assurer d\'être présent ou d\'avoir mandaté une personne pour réceptionner la commande.'],
        ['id'=>'cgv-annulation','num'=>'Article 5','titre'=>'Annulation et modification','contenu'=>'Le Client peut annuler ou modifier sa commande tant que celle-ci n\'a pas été passée au statut "Acceptée" par l\'équipe. Passé ce statut, toute annulation ou modification nécessite un contact préalable avec le Prestataire par téléphone ou e-mail. En cas d\'annulation tardive (moins de 48h avant la prestation), des frais d\'annulation pourront être appliqués.'],
        ['id'=>'cgv-materiel','num'=>'Article 6','titre'=>'Prêt de matériel','contenu'=>'Dans le cadre de certaines prestations, du matériel (plats, couverts, équipements de service) peut être prêté au Client. Le Client s\'engage à restituer ce matériel dans un délai de <strong>10 jours ouvrés</strong> suivant la date de la prestation. En cas de non-restitution dans ce délai, des frais de <strong>600 euros</strong> seront facturés au Client. Pour restituer le matériel, le Client doit prendre contact avec le Prestataire.'],
        ['id'=>'cgv-responsabilite','num'=>'Article 7','titre'=>'Responsabilité','contenu'=>'Le Prestataire s\'engage à fournir des prestations de qualité dans le respect des normes d\'hygiène alimentaire en vigueur. Le Client est informé des allergènes présents dans chaque plat via la fiche détaillée des menus. Il appartient au Client de signaler toute allergie ou intolérance alimentaire avant la commande. Le Prestataire ne saurait être tenu responsable en cas d\'omission de la part du Client.'],
        ['id'=>'cgv-rgpd','num'=>'Article 8','titre'=>'Données personnelles','contenu'=>'Les données personnelles collectées lors de la commande sont utilisées exclusivement pour le traitement et le suivi de celle-ci. Conformément au RGPD, le Client dispose d\'un droit d\'accès, de rectification et de suppression de ses données. Pour toute demande : contact@vite-gourmand.fr.'],
        ['id'=>'cgv-litiges','num'=>'Article 9','titre'=>'Litiges','contenu'=>'En cas de litige, le Client s\'engage à contacter en priorité le Prestataire pour trouver une solution amiable. À défaut d\'accord, le litige sera soumis aux tribunaux compétents de Bordeaux.'],
      ];
      foreach ($articles as $a): ?>
        <section aria-labelledby="<?= $a['id'] ?>" style="margin-bottom:32px;">
          <h2 id="<?= $a['id'] ?>" style="font-family:'Playfair Display',serif; color:var(--bordeaux); font-size:1.2rem; margin-bottom:12px; padding-bottom:8px; border-bottom:2px solid var(--or);">
            <?= $a['num'] ?> — <?= $a['titre'] ?>
          </h2>
          <p style="color:var(--texte-leger);"><?= $a['contenu'] ?></p>
        </section>
      <?php endforeach; ?>

    </div>
  </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
