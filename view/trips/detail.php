<div class="page-large">
  <div class="trip-entete"><div><h1><?= e($trip['lieuDepart']) ?> → <?= e($trip['lieuArrivee']) ?></h1><p class="sous-titre-gauche">Détails du trajet UniRide</p></div><a class="btn btn-gris" href="index.php?page=trips">Retour aux trajets</a></div>
  <div class="form-carte"><div class="trip-infos">
    <div><small>Date de départ</small><b><?= e(date('d/m/Y',strtotime($trip['dateDepart']))) ?></b></div>
    <div><small>Date d’arrivée</small><b><?= e(date('d/m/Y',strtotime($trip['dateArrivee']))) ?></b></div>
    <div><small>Prix par place</small><b><?= e(prixFr($trip['prix'])) ?></b></div>
    <div><small>Places disponibles</small><b><?= (int)$trip['nbPlacesDisponibles'] ?></b></div>
    <div><small>Conducteur</small><b><?= e($trip['prenom'].' '.$trip['nom']) ?></b></div>
    <div><small>Véhicule</small><b><?= e($trip['marque'].' '.$trip['modele'].' · '.$trip['couleur']) ?></b></div>
    <div><small>Type du véhicule</small><b><?= e($trip['typeVehicule']) ?></b></div>
    <div><small>Statut</small><b><?= e($trip['statut']) ?></b></div>
  </div>
  <h3 class="trip-sous-titre">Description</h3><p><?= e($trip['description'] ?: 'Aucune description.') ?></p>
  <?php if ($arrets): ?><h3 class="trip-sous-titre">Arrêts intermédiaires</h3><ol><?php foreach ($arrets as $a): ?><li><?= e($a['lieuStop']) ?> — <?= e(substr($a['heurePassage'],0,5)) ?></li><?php endforeach; ?></ol><?php endif; ?>
  <?php if ($peutGerer): ?><div class="actions-ligne" style="margin-top:20px"><a class="btn btn-gris" href="index.php?page=modifier-trajet&id=<?= (int)$trip['idTrip'] ?>">Modifier</a><a class="btn btn-gris" href="index.php?page=mes-trajets">Mes trajets</a></div><?php endif; ?>
  </div>
</div>
