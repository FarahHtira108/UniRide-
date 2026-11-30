const idTrajet = new URLSearchParams(window.location.search).get('id');

(async () => {
  const r = await apiTrajet('detail&id=' + encodeURIComponent(idTrajet || 0));
  if (!r.ok) { afficherMessage('erreur', r.message); return; }
  const t = r.trajet, etat = etatTrajet(t);

  const arrets = r.arrets.length
    ? '<ul class="arrets-liste">' + r.arrets.map(a => `<li><b>${esc(a.heurePassage)}</b> — ${esc(a.lieuArret)}</li>`).join('') + '</ul>'
    : '<p class="trip-meta">Aucun arrêt intermédiaire.</p>';

  // Le bouton « Réserver » sera relié au module Réservations
  const action = r.estProprietaire
    ? (t.statut === 'en_ligne' && dansLeFutur(t.dateDepart) ? `<a class="btn btn-block" href="publier-trajet.html?id=${t.idTrajet}">Modifier mon trajet</a>` : '')
    : '<button class="btn btn-block" id="btnReserver" type="button" disabled style="opacity:.6;cursor:not-allowed">Réservation bientôt disponible</button>';

  document.getElementById('detail').innerHTML = `<div class="form-box" style="max-width:none">
    <h2>${esc(t.lieuDepart)} → ${esc(t.lieuArrivee)}</h2>
    <span class="badge ${etat.classe}">${etat.texte}</span>
    <div class="trip-infos">
      <div><small>Départ</small><b>${fmtDate(t.dateDepart)}</b></div>
      <div><small>Arrivée estimée</small><b>${t.dateArrivee ? fmtDate(t.dateArrivee) : '—'}</b></div>
      <div><small>Conducteur</small><b>${esc(t.conducteur)}</b></div>
      <div><small>Places disponibles</small><b>${t.nbPlacesDisponibles}</b></div>
      <div><small>Prix par place</small><b class="trip-prix" style="font-size:1.2rem">${fmtPrix(t.prix)}</b></div>
    </div>
    ${t.description ? `<h4 class="trip-sous-titre">Description</h4><p>${esc(t.description)}</p>` : ''}
    <h4 class="trip-sous-titre">Arrêts</h4>${arrets}
    <div style="margin-top:22px">${action}</div>
  </div>`;
})();
