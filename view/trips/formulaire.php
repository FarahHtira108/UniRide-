
<div class="page-large">

    <div class="trip-entete">
        <div>
            <h1><?= $mode === 'creation' ? 'Publier un trajet' : 'Modifier le trajet' ?></h1>
            <p class="sous-titre-gauche">Renseignez les informations de votre déplacement.</p>
        </div>

        <a class="btn btn-gris" href="index.php?page=mes-trajets">Mes trajets</a>
    </div>

    <?php if ($erreur): ?>
        <div class="alert alert-erreur"><?= e($erreur) ?></div>
    <?php endif; ?>

    <?php if (!$vehicules): ?>

        <div class="trip-vide">
            <h3>Aucun véhicule disponible</h3>
            <p>
                Pour publier un trajet, votre compte doit avoir au moins un véhicule
                enregistré dans la table <b>vehicule</b> avec votre <b>idUser</b>.
            </p>
            <p>
                La gestion des véhicules est liée à ce module : demandez à votre
                collègue de terminer l’ajout du véhicule ou ajoutez-en un depuis son module.
            </p>
        </div>

    <?php else: ?>

        <form class="form-carte" method="post" action="">

            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

            <div class="trip-infos">

                <div class="field">
                    <label for="idVehicule">Véhicule *</label>

                    <select id="idVehicule" name="idVehicule" required>
                        <option value="">Choisir mon véhicule</option>

                        <?php foreach ($vehicules as $v): ?>
                            <option
                                value="<?= (int)$v['idVehicule'] ?>"
                                <?= (string)($d['idVehicule'] ?? '') === (string)$v['idVehicule'] ? 'selected' : '' ?>
                            >
                                <?= e($v['marque'].' '.$v['modele'].' — '.$v['immatriculation'].' ('.$v['nbPlaces'].' places)') ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="field">
                    <label for="lieuDepart">Lieu de départ *</label>
                    <input
                        id="lieuDepart"
                        name="lieuDepart"
                        maxlength="200"
                        required
                        value="<?= e($d['lieuDepart'] ?? '') ?>"
                        placeholder="Ex : Manzel Temime"
                    >
                </div>

                <div class="field">
                    <label for="lieuArrivee">Lieu d’arrivée *</label>
                    <input
                        id="lieuArrivee"
                        name="lieuArrivee"
                        maxlength="200"
                        required
                        value="<?= e($d['lieuArrivee'] ?? '') ?>"
                        placeholder="Ex : Ariana Soghra"
                    >
                </div>

                <div class="field">
                    <label for="dateDepart">Date de départ *</label>
                    <input
                        id="dateDepart"
                        type="date"
                        name="dateDepart"
                        min="<?= date('Y-m-d') ?>"
                        required
                        value="<?= e($d['dateDepart'] ?? '') ?>"
                    >
                </div>

                <div class="field">
                    <label for="dateArrivee">Date d’arrivée *</label>
                    <input
                        id="dateArrivee"
                        type="date"
                        name="dateArrivee"
                        min="<?= date('Y-m-d') ?>"
                        required
                        value="<?= e($d['dateArrivee'] ?? '') ?>"
                    >
                </div>

                <div class="field">
                    <label for="prix">Prix par place (DT) *</label>
                    <input
                        id="prix"
                        type="number"
                        name="prix"
                        min="0"
                        step="0.5"
                        required
                        value="<?= e($d['prix'] ?? '') ?>"
                    >
                </div>

                <div class="field">
                    <label for="nbPlacesDisponibles">Places disponibles *</label>
                    <input
                        id="nbPlacesDisponibles"
                        type="number"
                        name="nbPlacesDisponibles"
                        min="1"
                        required
                        value="<?= e($d['nbPlacesDisponibles'] ?? '') ?>"
                    >
                </div>

                <div class="field">
                    <label for="statut">Statut</label>
                    <select id="statut" name="statut">
                        <option value="en_ligne" <?= ($d['statut'] ?? '') === 'en_ligne' ? 'selected' : '' ?>>
                            En ligne
                        </option>

                        <option value="annule" <?= ($d['statut'] ?? '') === 'annule' ? 'selected' : '' ?>>
                            Annulé
                        </option>
                    </select>
                </div>

            </div>

            <!-- DESCRIPTION AVEC IA -->

            <div class="field">

                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">

                    <label for="description">
                        Description (200 caractères maximum)
                    </label>

                    <button
                        type="button"
                        class="btn btn-gris btn-sm"
                        id="generer-description"
                    >
                        ✨ Générer avec l'IA
                    </button>

                </div>

                <textarea
                    id="description"
                    name="description"
                    maxlength="200"
                    rows="3"
                    placeholder="Décrivez votre trajet..."
                ><?= e($d['description'] ?? '') ?></textarea>

                <small id="compteur-description">
                    <?= mb_strlen($d['description'] ?? '') ?> / 200 caractères
                </small>

                <p
                    id="message-ia"
                    role="status"
                    aria-live="polite"
                    style="margin-top:8px;"
                ></p>

            </div>

            <!-- ARRÊTS INTERMÉDIAIRES -->

            <h3 class="trip-sous-titre">Arrêts intermédiaires (facultatif)</h3>

            <div id="arrets-container">

                <?php foreach (($d['arrets'] ?? []) as $a): ?>

                    <div class="arret-ligne">

                        <input
                            name="arretLieu[]"
                            placeholder="Lieu de l’arrêt"
                            value="<?= e($a['lieuStop'] ?? $a['lieu'] ?? '') ?>"
                        >

                        <input
                            type="time"
                            name="arretHeure[]"
                            value="<?= e(substr($a['heurePassage'] ?? $a['heure'] ?? '', 0, 5)) ?>"
                        >

                        <button
                            type="button"
                            class="btn btn-sm btn-danger"
                            onclick="this.parentElement.remove()"
                        >
                            Retirer
                        </button>

                    </div>

                <?php endforeach; ?>

            </div>

            <button
                type="button"
                class="btn btn-gris btn-sm"
                id="ajouter-arret"
            >
                ＋ Ajouter un arrêt
            </button>

            <div class="actions-ligne" style="margin-top:22px;">

                <button class="btn" type="submit">
                    <?= $mode === 'creation' ? 'Publier le trajet' : 'Enregistrer les modifications' ?>
                </button>

                <a class="btn btn-gris" href="index.php?page=mes-trajets">
                    Annuler
                </a>

            </div>

        </form>

    <?php endif; ?>

</div>

<script>
// Ajouter un arrêt
document.getElementById('ajouter-arret')?.addEventListener('click', () => {

    const ligne = document.createElement('div');
    ligne.className = 'arret-ligne';

    ligne.innerHTML = `
        <input name="arretLieu[]" placeholder="Lieu de l’arrêt">
        <input type="time" name="arretHeure[]">
        <button type="button" class="btn btn-sm btn-danger">Retirer</button>
    `;

    ligne.querySelector('button').addEventListener('click', () => {
        ligne.remove();
    });

    document.getElementById('arrets-container').appendChild(ligne);
});


// Compteur de caractères
const description = document.getElementById('description');
const compteur = document.getElementById('compteur-description');

description?.addEventListener('input', () => {
    compteur.textContent = description.value.length + ' / 200 caractères';
});


// Génération de description avec IA
document.getElementById('generer-description')?.addEventListener('click', async () => {

    const bouton = document.getElementById('generer-description');
    const message = document.getElementById('message-ia');

    const depart = document.getElementById('lieuDepart').value.trim();
    const arrivee = document.getElementById('lieuArrivee').value.trim();
    const date = document.getElementById('dateDepart').value;

    if (!depart || !arrivee || !date) {
        message.textContent = 'Veuillez remplir le départ, l’arrivée et la date.';
        message.style.color = '#dc3545';
        return;
    }

    bouton.disabled = true;
    bouton.textContent = '⏳ Génération en cours...';

    message.textContent = 'L’intelligence artificielle prépare votre description...';
    message.style.color = '#666';

    try {

        const donnees = new FormData();

        donnees.append('csrf', document.querySelector('input[name="csrf"]').value);
        donnees.append('lieuDepart', depart);
        donnees.append('lieuArrivee', arrivee);
        donnees.append('dateDepart', date);

        const reponse = await fetch('index.php?page=generer-description', {
            method: 'POST',
            body: donnees
        });

        const resultat = await reponse.json();

        if (!reponse.ok || !resultat.success) {
            throw new Error(resultat.message || 'Erreur lors de la génération.');
        }

        description.value = resultat.description;
        description.dispatchEvent(new Event('input'));

        message.textContent = '✓ Description générée. Vous pouvez la modifier avant de publier.';
        message.style.color = '#198754';

    } catch (erreur) {

        message.textContent = erreur.message;
        message.style.color = '#dc3545';

    } finally {

        bouton.disabled = false;
        bouton.textContent = '✨ Générer avec l\'IA';

    }

});
</script>
