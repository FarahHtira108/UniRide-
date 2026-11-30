// Back office : gestion des trajets (admin.js fournit esc, afficherMessage et gardePromise)
async function apiT(action, data) {
  const options = data ? { method: 'POST', body: data } : { method: 'GET' };
  try {
    const reponse = await fetch('../controleurs/TrajetController.php?action=' + action, options);
    const texte = await reponse.text();
    try { return JSON.parse(texte); }
    catch (e) { return { ok: false, message: 'Erreur PHP : ' + texte.substring(0, 150) }; }
  } catch (e) {
    return { ok: false, message: 'Serveur injoignable. Vérifiez Apache et MySQL.' };
  }
}
function fmt(s) {
  const m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(s || '');
  return m ? m[3] + '/' + m[2] + '/' + m[1] + ' ' + m[4] + ':' + m[5] : '';
}

async function charger() {
  const q = document.getElementById('recherche').value.trim();
  const st = document.getElementById('filtreStatut').value;
  const r = await apiT('admin_liste&q=' + encodeURIComponent(q) + '&statut=' + st);
  if (!r.ok) { afficherMessage('erreur', r.message); return; }
  document.getElementById('compteur').textContent = r.trajets.length + ' trajet(s)';
  document.getElementById('corps').innerHTML = r.trajets.length ? r.trajets.map(t => {
    const enLigne = t.statut === 'en_ligne';
    return `<tr>
      <td>${t.idTrajet}</td>
      <td><b>${esc(t.lieuDepart)} → ${esc(t.lieuArrivee)}</b></td>
      <td>${esc(t.conducteur)}<br><small>${esc(t.email)}</small></td>
      <td>${fmt(t.dateDepart)}</td>
      <td>${esc(t.prix)} DT</td>
      <td>${t.nbPlacesDisponibles}</td>
      <td><span class="badge badge-${enLigne ? 'actif' : 'inactif'}">${enLigne ? 'En ligne' : 'Annulé'}</span></td>
      <td><div class="actions-ligne">
        <a class="btn btn-sm" href="trajet.html?id=${t.idTrajet}" target="_blank">Voir</a>
        <button class="btn btn-sm btn-gris" data-act="statut" data-id="${t.idTrajet}" data-statut="${enLigne ? 'annule' : 'en_ligne'}">${enLigne ? 'Annuler' : 'Réactiver'}</button>
        <button class="btn btn-sm btn-danger" data-act="supprimer" data-id="${t.idTrajet}">Supprimer</button>
      </div></td></tr>`;
  }).join('') : '<tr><td colspan="8" class="vide">Aucun trajet trouvé.</td></tr>';
}

document.getElementById('corps').addEventListener('click', async e => {
  const b = e.target.closest('button[data-act]');
  if (!b) return;
  const fd = new FormData();
  fd.append('idTrajet', b.dataset.id);
  let action;
  if (b.dataset.act === 'supprimer') {
    if (!confirm('Supprimer définitivement ce trajet ?')) return;
    action = 'admin_supprimer';
  } else {
    fd.append('statut', b.dataset.statut);
    action = 'admin_statut';
  }
  const r = await apiT(action, fd);
  afficherMessage(r.ok ? 'succes' : 'erreur', r.message);
  if (r.ok) charger();
});

let minuteur;
document.getElementById('recherche').addEventListener('input', () => { clearTimeout(minuteur); minuteur = setTimeout(charger, 300); });
document.getElementById('filtreStatut').addEventListener('change', charger);

gardePromise.then(g => { if (g.ok) charger(); });
