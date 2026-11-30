const zone = document.getElementById('liste');

function carte(t) {
  const etat = etatTrajet(t);
  const actif = t.statut === 'en_ligne' && dansLeFutur(t.dateDepart);
  return `<div class="trip-card">
    <div>
      <div class="trip-route">${esc(t.lieuDepart)} → ${esc(t.lieuArrivee)} <span class="badge ${etat.classe}">${etat.texte}</span></div>
      <div class="trip-meta">📅 ${fmtDate(t.dateDepart)} · 💺 ${t.nbPlacesDisponibles} place(s) · 📍 ${t.nbArrets} arrêt(s)</div>
    </div>
    <div class="trip-prix">${fmtPrix(t.prix)}<small>par place</small></div>
    <div class="actions-ligne">
      <a class="btn btn-sm" href="trajet.html?id=${t.idTrajet}">Voir</a>
      ${actif ? `<a class="btn btn-sm btn-gris" href="publier-trajet.html?id=${t.idTrajet}">Modifier</a>
      <button class="btn btn-sm btn-gris" data-act="annuler" data-id="${t.idTrajet}">Annuler</button>` : ''}
      <button class="btn btn-sm btn-danger" data-act="supprimer" data-id="${t.idTrajet}">Supprimer</button>
    </div>
  </div>`;
}

async function charger() {
  const r = await apiTrajet('mes_trajets');
  if (!r.ok) {
    if (r.code === 'connexion') { window.location.href = 'connexion.html'; return; }
    if (r.code === 'interdit') {
      zone.innerHTML = '<div class="trip-vide">Cette page est réservée aux <b>conducteurs</b>.<br>Demandez à un administrateur de vous ajouter le rôle Conducteur.</div>';
      document.querySelector('.trip-entete .btn').style.display = 'none';
      return;
    }
    afficherMessage('erreur', r.message); return;
  }
  zone.innerHTML = r.trajets.length ? r.trajets.map(carte).join('')
    : '<div class="trip-vide">Vous n’avez encore publié aucun trajet.</div>';
}

zone.addEventListener('click', async e => {
  const b = e.target.closest('button[data-act]');
  if (!b) return;
  if (b.dataset.act === 'annuler' && !confirm('Annuler ce trajet ?')) return;
  if (b.dataset.act === 'supprimer' && !confirm('Supprimer définitivement ce trajet ?')) return;
  const fd = new FormData();
  fd.append('idTrajet', b.dataset.id);
  const r = await apiTrajet(b.dataset.act, fd);
  afficherMessage(r.ok ? 'succes' : 'erreur', r.message);
  if (r.ok) charger();
});

const ok = new URLSearchParams(window.location.search).get('ok');
if (ok) afficherMessage('succes', ok === 'modifie' ? 'Trajet modifié.' : 'Trajet publié.');
charger();
