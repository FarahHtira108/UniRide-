<?php
/**
 * views/back.php
 * Vue Back Office — Offres & Fidélité (PHP)
 * Accessible directement via views/back.php (sans index.php ni mot de passe) ou via index.php?action=admin_offres.
 */
if (!isset($e) || !is_callable($e)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once __DIR__ . '/../controllers/OffreFideliteController.php';

    try {
        $controller = new OffreFideliteController(new OffreController(), new FideliteController());
        $controller->dispatch('back');
    } catch (PDOException $ex) {
        http_response_code(500);
        exit('Erreur MySQL (base uniride) : ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }
    exit;
}

$formIdOffre = (int) ($formOld['idOffre'] ?? ($editOffre ? $editOffre->getIdOffre() : 0));
$formCode = (string) ($formOld['code'] ?? ($editOffre ? $editOffre->getCode() : ''));
$formDesc = (string) ($formOld['description'] ?? ($editOffre ? $editOffre->getDescription() : ''));
$formPct = (string) ($formOld['pourcentage'] ?? ($editOffre ? (string) $editOffre->getPourcentage() : ''));
$formDate = (string) ($formOld['dateExpiration'] ?? ($editOffre ? $editOffre->getDateExpiration() : ''));
$formMax = (string) ($formOld['maxUtilisations'] ?? ($editOffre && $editOffre->getMaxUtilisations() !== null ? (string) $editOffre->getMaxUtilisations() : ''));
$formStatut = (string) ($formOld['statut'] ?? ($editOffre ? $editOffre->getStatut() : 'ACTIF'));

$statutLabel = ['ACTIF' => 'ACTIF', 'EXPIRE' => 'EXPIRÉ', 'EPUISE' => 'ÉPUISÉ', 'DESACTIVE' => 'DÉSACTIVÉ'];
$statutClass = ['ACTIF' => 'ok', 'EXPIRE' => 'bad', 'EPUISE' => 'warn', 'DESACTIVE' => 'warn'];
$badgeClass = ['BRONZE' => 'bronze', 'ARGENT' => 'silver', 'OR' => 'gold'];

$totalComptesStat = max(1, (int) ($statsFidelite['totalComptes'] ?? 0));
$nivCounts = $statsFidelite['niveaux'] ?? ['BRONZE' => 0, 'ARGENT' => 0, 'OR' => 0];
$topOffre = $statsOffre['topOffre'] ?? null;

$sortOffreLink = static function (string $col, string $label) use ($sortOffre, $dirOffre, $backLink, $e): string {
    $isCurrent = $sortOffre === $col;
    $nextDir = ($isCurrent && $dirOffre === 'ASC') ? 'DESC' : 'ASC';
    $arrow = $isCurrent ? ($dirOffre === 'ASC' ? ' ▲' : ' ▼') : ' ↕';
    $url = $backLink(['sort_offre' => $col, 'dir_offre' => $nextDir]) . '#offres';
    return '<a class="th-sort ' . ($isCurrent ? 'active' : '') . '" href="' . $e($url) . '">' . $e($label) . $arrow . '</a>';
};

$sortCompteLink = static function (string $col, string $label) use ($sortCompte, $dirCompte, $backLink, $e): string {
    $isCurrent = $sortCompte === $col;
    $nextDir = ($isCurrent && $dirCompte === 'ASC') ? 'DESC' : 'ASC';
    $arrow = $isCurrent ? ($dirCompte === 'ASC' ? ' ▲' : ' ▼') : ' ↕';
    $url = $backLink(['sort_compte' => $col, 'dir_compte' => $nextDir]) . '#comptes';
    return '<a class="th-sort ' . ($isCurrent ? 'active' : '') . '" href="' . $e($url) . '">' . $e($label) . $arrow . '</a>';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Offres &amp; Fidélité | UniRide Admin</title>
<link rel="stylesheet" href="<?= $e($backCss) ?>">
</head>
<body>

<header class="topbar">
  <div class="topbar-in">
    <a href="<?= $e($backUrl) ?>" class="logo"><span>🚗</span><span>Uni<b>Ride</b></span></a>
    <div class="top-right">
      <span>Espace administration</span>
      <span class="chip"><?= $e($adminName) ?></span>
      <a class="chip btn-pdf-top" href="<?= $e($backLink(['export' => 'pdf'])) ?>">📄 Télécharger PDF</a>
      <a class="chip" href="<?= $e($frontUrl) ?>">Front Office</a>
    </div>
  </div>
</header>

<div class="dash-shell">
<aside class="dash-aside" aria-label="Navigation dashboard">
  <div class="aside-title">Dashboard Admin</div>
  <nav class="aside-nav">
    <a class="aside-link active" href="<?= $e($backUrl) ?>"><span>📊</span><span>Vue d’ensemble</span></a>
    <a class="aside-link" href="<?= $e($backUrl) ?>#stats-avancees"><span>📈</span><span>Statistiques</span></a>
    <a class="aside-link" href="<?= $e($backUrl) ?>#form"><span>➕</span><span>Nouvelle offre</span></a>
    <a class="aside-link" href="<?= $e($backUrl) ?>#offres"><span>🏷️</span><span>Offres (<?= count($offres) ?>)</span></a>
    <a class="aside-link" href="<?= $e($backUrl) ?>#comptes"><span>👥</span><span>Comptes fidélité (<?= count($comptes) ?>)</span></a>
    <a class="aside-link" href="<?= $e($backUrl) ?>#journal"><span>🧾</span><span>Utilisations &amp; points</span></a>
    <a class="aside-link" href="<?= $e($backLink(['export' => 'pdf'])) ?>"><span>📄</span><span>Télécharger PDF</span></a>
  </nav>
  <div class="aside-sep"></div>
  <div class="aside-title">Raccourcis</div>
  <nav class="aside-nav">
    <a class="aside-link" href="<?= $e($frontUrl) ?>"><span>🚗</span><span>Front Office</span></a>
    <a class="aside-link" href="../comunication/views/backoffice.php"><span>💬</span><span>Communication</span></a>
  </nav>
</aside>

<main class="page">
  <h1>Offres &amp; Fidélité</h1>
  <p class="lead">Gérez les offres promotionnelles, leur utilisation et les comptes fidélité (base <code>uniride</code>).</p>

  <?php if ($flashOk !== ''): ?>
    <div class="flash ok"><?= $e($flashOk) ?></div>
  <?php endif; ?>
  <?php if ($flashKo !== ''): ?>
    <div class="flash ko"><?= $e($flashKo) ?></div>
  <?php endif; ?>

  <div class="stats">
    <div class="stat"><small>Offres actives</small><strong><?= (int) $stats['offresActives'] ?></strong></div>
    <div class="stat"><small>Utilisations des offres</small><strong><?= (int) $stats['utilisations'] ?></strong></div>
    <div class="stat"><small>Comptes fidélité</small><strong><?= (int) $stats['comptes'] ?></strong></div>
    <div class="stat"><small>Points distribués</small><strong><?= number_format((int) $stats['points'], 0, ',', ' ') ?></strong></div>
  </div>

  <!-- Statistiques avancées -->
  <section class="stats-grid-2" id="stats-avancees">
    <div class="card">
      <div class="card-head"><span>📈</span><span>Répartition des niveaux fidélité</span></div>
      <div class="card-body level-bars">
        <?php foreach (['OR' => 'gold', 'ARGENT' => 'silver', 'BRONZE' => 'bronze'] as $nivKey => $nivCls): ?>
          <?php
            $nbNiv = (int) ($nivCounts[$nivKey] ?? 0);
            $pctNiv = (int) round(($nbNiv / $totalComptesStat) * 100);
          ?>
          <div class="level-row">
            <div class="level-row-head">
              <span class="badge <?= $nivCls ?>"><?= $nivKey ?></span>
              <span><strong><?= $nbNiv ?></strong> compte(s) (<?= $pctNiv ?> %)</span>
            </div>
            <div class="level-track"><i class="fill-<?= $nivCls ?>" style="width:<?= $pctNiv ?>%"></i></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <span>📊</span><span class="grow">Indicateurs &amp; Export PDF</span>
        <a class="btn sm" href="<?= $e($backLink(['export' => 'pdf'])) ?>">📄 Télécharger PDF</a>
      </div>
      <div class="card-body mini-stats">
        <div class="mini-stat">
          <small>Réduction moyenne</small>
          <strong><?= number_format((float) ($statsOffre['moyennePourcentage'] ?? 0), 1, ',', ' ') ?> %</strong>
          <span>Max : <?= (int) ($statsOffre['maxPourcentage'] ?? 0) ?> %</span>
        </div>
        <div class="mini-stat">
          <small>Offre la plus utilisée</small>
          <strong><?= $topOffre ? $e($topOffre['code']) : '—' ?></strong>
          <span><?= $topOffre ? (int) $topOffre['nb'] . ' utilisation(s)' : 'Aucune donnée' ?></span>
        </div>
        <div class="mini-stat">
          <small>Moyenne des points</small>
          <strong><?= number_format((float) ($statsFidelite['moyennePoints'] ?? 0), 1, ',', ' ') ?> pts</strong>
          <span>Record : <?= (int) ($statsFidelite['maxPoints'] ?? 0) ?> pts</span>
        </div>
      </div>
    </div>
  </section>

  <div class="rule"><b>Règle de fidélité :</b> <?= (int) FideliteController::POINTS_PAR_TRAJET ?> points par trajet terminé. Niveaux : 0-99 Bronze, 100-299 Argent, 300 et plus Or.</div>

  <div class="layout">
    <!-- Formulaire offre -->
    <section class="card" id="form">
      <div class="card-head">
        <span><?= $formIdOffre > 0 ? '✏️' : '➕' ?></span>
        <span><?= $formIdOffre > 0 ? "Modifier l'offre " . $e($formCode) : 'Nouvelle offre' ?></span>
      </div>
      <?php if ($formErrors !== []): ?>
        <div class="flash ko">
          <?php foreach ($formErrors as $err): ?>
            <div><?= $e($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
          <input type="hidden" name="act" value="offre_save">
          <input type="hidden" name="origin" value="back">
          <input type="hidden" name="idOffre" value="<?= $formIdOffre > 0 ? $formIdOffre : '' ?>">
          <div class="stack">
            <div><label for="f-code">Code *</label><input id="f-code" type="text" name="code" maxlength="30" placeholder="Ex : UNI10" value="<?= $e($formCode) ?>" required></div>
            <div><label for="f-desc">Description</label><input id="f-desc" type="text" name="description" maxlength="150" placeholder="Ex : Réduction étudiants" value="<?= $e($formDesc) ?>"></div>
            <div><label for="f-pct">Réduction (%) *</label><input id="f-pct" type="number" name="pourcentage" min="1" max="100" placeholder="10" value="<?= $e($formPct) ?>" required></div>
            <div><label for="f-date">Date d'expiration *</label><input id="f-date" type="date" name="dateExpiration" value="<?= $e($formDate) ?>" required></div>
            <div><label for="f-max">Utilisations maximum</label><input id="f-max" type="number" name="maxUtilisations" min="1" placeholder="Vide = illimité" value="<?= $e($formMax) ?>"></div>
            <div>
              <label for="f-statut">Statut</label>
              <select id="f-statut" name="statut">
                <option value="ACTIF" <?= $formStatut === 'ACTIF' ? 'selected' : '' ?>>ACTIF</option>
                <option value="DESACTIVE" <?= $formStatut === 'DESACTIVE' ? 'selected' : '' ?>>DESACTIVE</option>
              </select>
            </div>
          </div>
          <div class="form-actions">
            <button class="btn" type="submit">Enregistrer</button>
            <a class="btn light" href="<?= $e($backUrl) ?>">Annuler</a>
          </div>
        </form>
      </div>
    </section>

    <!-- Liste des offres (offre LEFT JOIN offre_utilisation) -->
    <section class="card" id="offres">
      <div class="card-head">
        <span>🏷️</span> <span class="grow">Liste des offres</span>
        <form method="get" class="search-form">
          <?php if (!$isDirectView): ?>
            <input type="hidden" name="action" value="admin_offres">
          <?php endif; ?>
          <input type="text" name="q" class="search-input" placeholder="Rechercher (code, utilisateur...)" value="<?= $e($search) ?>">
          <select name="sort_offre" class="sort-select" aria-label="Trier les offres par">
            <option value="idOffre" <?= $sortOffre === 'idOffre' ? 'selected' : '' ?>>Tri : #</option>
            <option value="code" <?= $sortOffre === 'code' ? 'selected' : '' ?>>Tri : Code</option>
            <option value="pourcentage" <?= $sortOffre === 'pourcentage' ? 'selected' : '' ?>>Tri : Réduction</option>
            <option value="dateExpiration" <?= $sortOffre === 'dateExpiration' ? 'selected' : '' ?>>Tri : Expiration</option>
            <option value="nbUtilisations" <?= $sortOffre === 'nbUtilisations' ? 'selected' : '' ?>>Tri : Utilisations</option>
            <option value="statut" <?= $sortOffre === 'statut' ? 'selected' : '' ?>>Tri : Statut</option>
          </select>
          <select name="dir_offre" class="sort-select" aria-label="Ordre de tri des offres">
            <option value="ASC" <?= $dirOffre === 'ASC' ? 'selected' : '' ?>>Croissant (↑)</option>
            <option value="DESC" <?= $dirOffre === 'DESC' ? 'selected' : '' ?>>Décroissant (↓)</option>
          </select>
          <input type="hidden" name="sort_compte" value="<?= $e($sortCompte) ?>">
          <input type="hidden" name="dir_compte" value="<?= $e($dirCompte) ?>">
          <button type="submit" class="btn light sm">Appliquer</button>
          <?php if ($search !== '' || $sortOffre !== 'idOffre' || $dirOffre !== 'ASC'): ?>
            <a href="<?= $e($backUrl) ?>" class="btn light sm">Reset</a>
          <?php endif; ?>
        </form>
        <a href="<?= $e($backUrl) ?>#form" class="btn sm">+ Nouvelle offre</a>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th><?= $sortOffreLink('idOffre', '#') ?></th>
              <th><?= $sortOffreLink('code', 'Code') ?></th>
              <th>Description</th>
              <th><?= $sortOffreLink('pourcentage', 'Réduction') ?></th>
              <th><?= $sortOffreLink('dateExpiration', 'Expire le') ?></th>
              <th><?= $sortOffreLink('nbUtilisations', 'Utilisations') ?></th>
              <th><?= $sortOffreLink('statut', 'Statut') ?></th>
              <th class="actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($offres === []): ?>
              <tr><td colspan="8" class="empty">Aucune offre pour le moment.</td></tr>
            <?php else: ?>
              <?php foreach ($offres as $o): ?>
                <?php
                  $st = $o->getStatutAffiche();
                  $canDisable = in_array($st, ['ACTIF', 'EPUISE'], true);
                ?>
                <tr>
                  <td><?= (int) $o->getIdOffre() ?></td>
                  <td><span class="code"><?= $e($o->getCode()) ?></span></td>
                  <td><?= $e($o->getDescription()) ?></td>
                  <td><?= (int) $o->getPourcentage() ?> %</td>
                  <td><?= $e($o->getDateExpiration()) ?></td>
                  <td><?= (int) $o->getNbUtilisations() ?> / <?= $o->getMaxUtilisations() === null ? 'illimité' : (int) $o->getMaxUtilisations() ?></td>
                  <td><span class="status <?= $e($statutClass[$st] ?? 'warn') ?>"><?= $e($statutLabel[$st] ?? $st) ?></span></td>
                  <td class="actions">
                    <a class="btn light sm" href="<?= $e($backLink(['edit' => $o->getIdOffre()])) ?>#form">Modifier</a>
                    <?php if ($canDisable): ?>
                      <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                        <input type="hidden" name="act" value="offre_desactiver">
                        <input type="hidden" name="origin" value="back">
                        <input type="hidden" name="idOffre" value="<?= (int) $o->getIdOffre() ?>">
                        <button type="submit" class="btn danger sm" onclick="return confirm('Désactiver cette offre ?');">Désactiver</button>
                      </form>
                    <?php else: ?>
                      <?php if ($o->getStatut() === 'DESACTIVE'): ?>
                        <form method="post">
                          <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                          <input type="hidden" name="act" value="offre_activer">
                          <input type="hidden" name="origin" value="back">
                          <input type="hidden" name="idOffre" value="<?= (int) $o->getIdOffre() ?>">
                          <button type="submit" class="btn light sm">Réactiver</button>
                        </form>
                      <?php endif; ?>
                      <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                        <input type="hidden" name="act" value="offre_supprimer">
                        <input type="hidden" name="origin" value="back">
                        <input type="hidden" name="idOffre" value="<?= (int) $o->getIdOffre() ?>">
                        <button type="submit" class="btn danger sm" onclick="return confirm('Supprimer définitivement cette offre ?');">Supprimer</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>

  <!-- Comptes fidélité (fidelitecompte JOIN appuser JOIN userrole JOIN role + offre_utilisation) -->
  <section class="card" id="comptes" style="margin-bottom:26px;">
    <div class="card-head">
      <span>👥</span> <span class="grow">Comptes fidélité (jointure <code>fidelitecompte</code> &times; <code>appuser</code> &times; <code>role</code>)</span>
      <form method="get" class="search-form">
        <?php if (!$isDirectView): ?>
          <input type="hidden" name="action" value="admin_offres">
        <?php endif; ?>
        <?php if ($search !== ''): ?>
          <input type="hidden" name="q" value="<?= $e($search) ?>">
        <?php endif; ?>
        <input type="hidden" name="sort_offre" value="<?= $e($sortOffre) ?>">
        <input type="hidden" name="dir_offre" value="<?= $e($dirOffre) ?>">
        <select name="sort_compte" class="sort-select" aria-label="Trier les comptes par">
          <option value="points" <?= $sortCompte === 'points' ? 'selected' : '' ?>>Tri : Points</option>
          <option value="niveau" <?= $sortCompte === 'niveau' ? 'selected' : '' ?>>Tri : Niveau</option>
          <option value="nom" <?= $sortCompte === 'nom' ? 'selected' : '' ?>>Tri : Nom</option>
          <option value="nbOffresUtilisees" <?= $sortCompte === 'nbOffresUtilisees' ? 'selected' : '' ?>>Tri : Offres</option>
          <option value="idUser" <?= $sortCompte === 'idUser' ? 'selected' : '' ?>>Tri : #</option>
        </select>
        <select name="dir_compte" class="sort-select" aria-label="Ordre de tri des comptes">
          <option value="ASC" <?= $dirCompte === 'ASC' ? 'selected' : '' ?>>Croissant (↑)</option>
          <option value="DESC" <?= $dirCompte === 'DESC' ? 'selected' : '' ?>>Décroissant (↓)</option>
        </select>
        <button type="submit" class="btn light sm">Trier</button>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><?= $sortCompteLink('idUser', '#') ?></th>
            <th><?= $sortCompteLink('nom', 'Utilisateur') ?></th>
            <th>Rôle(s)</th>
            <th><?= $sortCompteLink('points', 'Points') ?></th>
            <th>Progression</th>
            <th><?= $sortCompteLink('niveau', 'Niveau') ?></th>
            <th><?= $sortCompteLink('nbOffresUtilisees', 'Offres utilisées') ?></th>
            <th class="actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($comptes === []): ?>
            <tr><td colspan="8" class="empty">Aucun compte fidélité pour le moment.</td></tr>
          <?php else: ?>
            <?php foreach ($comptes as $c): ?>
              <?php
                $initials = strtoupper(mb_substr($c->getPrenom(), 0, 1) . mb_substr($c->getNom(), 0, 1)) ?: '?';
              ?>
              <tr>
                <td><?= (int) $c->getIdUser() ?></td>
                <td>
                  <div class="user">
                    <div class="avatar"><?= $e($initials) ?></div>
                    <div>
                      <?= $e(trim($c->getPrenom() . ' ' . $c->getNom())) ?>
                      <small><?= $e($c->getEmail()) ?></small>
                    </div>
                  </div>
                </td>
                <td><?= $e($c->getRoles() !== '' ? $c->getRoles() : 'Utilisateur') ?></td>
                <td><strong><?= (int) $c->getPoints() ?></strong></td>
                <td>
                  <span class="bar"><i style="width:<?= (int) $c->getProgression() ?>%"></i></span>
                  <?= $c->getNiveau() === 'OR' ? 'Max' : (int) $c->getProgression() . ' %' ?>
                </td>
                <td><span class="badge <?= $e($badgeClass[$c->getNiveau()] ?? 'bronze') ?>"><?= $e($c->getNiveau()) ?></span></td>
                <td><?= (int) $c->getNbOffresUtilisees() ?></td>
                <td class="actions">
                  <form method="post" class="adjust">
                    <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                    <input type="hidden" name="act" value="compte_ajuster">
                    <input type="hidden" name="origin" value="back">
                    <input type="hidden" name="idUser" value="<?= (int) $c->getIdUser() ?>">
                    <input type="number" name="delta" min="-10000" max="10000" placeholder="± pts" required>
                    <button type="submit" class="btn light sm">Ajuster</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Tables de jointure : utilisations des offres + historique des points -->
  <div class="bottom" id="journal">
    <section class="card">
      <div class="card-head"><span>🎫</span> Utilisations des offres (jointure <code>offre_utilisation</code> &times; <code>offre</code> &times; <code>appuser</code>)</div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Utilisateur</th><th>Code</th><th>Réduction</th><th>Date</th></tr>
          </thead>
          <tbody>
            <?php if ($utilisations === []): ?>
              <tr><td colspan="4" class="empty">Aucune utilisation enregistrée.</td></tr>
            <?php else: ?>
              <?php foreach ($utilisations as $u): ?>
                <tr>
                  <td>
                    <strong><?= $e($u['prenom'] . ' ' . $u['nom']) ?></strong><br>
                    <small style="color:#5B6B7F;"><?= $e($u['email']) ?></small>
                  </td>
                  <td><span class="code"><?= $e($u['code']) ?></span></td>
                  <td>-<?= (int) $u['pourcentage'] ?> %</td>
                  <td><?= $e($u['dateUtilisation']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="card">
      <div class="card-head"><span>🧾</span> Journal des points (jointure <code>points_historique</code> &times; <code>appuser</code>)</div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Utilisateur</th><th>Libellé</th><th>Points</th><th>Date</th></tr>
          </thead>
          <tbody>
            <?php if ($historiqueGlobal === []): ?>
              <tr><td colspan="4" class="empty">Aucune opération enregistrée.</td></tr>
            <?php else: ?>
              <?php foreach ($historiqueGlobal as $h): ?>
                <tr>
                  <td><?= $e($h->getPrenom() . ' ' . $h->getNom()) ?></td>
                  <td><?= $e($h->getLibelle()) ?></td>
                  <td style="font-weight:700;color:<?= $h->getPoints() < 0 ? '#B91C1C' : '#00977A' ?>;">
                    <?= ($h->getPoints() > 0 ? '+' : '') . (int) $h->getPoints() ?> pts
                  </td>
                  <td><?= $e($h->getDateOperation()) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</main>
</div>

<footer class="foot">UniRide · Covoiturage universitaire · &copy; 2026</footer>
</body>
</html>
