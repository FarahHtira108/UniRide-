<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Offres & Fidélité | UniRide</title>
<link rel="stylesheet" href="views/css/front.css">
</head>
<body>

<!-- ========== NAVBAR ========== -->
<nav>
  <div class="nav-in">
    <a href="#" class="logo">Uni<span>Ride</span></a>
    <div class="links">
      <a href="#">Accueil</a>
      <a href="#" class="active">Offres &amp; Fidélité</a>
      <a href="#">Mon profil</a>
      <a href="#" class="cta">Déconnexion</a>
    </div>
  </div>
</nav>

<!-- ========== EN-TÊTE ========== -->
<section class="page-head">
  <div class="page-head-in">
    <h1>Offres &amp; <span>Fidélité</span></h1>
    <p>Profitez de réductions et gagnez des points à chaque trajet.</p>
  </div>
</section>

<!-- ========== CONTENU ========== -->
<main class="wrap">
  <div class="two">

    <!-- Colonne offres -->
    <div>
      <h2>Mes offres</h2>

      <form class="redeem" method="post" action="index.php?action=appliquer_code">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="text" name="code" id="code" placeholder="Entrez un code de réduction" required>
        <button class="btn" type="submit">Appliquer</button>
      </form>
      <?php if ($flash): ?>
        <div class="msg <?= $flash['ok'] ? 'ok' : 'ko' ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <div class="offers">
        <?php foreach ($offres as $o): ?>
          <?php
            $st   = $o->getStatutAffiche();
            $date = date('d/m/Y', strtotime($o->getDateExpiration()));
            $texte = $st === 'EXPIRE' ? 'Expirée le ' . $date
                   : ($st === 'EPUISE' ? 'Offre épuisée' : "Valable jusqu'au " . $date);
          ?>
          <div class="offer <?= $st !== 'ACTIF' ? 'expired' : '' ?>">
            <div class="pct">-<?= e($o->getPourcentage()) ?>%</div>
            <div class="info">
              <h3><?= e($o->getDescription()) ?></h3>
              <p><?= e($texte) ?></p>
              <span class="code"><?= e($o->getCode()) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Colonne points -->
    <div>
      <h2>Mes points</h2>
      <?php $niveau = $compte->getNiveau(); ?>
      <div class="points-card">
        <small>Solde actuel</small>
        <div class="big"><?= e($compte->getPoints()) ?></div>
        <span class="level <?= ['BRONZE' => 'bronze', 'ARGENT' => 'silver', 'OR' => 'gold'][$niveau] ?>">NIVEAU <?= e($niveau) ?></span>
        <div class="progress"><i style="width:<?= e($compte->getProgression()) ?>%"></i></div>
        <div class="next">
          <?php if ($compte->getProchainNiveau() === ''): ?>
            Vous avez atteint le niveau maximum
          <?php else: ?>
            Encore <?= e($compte->getPointsRestants()) ?> points pour atteindre le niveau <?= e(ucfirst(strtolower($compte->getProchainNiveau()))) ?>
          <?php endif; ?>
        </div>
        <div class="levels">
          <div><b>Bronze</b>0 - 99</div>
          <div><b>Argent</b>100 - 299</div>
          <div><b>Or</b>300+</div>
        </div>
      </div>

      <ul class="history">
        <?php foreach ($historique as $h): ?>
          <li>
            <span><?= e($h->getLibelle()) ?></span>
            <span class="<?= $h->getPoints() > 0 ? 'plus' : 'minus' ?>"><?= $h->getPoints() > 0 ? '+' : '' ?><?= e($h->getPoints()) ?> pts</span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

  </div>
</main>

<!-- ========== FOOTER ========== -->
<footer>
  <div class="foot-in">
    <span><b>UniRide</b> - Covoiturage universitaire</span>
    <span>&copy; 2026 Tous droits réservés</span>
  </div>
</footer>

<script src="views/js/validation.js"></script>
</body>
</html>
