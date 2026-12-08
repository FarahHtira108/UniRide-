<?php
/**
 * views/front.php
 * Vue Front Office — Offres & Fidélité (PHP)
 * Accessible directement via views/front.php (sans index.php) ou via index.php?action=offres.
 */
if (!isset($e) || !is_callable($e)) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once __DIR__ . '/../controllers/OffreFideliteController.php';

    try {
        $controller = new OffreFideliteController(new OffreController(), new FideliteController());
        $controller->dispatch('front');
    } catch (PDOException $ex) {
        http_response_code(500);
        exit('Erreur MySQL (base uniride) : ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    }
    exit;
}

$niveauClass = $compte ? match ($compte->getNiveau()) {
    'ARGENT' => 'silver',
    'BRONZE' => 'bronze',
    default  => '',
} : 'bronze';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Offres &amp; Fidélité | UniRide</title>
<link rel="stylesheet" href="<?= $e($frontCss) ?>">
</head>
<body>

<header class="topbar">
  <div class="topbar-in">
    <a href="<?= $e($frontUrl) ?>" class="logo"><span>🚗</span><span>Uni<b>Ride</b></span></a>
    <div class="top-right">
      <?php if ($users !== []): ?>
        <form method="post" class="user-switcher">
          <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
          <input type="hidden" name="act" value="switch_user">
          <input type="hidden" name="origin" value="front">
          <label for="switch-user">Profil :</label>
          <select id="switch-user" name="idUser" onchange="this.form.submit()">
            <?php foreach ($users as $u): ?>
              <option value="<?= (int) $u['idUser'] ?>" <?= $currentUser && (int) $currentUser['idUser'] === (int) $u['idUser'] ? 'selected' : '' ?>>
                <?= $e($u['prenom'] . ' ' . $u['nom']) ?><?= !empty($u['roles']) ? ' (' . $e($u['roles']) . ')' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
      <a class="chip" href="<?= $e($backUrl) ?>">Back Office Admin</a>
    </div>
  </div>
</header>

<main class="page">
  <h1>Offres &amp; Fidélité</h1>
  <p class="lead">Profitez de réductions et gagnez des points à chaque trajet (base <code>uniride</code>).</p>

  <?php if ($flashOk !== ''): ?>
    <div class="msg ok"><?= $e($flashOk) ?></div>
  <?php endif; ?>
  <?php if ($flashKo !== ''): ?>
    <div class="msg ko"><?= $e($flashKo) ?></div>
  <?php endif; ?>

  <?php if (!$currentUser || !$compte): ?>
    <section class="card">
      <div class="card-body">Aucun utilisateur disponible dans la table <code>appuser</code>.</div>
    </section>
  <?php else: ?>
    <div class="layout">
      <!-- Mes points (fidelitecompte JOIN appuser) -->
      <section class="card">
        <div class="card-head"><span>🏅</span> Mes points — <?= $e($compte->getPrenom() . ' ' . $compte->getNom()) ?></div>
        <div class="card-body">
          <small>Solde actuel</small>
          <div class="big"><?= (int) $compte->getPoints() ?></div>
          <span class="level <?= $e($niveauClass) ?>">NIVEAU <?= $e($compte->getNiveau()) ?></span>
          <div class="progress"><i style="width:<?= (int) $compte->getProgression() ?>%"></i></div>
          <div class="next">
            <?php if ($compte->getProchainNiveau() !== ''): ?>
              Encore <?= (int) $compte->getPointsRestants() ?> points pour atteindre le niveau <?= $e(ucfirst(strtolower($compte->getProchainNiveau()))) ?>.
            <?php else: ?>
              Niveau maximum atteint, bravo !
            <?php endif; ?>
          </div>
          <div class="next" style="margin-top:8px;">
            Offres utilisées : <strong><?= (int) $compte->getNbOffresUtilisees() ?></strong>
          </div>

          <form method="post" style="margin-top:16px;">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <input type="hidden" name="act" value="simuler_trajet">
            <input type="hidden" name="origin" value="front">
            <input type="hidden" name="libelle" value="Trajet terminé UniRide">
            <button class="btn light sm" type="submit">+10 pts (simuler trajet terminé)</button>
          </form>
        </div>
      </section>

      <!-- Mes offres (offre LEFT JOIN offre_utilisation) -->
      <section class="card">
        <div class="card-head"><span>🎁</span> Mes offres</div>
        <div class="card-body">
          <form method="post" class="redeem">
            <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
            <input type="hidden" name="act" value="appliquer_code">
            <input type="hidden" name="origin" value="front">
            <input type="text" name="code" maxlength="30" placeholder="Entrez un code de réduction (ex : UNI10)" value="<?= $offreEnCours ? $e($offreEnCours['code']) : '' ?>" required>
            <button class="btn" type="submit">Appliquer</button>
          </form>

          <?php if ($offreEnCours): ?>
            <div class="msg ok" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
              <span>Code actif en session : <strong><?= $e($offreEnCours['code']) ?></strong> (-<?= (int) $offreEnCours['pourcentage'] ?> %)</span>
              <form method="post" style="margin:0;">
                <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                <input type="hidden" name="act" value="utiliser_offre">
                <input type="hidden" name="origin" value="front">
                <input type="hidden" name="code" value="<?= $e($offreEnCours['code']) ?>">
                <button class="btn sm" type="submit">Valider l'utilisation</button>
              </form>
            </div>
          <?php endif; ?>

          <div class="offers">
            <?php if ($offres === []): ?>
              <p>Aucune offre disponible pour le moment.</p>
            <?php else: ?>
              <?php foreach ($offres as $o): ?>
                <?php
                  $actif = $o->getStatutAffiche() === 'ACTIF';
                  $dateFmt = date('d/m/Y', strtotime($o->getDateExpiration()));
                  if ($o->isDejaUtilisee()) {
                      $statutTxt = 'Déjà utilisée par votre compte';
                  } elseif ($actif) {
                      $statutTxt = "Valable jusqu'au " . $dateFmt;
                  } elseif ($o->getStatutAffiche() === 'EPUISE') {
                      $statutTxt = 'Offre épuisée';
                  } else {
                      $statutTxt = 'Expirée le ' . $dateFmt;
                  }
                ?>
                <div class="offer <?= ($actif && !$o->isDejaUtilisee()) ? '' : 'expired' ?>">
                  <div class="pct">-<?= (int) $o->getPourcentage() ?>%</div>
                  <div class="info">
                    <h3><?= $e($o->getDescription() !== '' ? $o->getDescription() : $o->getCode()) ?></h3>
                    <p>
                      <?= $e($statutTxt) ?>
                      &bull; <?= (int) $o->getNbUtilisations() ?><?= $o->getMaxUtilisations() !== null ? ' / ' . (int) $o->getMaxUtilisations() : '' ?> utilisation(s)
                    </p>
                    <span class="code"><?= $e($o->getCode()) ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </section>
    </div>

    <!-- Métier avancé (API externe) : Conseiller IA Offres & Fidélité (Google Gemini) -->
    <section class="card ai-card" id="conseiller-ia">
      <div class="card-head">
        <span>🤖</span>
        <span class="grow">Conseiller IA Offres &amp; Fidélité (API Google Gemini)</span>
        <span class="ai-badge <?= $iaConfigured ? 'ok' : 'warn' ?>">
          <?= $iaConfigured ? 'API Gemini connectée' : 'Clé API requise' ?>
        </span>
      </div>
      <div class="card-body">
        <?php if (!$iaConfigured): ?>
          <div class="ai-note">
            Pour activer ce métier avancé, collez votre clé API gratuite Google Gemini dans <code>config/api.php</code> (suivez le guide <code>GUIDE_API_GEMINI.md</code>).
          </div>
        <?php endif; ?>

        <form method="post" class="ai-form">
          <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
          <input type="hidden" name="act" value="conseiller_ia">
          <input type="hidden" name="origin" value="front">

          <div class="ai-fields">
            <div>
              <label for="ia-trajet">Trajet prévu (optionnel)</label>
              <input id="ia-trajet" type="text" name="trajet" maxlength="120" placeholder="Ex : Tunis → Sousse" value="<?= $e($iaOld['trajet'] ?? '') ?>">
            </div>
            <div>
              <label for="ia-prix">Prix estimé en DT (optionnel)</label>
              <input id="ia-prix" type="number" name="prix" step="0.5" min="0" max="10000" placeholder="Ex : 18" value="<?= $e($iaOld['prix'] ?? '') ?>">
            </div>
            <div class="ai-col-wide">
              <label for="ia-question">Question personnalisée (ou cliquez sur un raccourci)</label>
              <input id="ia-question" type="text" name="question" maxlength="400" placeholder="Ex : Quel code promo me fait économiser le plus sur ce trajet ?" value="<?= $e($iaOld['question'] ?? '') ?>">
            </div>
          </div>

          <div class="ai-actions">
            <button class="btn" type="submit">✨ Analyser avec l'IA</button>
            <button class="btn light sm" type="submit" name="preset" value="meilleure_offre">🏷️ Meilleure offre trajet</button>
            <button class="btn light sm" type="submit" name="preset" value="plan_niveau">🏅 Plan niveau suivant</button>
            <button class="btn light sm" type="submit" name="preset" value="resume_profil">📊 Bilan complet</button>
          </div>
        </form>

        <?php if (is_array($iaResult) && !empty($iaResult['ok'])): ?>
          <div class="ai-result">
            <div class="ai-result-head">
              <h3><?= $e($iaResult['titre'] ?? 'Recommandation IA') ?></h3>
              <small>Gemini (<?= $e($iaResult['model'] ?? '') ?>) &bull; <?= $e($iaResult['generated_at'] ?? '') ?></small>
            </div>
            <p class="ai-conseil"><?= nl2br($e($iaResult['conseil'] ?? '')) ?></p>

            <div class="ai-kpis">
              <?php if (!empty($iaResult['recommended_code'])): ?>
                <div class="ai-kpi">
                  <small>Code recommandé</small>
                  <strong><span class="code"><?= $e($iaResult['recommended_code']) ?></span> (-<?= (int) ($iaResult['recommended_pct'] ?? 0) ?> %)</strong>
                </div>
              <?php endif; ?>

              <?php if (isset($iaResult['prix_final_dt']) && $iaResult['prix_final_dt'] !== null): ?>
                <div class="ai-kpi">
                  <small>Tarif estimé après remise</small>
                  <strong><?= number_format((float) $iaResult['prix_final_dt'], 2, ',', ' ') ?> DT <span class="ai-save">(-<?= number_format((float) ($iaResult['economie_dt'] ?? 0), 2, ',', ' ') ?> DT)</span></strong>
                </div>
              <?php endif; ?>

              <div class="ai-kpi">
                <small>Objectif fidélité</small>
                <strong>
                  <?php if (!empty($iaResult['prochain_niveau'])): ?>
                    <?= (int) ($iaResult['trajets_restants'] ?? 0) ?> trajet(s) → <?= $e(ucfirst(strtolower((string) $iaResult['prochain_niveau']))) ?>
                  <?php else: ?>
                    Niveau OR maximum atteint
                  <?php endif; ?>
                </strong>
              </div>

              <?php if (!empty($iaResult['prochaine_action'])): ?>
                <div class="ai-kpi">
                  <small>Prochaine action</small>
                  <strong><?= $e($iaResult['prochaine_action']) ?></strong>
                </div>
              <?php endif; ?>
            </div>

            <?php if (!empty($iaResult['recommended_code'])): ?>
              <form method="post" class="ai-apply">
                <input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
                <input type="hidden" name="act" value="appliquer_code">
                <input type="hidden" name="origin" value="front">
                <input type="hidden" name="code" value="<?= $e($iaResult['recommended_code']) ?>">
                <button class="btn sm" type="submit">Appliquer le code <?= $e($iaResult['recommended_code']) ?> (-<?= (int) ($iaResult['recommended_pct'] ?? 0) ?> %)</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <div class="bottom">
      <section class="card">
        <div class="card-head"><span>🧾</span> Historique des points (<code>points_historique</code>)</div>
        <div class="card-body">
          <ul class="history">
            <?php if ($historique === []): ?>
              <li><span>Aucun mouvement pour le moment</span></li>
            <?php else: ?>
              <?php foreach ($historique as $h): ?>
                <li>
                  <span>
                    <?= $e($h->getLibelle()) ?>
                    <small style="display:block;color:#5B6B7F;font-size:12px;"><?= $e($h->getDateOperation()) ?></small>
                  </span>
                  <span class="<?= $h->getPoints() < 0 ? 'minus' : 'plus' ?>">
                    <?= ($h->getPoints() > 0 ? '+' : '') . (int) $h->getPoints() ?> pts
                  </span>
                </li>
              <?php endforeach; ?>
            <?php endif; ?>
          </ul>
        </div>
      </section>

      <section class="card">
        <div class="card-head"><span>🎯</span> Niveaux de fidélité</div>
        <div class="card-body">
          <p class="next" style="margin-bottom:14px">Vous gagnez <?= (int) FideliteController::POINTS_PAR_TRAJET ?> points par trajet terminé.</p>
          <div class="list">
            <div class="item <?= $compte->getNiveau() === 'BRONZE' ? 'on' : '' ?>"><b>Bronze</b><small>0 - 99 points</small></div>
            <div class="item <?= $compte->getNiveau() === 'ARGENT' ? 'on' : '' ?>"><b>Argent</b><small>100 - 299 points</small></div>
            <div class="item <?= $compte->getNiveau() === 'OR' ? 'on' : '' ?>"><b>Or</b><small>300 points et plus</small></div>
          </div>
        </div>
      </section>
    </div>
  <?php endif; ?>
</main>

<footer class="foot">UniRide · Covoiturage universitaire · &copy; 2026 Tous droits réservés</footer>
</body>
</html>
