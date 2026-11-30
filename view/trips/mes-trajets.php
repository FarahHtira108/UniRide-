<div class="page-large">
  <div class="trip-entete"><div><h1>Mes trajets</h1><p class="sous-titre-gauche">Consultez et gérez les trajets que vous avez publiés.</p></div><a class="btn" href="index.php?page=publier-trajet">＋ Publier un trajet</a></div>
  <?php if ($admin): ?><p><a href="index.php?page=gestion-trajets">Accéder à la gestion de tous les trajets (administrateur)</a></p><?php endif; ?>
  <p class="trip-compteur"><?= count($trips) ?> trajet(s)</p>
  <div class="trip-liste">
  <?php foreach ($trips as $t): ?><article class="trip-card"><div><div class="trip-route"><?= e($t['lieuDepart']) ?> → <?= e($t['lieuArrivee']) ?></div>
    <div class="trip-meta">📅 <?= e(date('d/m/Y',strtotime($t['dateDepart']))) ?> · 🚗 <?= e($t['marque'].' '.$t['modele']) ?> · 💺 <?= (int)$t['nbPlacesDisponibles'] ?> place(s) · Statut : <?= e($t['statut']) ?></div>
    <div class="trip-meta"><?= e($t['description']) ?></div></div><div class="trip-prix"><?= e(prixFr($t['prix'])) ?><small>par place</small></div>
    <div class="actions-ligne"><a class="btn btn-sm" href="index.php?page=detail-trajet&id=<?= (int)$t['idTrip'] ?>">Détails</a><a class="btn btn-sm btn-gris" href="index.php?page=modifier-trajet&id=<?= (int)$t['idTrip'] ?>">Modifier</a>
    <form method="post" action="index.php?page=supprimer-trajet" onsubmit="return confirm('Supprimer définitivement ce trajet ?')"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="idTrip" value="<?= (int)$t['idTrip'] ?>"><button class="btn btn-sm btn-danger" type="submit">Supprimer</button></form></div>
  </article><?php endforeach; ?>
  <?php if (!$trips): ?><div class="trip-vide">Vous n’avez pas encore publié de trajet.</div><?php endif; ?>
  </div>
</div>
