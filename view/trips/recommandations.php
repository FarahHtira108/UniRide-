
<?php
$f = $f ?? [];
$recommandations = $recommandations ?? [];
$erreur = $erreur ?? null;

$depart = htmlspecialchars($f['depart'] ?? '', ENT_QUOTES, 'UTF-8');
$arrivee = htmlspecialchars($f['arrivee'] ?? '', ENT_QUOTES, 'UTF-8');
$dateDepart = htmlspecialchars($f['dateDepart'] ?? '', ENT_QUOTES, 'UTF-8');
$nbPlaces = max(1, (int)($f['nbPlaces'] ?? 1));

$rechercheEffectuee =
    isset($_GET['depart']) ||
    isset($_GET['arrivee']) ||
    isset($_GET['dateDepart']) ||
    isset($_GET['nbPlaces']);
?>

<div class="container py-5">

    <!-- En-tête -->
    <div class="mb-4">
        <h2 class="fw-bold">Recommandation intelligente</h2>
        <p class="text-muted">
            Trouvez les trajets les plus compatibles avec votre recherche.
        </p>
    </div>

    <!-- Formulaire de recherche -->
    <div class="card shadow-sm border-0 mb-5">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-4">Rechercher un trajet</h5>

            <form action="index.php" method="GET">

                <input type="hidden"
                       name="page"
                       value="recommandations">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Lieu de départ</label>

                        <input
                            type="text"
                            name="depart"
                            class="form-control"
                            placeholder="Exemple : Tunis"
                            value="<?= $depart ?>"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Lieu d'arrivée</label>

                        <input
                            type="text"
                            name="arrivee"
                            class="form-control"
                            placeholder="Exemple : Sousse"
                            value="<?= $arrivee ?>"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Date de départ</label>

                        <input
                            type="date"
                            name="dateDepart"
                            class="form-control"
                            value="<?= $dateDepart ?>"
                            min="<?= date('Y-m-d') ?>"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nombre de places</label>

                        <input
                            type="number"
                            name="nbPlaces"
                            class="form-control"
                            min="1"
                            value="<?= $nbPlaces ?>"
                            required
                        >
                    </div>

                    <div class="col-12 mt-4">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-search me-2"></i>
                            Trouver des recommandations
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>

    <!-- Message d'erreur -->
    <?php if ($erreur): ?>

        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <!-- Résultats -->
    <?php if (!empty($recommandations)): ?>

        <div class="mb-4">
            <h4 class="fw-bold">Trajets recommandés</h4>
            <p class="text-muted">
                Les trajets sont classés selon leur score de compatibilité.
            </p>
        </div>

        <div class="row g-4">

            <?php foreach ($recommandations as $trajet): ?>

                <?php
                $score = (int)($trajet['scoreCompatibilite'] ?? 0);
                $details = $trajet['detailsCompatibilite'] ?? [];

                $conducteur = htmlspecialchars(
                    ($trajet['prenom'] ?? '') . ' ' . ($trajet['nom'] ?? ''),
                    ENT_QUOTES,
                    'UTF-8'
                );

                $lieuDepart = htmlspecialchars(
                    $trajet['lieuDepart'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $lieuArrivee = htmlspecialchars(
                    $trajet['lieuArrivee'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $marque = htmlspecialchars(
                    $trajet['marque'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                );

                $modele = htmlspecialchars(
                    $trajet['modele'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>

                <div class="col-lg-6">

                    <div class="card h-100 shadow-sm border-0">

                        <div class="card-body p-4">

                            <!-- Score -->
                            <div class="d-flex justify-content-between align-items-center mb-3">

                                <span class="badge bg-success p-2">
                                    <?= $score ?> % compatible
                                </span>

                                <span class="text-warning">
                                    <i class="fas fa-star"></i>
                                    Recommandé
                                </span>

                            </div>

                            <!-- Itinéraire -->
                            <h5 class="fw-bold mb-3">
                                <?= $lieuDepart ?>

                                <i class="fas fa-arrow-right text-primary mx-2"></i>

                                <?= $lieuArrivee ?>
                            </h5>

                            <hr>

                            <!-- Informations du trajet -->
                            <p>
                                <i class="fas fa-user text-primary me-2"></i>
                                <strong>Conducteur :</strong>
                                <?= $conducteur ?>
                            </p>

                            <p>
                                <i class="fas fa-calendar text-primary me-2"></i>
                                <strong>Date :</strong>
                                <?= htmlspecialchars(
                                    $trajet['dateDepart'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </p>

                            <p>
                                <i class="fas fa-car text-primary me-2"></i>
                                <strong>Véhicule :</strong>
                                <?= $marque ?> <?= $modele ?>
                            </p>

                            <p>
                                <i class="fas fa-users text-primary me-2"></i>
                                <strong>Places disponibles :</strong>
                                <?= (int)($trajet['nbPlacesDisponibles'] ?? 0) ?>
                            </p>

                            <p>
                                <i class="fas fa-money-bill-wave text-primary me-2"></i>
                                <strong>Prix :</strong>
                                <?= htmlspecialchars(
                                    (string)($trajet['prix'] ?? '0'),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                                DT
                            </p>

                            <hr>

                            <!-- Détail du score -->
                            <h6 class="fw-bold mb-3">
                                Détail de compatibilité
                            </h6>

                            <p class="mb-2">
                                Départ :
                                <?= (int)($details['depart'] ?? 0) ?>/35
                            </p>

                            <p class="mb-2">
                                Arrivée :
                                <?= (int)($details['arrivee'] ?? 0) ?>/35
                            </p>

                            <p class="mb-2">
                                Date :
                                <?= (int)($details['date'] ?? 0) ?>/20
                            </p>

                            <p class="mb-3">
                                Places :
                                <?= (int)($details['places'] ?? 0) ?>/10
                            </p>

                            <!-- Barre de compatibilité -->
                            <div class="progress mb-4" style="height: 10px;">

                                <div
                                    class="progress-bar bg-success"
                                    role="progressbar"
                                    style="width: <?= max(0, min(100, $score)) ?>%;"
                                    aria-valuenow="<?= $score ?>"
                                    aria-valuemin="0"
                                    aria-valuemax="100">
                                </div>

                            </div>

                            <!-- Détail -->
                            <a
                                href="index.php?page=detail-trajet&id=<?= (int)$trajet['idTrip'] ?>"
                                class="btn btn-outline-primary w-100">

                                <i class="fas fa-eye me-2"></i>
                                Voir les détails du trajet

                            </a>

                        </div>
                    </div>
                </div>

            <?php endforeach; ?>

        </div>

    <?php elseif ($rechercheEffectuee && !$erreur): ?>

        <div class="alert alert-warning text-center p-4">

            <i class="fas fa-info-circle fa-2x mb-3"></i>

            <h5>Aucun trajet compatible trouvé</h5>

            <p class="mb-0">
                Essayez une autre date ou vérifiez les lieux de départ et d'arrivée.
            </p>

        </div>

    <?php endif; ?>

</div>
