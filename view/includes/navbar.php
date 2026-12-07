<?php
// $currentPage (défini par le contrôleur) sert à repérer le lien actif ; $utilisateur = null si visiteur
$currentPage = $currentPage ?? '';
$estAdmin = !empty($utilisateur) && array_filter($utilisateur['roles'], function ($r) { return stripos($r, 'admin') !== false; });
?>
<!-- Navbar Start -->
<header class="navbar">
  <a class="logo" href="view/index.html">Uni<span>Ride</span></a>
  <input type="checkbox" id="menu-toggle">
  <label for="menu-toggle" class="burger">☰</label>
  <nav>
    <a href="view/index.html">Accueil</a>
    <!-- <a href="index.php?page=trips" class="<?= navActive('trips', $currentPage) ?>">Trajets</a> -->
   



  <a href="index.php?page=trips" class="<?= navActive('trips', $currentPage) ?>">
    Trajets
</a>

<?php if (!empty($utilisateur)): ?>
    <a href="index.php?page=recommandations"
       class="<?= navActive('recommandations', $currentPage) ?>">
        Recommandations
    </a>
<?php endif; ?>






    <?php if (!empty($utilisateur)): ?>
      <a href="view/profil.html">Mon profil</a>
      <a href="index.php?page=mes-trajets">Mes trajets</a>
      <a href="index.php?page=publier-trajet">Publier</a>
      <?php if ($estAdmin): ?><a href="view/admin-dashboard.html">Administration</a><a href="index.php?page=gestion-trajets">Gestion trajets</a><?php endif; ?>
      <a href="index.php?page=deconnexion" class="btn btn-outline">Déconnexion</a>
    <?php else: ?>
      <a href="view/connexion.html">Connexion</a>
      <a href="view/inscription.html" class="btn">S’inscrire</a>
    <?php endif; ?>
  </nav>
</header>
<!-- Navbar End -->
