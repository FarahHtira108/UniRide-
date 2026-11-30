<div class="page-large">
  <h1>Trouver un trajet</h1>
  <p class="sous-titre-gauche">Les trajets proposés par les étudiants conducteurs.</p>

  <form class="filtres" method="get" action="index.php">
    <input type="hidden" name="page" value="trajets">
    <div class="field"><label>Départ</label><input type="text" name="depart" value="<?= e($f['depart']) ?>" placeholder="Ex : Tunis"></div>
    <div class="field"><label>Arrivée</label><input type="text" name="arrivee" value="<?= e($f['arrivee']) ?>" placeholder="Ex : ESPRIT"></div>
    <div class="field"><label>Date</label><input type="date" name="date" value="<?= e($f['date']) ?>"></div>
    <div class="field"><label>Prix max (DT)</label><input type="number" name="prixMax" min="0" step="0.5" value="<?= e($f['prixMax']) ?>"></div>
    <div class="field"><button class="btn btn-block" type="submit" style="margin-top:0">Rechercher</button></div>
  </form>

  <?php if ($erreur): ?><div class="alert alert-erreur"><?= e($erreur) ?></div><?php endif; ?>
  <p class="trip-compteur"><?= count($trajets) ?> trajet(s) trouvé(s)</p>

  <div class="trip-liste">
    <?php foreach ($trajets as $t): ?>
      <div class="trip-card">
        <div>
          <div class="trip-route"><?= e($t['lieuDepart']) ?> → <?= e($t['lieuArrivee']) ?></div>
          <div class="trip-meta">📅 <?= e(dateFr($t['dateDepart'])) ?> · 👤 <?= e($t['conducteur']) ?> · 💺 <?= (int)$t['nbPlacesDisponibles'] ?> place(s)</div>
        </div>
        <div class="trip-prix"><?= e(prixFr($t['prix'])) ?><small>par place</small></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$trajets): ?><div class="trip-vide">Aucun trajet trouvé. Modifiez vos critères de recherche.</div><?php endif; ?>
  </div>
</div>
