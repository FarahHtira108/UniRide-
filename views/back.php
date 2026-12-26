<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Offres & Fidélité | UniRide Admin</title>
<link rel="stylesheet" href="views/css/back.css">
</head>
<body>

<!-- ========== SIDEBAR ========== -->
<aside class="sidebar" id="sidebar">
  <div class="brand">Uni<span>Ride</span></div>
  <nav class="nav">
    <div class="label">Gestion</div>
    <a href="#" class="active">Offres &amp; Fidélité</a>
    <a href="#offres" class="sub active">Offres</a>
    <a href="#comptes" class="sub">Comptes fidélité</a>
    <a href="#statistiques" class="sub">Statistiques</a>
    <div class="label">Site</div>
    <a href="index.php?action=offres">Site public</a>
    <a href="#">Déconnexion</a>
  </nav>
</aside>

<div class="main">
  <!-- ========== HEADER ========== -->
  <header>
    <button class="menu-btn" id="menu-btn">☰ Menu</button>
    <div class="search"><input type="text" id="q" placeholder="Rechercher (code, utilisateur...)"></div>
    <div class="me"><span><?= e($adminName) ?></span><div class="avatar"><?= e(mb_strtoupper(mb_substr($adminName, 0, 2))) ?></div></div>
  </header>

  <!-- ========== CONTENU ========== -->
  <main class="content">
    <div class="title-row">
      <h1>Offres &amp; Fidélité</h1>
      <div class="crumb">Administration / <b>Offres &amp; Fidélité</b></div>
    </div>

    <?php if ($flash): ?>
      <div class="rule" style="margin-bottom:22px<?= $flash['ok'] ? '' : ';background:#FEE2E2;border-color:#B91C1C;color:#B91C1C' ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <div class="stats">
      <div class="stat"><small>Offres actives</small><strong><?= e($stats['offresActives']) ?></strong></div>
      <div class="stat"><small>Utilisations des offres</small><strong><?= e($stats['utilisations']) ?></strong></div>
      <div class="stat"><small>Comptes fidélité</small><strong><?= e($stats['comptes']) ?></strong></div>
      <div class="stat"><small>Points distribués</small><strong><?= e(number_format($stats['points'], 0, ',', ' ')) ?></strong></div>
    </div>

    <div class="rule" style="margin-bottom:24px">
      <b>Règle de fidélité :</b> 10 points par trajet terminé. Niveaux : 0-99 Bronze, 100-299 Argent, 300 et plus Or.
    </div>

    <!-- Offres -->
    <section class="card" id="offres">
      <div class="card-head">
        <h2>Liste des offres</h2>
        <a href="index.php?action=admin_offres#form" class="btn">+ Nouvelle offre</a>
      </div>
      <div class="table-wrap">
        <table class="search-table">
          <thead>
            <tr><th>#</th><th>Code</th><th>Description</th><th>Réduction</th><th>Expire le</th><th>Utilisations</th><th>Statut</th><th class="actions">Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($offres as $o): ?>
              <?php
                $st = $o->getStatutAffiche();
                $desactivable = in_array($st, ['ACTIF', 'EPUISE'], true);
                [$classe, $libelle] = [
                    'ACTIF'     => ['ok', 'ACTIF'],
                    'EXPIRE'    => ['bad', 'EXPIRÉ'],
                    'EPUISE'    => ['warn', 'ÉPUISÉ'],
                    'DESACTIVE' => ['warn', 'DÉSACTIVÉ'],
                ][$st];
              ?>
              <tr>
                <td><?= e($o->getIdOffre()) ?></td>
                <td><span class="code"><?= e($o->getCode()) ?></span></td>
                <td><?= e($o->getDescription()) ?></td>
                <td><?= e($o->getPourcentage()) ?> %</td>
                <td><?= e($o->getDateExpiration()) ?></td>
                <td><?= e($o->getNbUtilisations()) ?> / <?= e($o->getMaxUtilisations() ?? 'illimité') ?></td>
                <td><span class="status <?= $classe ?>"><?= $libelle ?></span></td>
                <td class="actions">
                  <a class="btn light sm" href="index.php?action=admin_offres&amp;edit=<?= e($o->getIdOffre()) ?>#form">Modifier</a>
                  <form method="post" action="index.php?action=<?= $desactivable ? 'offre_desactiver' : 'offre_supprimer' ?>" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="idOffre" value="<?= e($o->getIdOffre()) ?>">
                    <button class="btn danger sm" type="submit"><?= $desactivable ? 'Désactiver' : 'Supprimer' ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Formulaire offre -->
    <section class="card" id="form">
      <div class="card-head"><h2><?= !empty($form['idOffre']) ? "Modifier l'offre" : 'Nouvelle offre' ?></h2></div>
      <form method="post" action="index.php?action=offre_save">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="idOffre" value="<?= e($form['idOffre'] ?? 0) ?>">
        <div class="grid">
          <div><label>Code *</label><input type="text" name="code" maxlength="30" required placeholder="Ex : UNI10" value="<?= e($form['code'] ?? '') ?>"></div>
          <div><label>Description</label><input type="text" name="description" maxlength="150" placeholder="Ex : Réduction étudiants" value="<?= e($form['description'] ?? '') ?>"></div>
          <div><label>Réduction (%) *</label><input type="number" name="pourcentage" min="1" max="100" required placeholder="10" value="<?= e($form['pourcentage'] ?? '') ?>"></div>
          <div><label>Date d'expiration *</label><input type="date" name="dateExpiration" required value="<?= e($form['dateExpiration'] ?? '') ?>"></div>
          <div><label>Utilisations maximum</label><input type="number" name="maxUtilisations" min="1" placeholder="Vide = illimité" value="<?= e($form['maxUtilisations'] ?? '') ?>"></div>
          <div><label>Statut</label>
            <select name="statut">
              <option>ACTIF</option>
              <option <?= ($form['statut'] ?? '') === 'DESACTIVE' ? 'selected' : '' ?>>DESACTIVE</option>
            </select>
          </div>
        </div>
        <div class="form-actions">
          <button class="btn" type="submit">Enregistrer</button>
          <a class="btn light" href="index.php?action=admin_offres">Annuler</a>
        </div>
      </form>
    </section>

    <!-- Comptes fidélité -->
    <section class="card" id="comptes">
      <div class="card-head"><h2>Comptes fidélité</h2></div>
      <div class="table-wrap">
        <table class="search-table">
          <thead>
            <tr><th>#</th><th>Utilisateur</th><th>Points</th><th>Progression</th><th>Niveau</th><th class="actions">Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($comptes as $c): ?>
              <tr>
                <td><?= e($c->getIdUser()) ?></td>
                <td><div class="user"><div class="avatar"><?= e(mb_strtoupper(mb_substr($c->getPrenom(), 0, 1) . mb_substr($c->getNom(), 0, 1))) ?></div><div><?= e($c->getPrenom() . ' ' . $c->getNom()) ?><small><?= e($c->getEmail()) ?></small></div></div></td>
                <td><?= e($c->getPoints()) ?></td>
                <td><span class="bar"><i style="width:<?= e($c->getProgression()) ?>%"></i></span><?= $c->getNiveau() === 'OR' ? 'Max' : e($c->getProgression()) . ' %' ?></td>
                <td><span class="badge <?= ['BRONZE' => 'bronze', 'ARGENT' => 'silver', 'OR' => 'gold'][$c->getNiveau()] ?>"><?= e($c->getNiveau()) ?></span></td>
                <td class="actions">
                  <form method="post" action="index.php?action=compte_ajuster" style="display:inline-flex;gap:6px">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="idUser" value="<?= e($c->getIdUser()) ?>">
                    <input type="number" name="delta" placeholder="+/-" required style="width:90px;padding:5px 8px">
                    <button class="btn light sm" type="submit">Ajuster</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <!-- Agent IA -->
    <section class="card" id="agent">
      <div class="card-head">
        <h2>Agent IA : suggestions d'offres</h2>
        <form method="post" action="index.php?action=agent_suggerer">
          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
          <button class="btn" type="submit">Suggérer des offres</button>
        </form>
      </div>
      <?php if ($suggestions): ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Code</th><th>Offre proposée</th><th>Réduction</th><th>Max</th><th class="actions">Actions</th></tr></thead>
            <tbody>
              <?php foreach ($suggestions as $s): ?>
                <tr>
                  <td><span class="code"><?= e($s['code']) ?></span></td>
                  <td style="white-space:normal"><?= e($s['description']) ?><br><small><?= e($s['raison']) ?></small></td>
                  <td><?= e($s['pourcentage']) ?> %</td>
                  <td><?= e($s['maxUtilisations']) ?></td>
                  <td class="actions">
                    <form method="post" action="index.php?action=offre_save">
                      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                      <?php foreach (['code', 'description', 'pourcentage', 'dateExpiration', 'maxUtilisations'] as $champ): ?>
                        <input type="hidden" name="<?= $champ ?>" value="<?= e($s[$champ]) ?>">
                      <?php endforeach; ?>
                      <input type="hidden" name="statut" value="ACTIF">
                      <button class="btn light sm" type="submit">Ajouter</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <!-- Statistiques -->
    <section class="card" id="statistiques">
      <div class="card-head">
        <h2>Statistiques</h2>
        <a class="btn" href="index.php?action=export_pdf">Télécharger PDF</a>
      </div>
      <div class="grid">
        <?php
          $blocs = [
              'Offres par statut'     => $parStatut,
              'Comptes par niveau'    => $niveaux,
              'Utilisations par code' => $parCode,
          ];
        ?>
        <?php foreach ($blocs as $nomBloc => $valeurs): ?>
          <div>
            <label><?= e($nomBloc) ?></label>
            <?php $total = array_sum($valeurs); ?>
            <?php foreach ($valeurs as $cle => $n): ?>
              <?php $pct = $total > 0 ? round($n * 100 / $total) : 0; ?>
              <div style="margin-top:10px;font-size:13px">
                <?= e($cle) ?> : <?= e($n) ?> (<?= $pct ?> %)<br>
                <span class="bar"><i style="width:<?= $pct ?>%"></i></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </main>

  <!-- ========== FOOTER ========== -->
  <footer>
    <span>&copy; 2026 UniRide - Covoiturage universitaire</span>
    <span>Conditions &nbsp;|&nbsp; Confidentialité</span>
  </footer>
</div>

<script src="views/js/back.js"></script>
<script src="views/js/validation.js"></script>
</body>
</html>
