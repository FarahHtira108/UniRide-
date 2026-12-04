// Back-office réservations & paiements (le contrôle admin est refait par le PHP à chaque appel)
const R_URL = '../../controleurs/ReservationController.php?action=';
const P_URL = '../../controleurs/PaiementController.php?action=';
let aCsrf = '';
let reservations = [];
let paiements = [];

async function appel(url, action, fd) {
  if (fd && aCsrf) fd.append('csrf', aCsrf);
  try {
    const rep = await fetch(url + action, fd ? { method: 'POST', body: fd } : { method: 'GET' });
    const txt = await rep.text();
    try {
      const j = JSON.parse(txt);
      if (j.csrf) aCsrf = j.csrf;
      return j;
    } catch (e) {
      return { ok: false, message: 'Erreur PHP : ' + txt.substring(0, 150) };
    }
  } catch (e) {
    return { ok: false, message: 'Serveur injoignable. Vérifiez Apache et MySQL.' };
  }
}
const apiReservation = (a, fd) => appel(R_URL, a, fd);
const apiPaiement = (a, fd) => appel(P_URL, a, fd);

const STATUTS_RES = ['en_attente', 'confirmee', 'annulee'];
const STATUTS_PAY = ['paye', 'rembourse', 'echoue'];
const libelle = (s) => String(s).replace(/_/g, ' ');
const options = (liste, courant) => liste.map((s) =>
  `<option value="${s}" ${s === courant ? 'selected' : ''}>${libelle(s)}</option>`).join('');

async function charger() {
  const r = await apiReservation('admin_reservations');
  if (!r.ok) { afficherMessage('erreur', r.message); return; }
  reservations = r.reservations;
  document.getElementById('sTotal').textContent = r.stats.total;
  document.getElementById('sAttente').textContent = r.stats.enAttente;
  document.getElementById('sConfirmees').textContent = r.stats.confirmees;
  document.getElementById('corpsRes').innerHTML = reservations.length ? reservations.map((x) => `<tr>
    <td>${esc(x.idReservation)}</td>
    <td>${esc(x.client)}</td>
    <td><b>${esc(x.trajet)}</b><br><small>${esc(x.dateDepart)}</small></td>
    <td>${esc(x.nbPlaces)}</td>
    <td>${esc(Number(x.montantTotal).toFixed(2))} DT</td>
    <td>${x.statutPaiement ? `<span class="etat etat-${esc(x.statutPaiement)}">${esc(libelle(x.statutPaiement))}</span>` : '–'}</td>
    <td><select data-id="${esc(x.idReservation)}" class="sel-res">${options(STATUTS_RES, x.statut)}</select></td>
    <td><div class="actions-ligne">
      <button class="btn btn-sm" data-act="statut" data-id="${esc(x.idReservation)}">Mettre à jour</button>
      <button class="btn btn-sm btn-danger" data-act="supprimer" data-id="${esc(x.idReservation)}">Supprimer</button>
    </div></td></tr>`).join('') : '<tr><td colspan="8" class="vide">Aucune réservation.</td></tr>';

  const p = await apiPaiement('admin_paiements');
  if (!p.ok) { afficherMessage('erreur', p.message); return; }
  paiements = p.paiements;
  document.getElementById('sEncaisse').textContent = Number(p.stats.encaisse).toFixed(2);
  document.getElementById('corpsPay').innerHTML = paiements.length ? paiements.map((x) => `<tr>
    <td>${esc(x.idPaiement)}</td>
    <td>#${esc(x.idReservation)}</td>
    <td>${esc(x.client)}</td>
    <td>${esc(x.trajet)}</td>
    <td>${esc(Number(x.montant).toFixed(2))} DT</td>
    <td>${esc(x.datePaiement)}</td>
    <td>${esc(x.modePaiement)}</td>
    <td><select data-id="${esc(x.idPaiement)}" class="sel-pay">${options(STATUTS_PAY, x.statut)}</select></td>
    <td><div class="actions-ligne">
      <button class="btn btn-sm" data-act="pstatut" data-id="${esc(x.idPaiement)}">Mettre à jour</button>
      <button class="btn btn-sm btn-danger" data-act="psupprimer" data-id="${esc(x.idPaiement)}">Supprimer</button>
    </div></td></tr>`).join('') : '<tr><td colspan="9" class="vide">Aucun paiement.</td></tr>';
}

document.querySelector('.contenu').addEventListener('click', async (e) => {
  const b = e.target.closest('button[data-act]');
  if (!b) return;
  const id = b.dataset.id;
  const fd = new FormData();
  let r;
  if (b.dataset.act === 'statut') {
    fd.append('idReservation', id);
    fd.append('statut', document.querySelector('.sel-res[data-id="' + id + '"]').value);
    r = await apiReservation('admin_statut', fd);
  } else if (b.dataset.act === 'supprimer') {
    if (!confirm('Supprimer la réservation #' + id + ' et ses paiements ?')) return;
    fd.append('idReservation', id);
    r = await apiReservation('admin_supprimer', fd);
  } else if (b.dataset.act === 'pstatut') {
    fd.append('idPaiement', id);
    fd.append('statut', document.querySelector('.sel-pay[data-id="' + id + '"]').value);
    r = await apiPaiement('admin_statut', fd);
  } else if (b.dataset.act === 'psupprimer') {
    if (!confirm('Supprimer le paiement #' + id + ' ?')) return;
    fd.append('idPaiement', id);
    r = await apiPaiement('admin_supprimer', fd);
  }
  if (r) {
    afficherMessage(r.ok ? 'succes' : 'erreur', r.message);
    charger();
  }
});

gardePromise.then((g) => {
  if (!g.ok) return;
  apiReservation('acces').then(() => charger());
});
