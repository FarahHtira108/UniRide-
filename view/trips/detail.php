
<div class="page-large">
    <div class="trip-entete">
        <div>
            <h1>
                <?= e($trip['lieuDepart']) ?>
                →
                <?= e($trip['lieuArrivee']) ?>
            </h1>
            <p class="sous-titre-gauche">Détails du trajet UniRide</p>
        </div>

        <a class="btn btn-gris" href="index.php?page=trips">
            Retour aux trajets
        </a>
    </div>

    <div class="form-carte">

        <div class="trip-infos">
            <div>
                <small>Date de départ</small>
                <b><?= e(date('d/m/Y', strtotime($trip['dateDepart']))) ?></b>
            </div>

            <div>
                <small>Date d’arrivée</small>
                <b><?= e(date('d/m/Y', strtotime($trip['dateArrivee']))) ?></b>
            </div>

            <div>
                <small>Prix par place</small>
                <b><?= e(prixFr($trip['prix'])) ?></b>
            </div>

            <div>
                <small>Places disponibles</small>
                <b><?= (int)$trip['nbPlacesDisponibles'] ?></b>
            </div>

            <div>
                <small>Conducteur</small>
                <b><?= e($trip['prenom'].' '.$trip['nom']) ?></b>
            </div>

            <div>
                <small>Véhicule</small>
                <b><?= e($trip['marque'].' '.$trip['modele'].' · '.$trip['couleur']) ?></b>
            </div>

            <div>
                <small>Type du véhicule</small>
                <b><?= e($trip['typeVehicule']) ?></b>
            </div>

            <div>
                <small>Statut</small>
                <b><?= e($trip['statut']) ?></b>
            </div>
        </div>

        <h3 class="trip-sous-titre">Description</h3>
        <p><?= e($trip['description'] ?: 'Aucune description.') ?></p>

        <?php if ($arrets): ?>
            <h3 class="trip-sous-titre">Arrêts intermédiaires</h3>
            <ol>
                <?php foreach ($arrets as $a): ?>
                    <li>
                        <?= e($a['lieuStop']) ?> —
                        <?= e(substr($a['heurePassage'], 0, 5)) ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>


        <!-- Messages de réservation -->
        <?php if (isset($_GET['reservation'])): ?>

            <?php if ($_GET['reservation'] === 'success'): ?>
                <div class="message-succes">
                    Votre réservation a été enregistrée avec succès !
                </div>
            <?php else: ?>
                <div class="message-erreur">
                    Réservation impossible. Vérifiez les places disponibles
                    ou si vous avez déjà réservé ce trajet.
                </div>
            <?php endif; ?>

        <?php endif; ?>


        <!-- Formulaire de réservation -->
        <?php if (
            !empty($utilisateur) &&
            (int)$utilisateur['idUser'] !== (int)$trip['idUser'] &&
            $trip['statut'] === 'en_ligne' &&
            (int)$trip['nbPlacesDisponibles'] > 0 &&
            $trip['dateDepart'] >= date('Y-m-d')
        ): ?>

            <div class="reservation-section" style="margin-top:25px">

                <h3 class="trip-sous-titre">Réserver ce trajet</h3>

                <form method="POST" action="index.php?page=reserver-trajet">

                    <input
                        type="hidden"
                        name="idTrip"
                        value="<?= (int)$trip['idTrip'] ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= e($csrf) ?>"
                    >

                    <label for="nbPlaces">Nombre de places</label>

                    <input
                        type="number"
                        id="nbPlaces"
                        name="nbPlaces"
                        min="1"
                        max="<?= (int)$trip['nbPlacesDisponibles'] ?>"
                        value="1"
                        required
                    >

                    <p>
                        Prix par place :
                        <strong><?= e(prixFr($trip['prix'])) ?></strong>
                    </p>

                    <button type="submit" class="btn">
                        Réserver maintenant
                    </button>

                </form>

            </div>

        <?php elseif (empty($utilisateur)): ?>

            <p>
                <a href="view/connexion.html">Connectez-vous</a>
                pour réserver ce trajet.
            </p>

        <?php elseif ((int)$utilisateur['idUser'] === (int)$trip['idUser']): ?>

            <p>Vous êtes le conducteur de ce trajet.</p>

        <?php elseif ((int)$trip['nbPlacesDisponibles'] <= 0): ?>

            <p>Ce trajet est complet.</p>

        <?php endif; ?>


        <!-- Actions du conducteur -->
        <?php if ($peutGerer): ?>

            <div class="actions-ligne" style="margin-top:20px">

                <a class="btn btn-gris"
                   href="index.php?page=modifier-trajet&id=<?= (int)$trip['idTrip'] ?>">
                    Modifier
                </a>

                <a class="btn btn-gris"
                   href="index.php?page=mes-trajets">
                    Mes trajets
                </a>

            </div>

        <?php endif; ?>

    </div>
</div>
