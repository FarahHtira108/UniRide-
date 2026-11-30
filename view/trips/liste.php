<div class="page-large">
  <div class="trip-entete"><div><h1>Trouver un trajet</h1><p class="sous-titre-gauche">Les trajets proposés par les étudiants conducteurs.</p></div>
    <?php if (!empty($utilisateur)): ?><a class="btn" href="index.php?page=publier-trajet">＋ Publier un trajet</a><?php endif; ?>
  </div>
  <form class="filtres" method="get" action="index.php">
    <input type="hidden" name="page" value="trips">
    <div class="field"><label>Départ</label><input type="text" name="depart" value="<?= e($f['depart']) ?>" placeholder="Ex : Tunis"></div>
    <div class="field"><label>Arrivée</label><input type="text" name="arrivee" value="<?= e($f['arrivee']) ?>" placeholder="Ex : ESPRIT"></div>
    <div class="field"><label>Date</label><input type="date" name="date" value="<?= e($f['date']) ?>"></div>
    <div class="field"><label>Prix max (DT)</label><input type="number" name="prixMax" min="0" step="0.5" value="<?= e($f['prixMax']) ?>"></div>
    <div class="field"><button class="btn btn-block" type="submit" style="margin-top:0">Rechercher</button></div>
  </form>
  <?php if ($erreur): ?><div class="alert alert-erreur"><?= e($erreur) ?></div><?php endif; ?>
  <p class="trip-compteur"><?= count($trips) ?> trajet(s) trouvé(s)</p>
  <div class="trip-liste">
    <?php foreach ($trips as $t): ?>
      <article class="trip-card"><div><div class="trip-route"><?= e($t['lieuDepart']) ?> → <?= e($t['lieuArrivee']) ?></div>
        <div class="trip-meta">📅 <?= e(date('d/m/Y', strtotime($t['dateDepart']))) ?> · 👤 <?= e($t['conducteur']) ?> · 🚗 <?= e($t['marque'].' '.$t['modele']) ?> · 💺 <?= (int)$t['nbPlacesDisponibles'] ?> place(s)</div>
        <?php if ($t['description']): ?><p class="trip-meta"><?= e($t['description']) ?></p><?php endif; ?></div>
        <div class="trip-prix"><?= e(prixFr($t['prix'])) ?><small>par place</small></div><a class="btn btn-sm" href="index.php?page=detail-trajet&id=<?= (int)$t['idTrip'] ?>">Détails</a>
      </article>
    <?php endforeach; ?>
    <?php if (!$trips): ?><div class="trip-vide">Aucun trajet trouvé. Modifiez vos critères de recherche ou revenez plus tard.</div><?php endif; ?>
  </div>
</div>
