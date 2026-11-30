const form = document.getElementById('formRecherche');
const zone = document.getElementById('resultats');

function carte(t) {
  return `<div class="trip-card">
    <div>
      <div class="trip-route">${esc(t.lieuDepart)} → ${esc(t.lieuArrivee)}</div>
      <div class="trip-meta">📅 ${fmtDate(t.dateDepart)} · 👤 ${esc(t.conducteur)} · 💺 ${t.nbPlacesDisponibles} place(s)</div>
    </div>
    <div class="trip-prix">${fmtPrix(t.prix)}<small>par place</small></div>
    <a class="btn" href="trajet.html?id=${t.idTrajet}">Détails</a>
  </div>`;
}

async function chercher() {
  const r = await apiTrajet('liste&' + new URLSearchParams(new FormData(form)).toString());
  if (!r.ok) { afficherMessage('erreur', r.message); return; }
  document.getElementById('message').style.display = 'none';
  document.getElementById('compteur').textContent = r.trajets.length + ' trajet(s) trouvé(s)';
  zone.innerHTML = r.trajets.length ? r.trajets.map(carte).join('')
    : '<div class="trip-vide">Aucun trajet trouvé. Modifiez vos critères de recherche.</div>';
}

form.addEventListener('submit', e => { e.preventDefault(); chercher(); });

// Préremplissage depuis l'URL (ex : trajets.html?depart=Tunis&arrivee=ESPRIT)
const q = new URLSearchParams(window.location.search);
['depart', 'arrivee', 'date', 'prixMax'].forEach(k => { if (q.get(k)) form.elements[k].value = q.get(k); });
chercher();
