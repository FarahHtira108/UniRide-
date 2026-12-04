
const V_URL = '../../controleurs/VehiculeController.php?action=';
let vCsrf = '';
let vehicules = [];

async function apiVehicule(action, fd) {
  if (fd && vCsrf) fd.append('csrf', vCsrf);
  try {
    const rep = await fetch(V_URL + action, fd ? { method: 'POST', body: fd } : { method: 'GET' });
    const txt = await rep.text();
    try {
      const j = JSON.parse(txt);
      if (j.csrf) vCsrf = j.csrf;
      return j;
    } catch (e) {
      return { ok: false, message: 'Erreur PHP : ' + txt.substring(0, 150) };
    }
  } catch (e) {
    return { ok: false, message: 'Serveur injoignable. Vérifiez Apache et MySQL.' };
  }
}

const STATUTS = ['disponible', 'indisponible', 'en_maintenance'];
const libelle = (s) => String(s).replace(/_/g, ' ');

async function charger() {
  const r = await apiVehicule('admin_vehicules');
  if (!r.ok) { afficherMessage('erreur', r.message); return; }
  vehicules = r.vehicules;
  document.getElementById('sTotal').textContent = r.stats.total;
  document.getElementById('sDispo').textContent = r.stats.disponibles;
  document.getElementById('sMaint').textContent = r.stats.maintenance;
  document.getElementById('corps').innerHTML = vehicules.length ? vehicules.map((v) => `<tr>
    <td>${esc(v.idVehicule)}</td>
    <td><span class="plaque">${esc(v.immatriculation)}</span></td>
    <td><b>${esc(v.marque)} ${esc(v.modele)}</b> (${esc(v.annee)})</td>
    <td>${esc(v.proprietaire)}</td>
    <td><select data-id="${esc(v.idVehicule)}" class="sel-statut">${STATUTS.map((s) =>
      `<option value="${s}" ${s === v.statut ? 'selected' : ''}>${libelle(s)}</option>`).join('')}</select></td>
    <td><div class="actions-ligne">
      <button class="btn btn-sm" data-act="statut" data-id="${esc(v.idVehicule)}">Mettre à jour</button>
      <button class="btn btn-sm btn-danger" data-act="supprimer" data-id="${esc(v.idVehicule)}">Supprimer</button>
    </div></td></tr>`).join('') : '<tr><td colspan="6" class="vide">Aucun véhicule.</td></tr>';
}

document.getElementById('corps').addEventListener('click', async (e) => {
  const b = e.target.closest('button');
  if (!b) return;
  const v = vehicules.find((x) => x.idVehicule == b.dataset.id);
  if (!v) return;
  const fd = new FormData();
  fd.append('idVehicule', v.idVehicule);
  if (b.dataset.act === 'statut') {
    fd.append('statut', document.querySelector('.sel-statut[data-id="' + v.idVehicule + '"]').value);
    const r = await apiVehicule('admin_statut', fd);
    afficherMessage(r.ok ? 'succes' : 'erreur', r.message);
    if (r.ok) charger();
  }
  if (b.dataset.act === 'supprimer' && confirm('Supprimer le véhicule « ' + v.marque + ' ' + v.modele + ' » ?')) {
    const r = await apiVehicule('admin_supprimer', fd);
    afficherMessage(r.ok ? 'succes' : 'erreur', r.message);
    if (r.ok) charger();
  }
});

gardePromise.then((g) => {
  if (!g.ok) return;
  apiVehicule('acces').then(() => charger());
});
