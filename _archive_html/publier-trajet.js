const form = document.getElementById('formTrajet');
const zoneArrets = document.getElementById('arrets');
const btnArret = document.getElementById('btnArret');
const idEdit = new URLSearchParams(window.location.search).get('id');

function majBouton() { btnArret.style.display = zoneArrets.children.length >= 5 ? 'none' : ''; }
function ajouterArret(lieu, heure) {
  if (zoneArrets.children.length >= 5) return;
  const d = document.createElement('div');
  d.className = 'arret-ligne';
  d.innerHTML = '<input type="text" name="arretLieu[]" placeholder="Lieu de l’arrêt"><input type="time" name="arretHeure[]">' +
                '<button type="button" class="btn btn-sm btn-danger">✕</button>';
  d.children[0].value = lieu || '';
  d.children[1].value = heure || '';
  d.querySelector('button').addEventListener('click', () => { d.remove(); majBouton(); });
  zoneArrets.appendChild(d);
  majBouton();
}
btnArret.addEventListener('click', () => ajouterArret());

function refuser(texte) { afficherMessage('erreur', texte); form.style.display = 'none'; }

// Accès : connecté + rôle Conducteur ; en mode modification, on charge le trajet
sessionPromise.then(async s => {
  if (!s.ok) { window.location.href = 'connexion.html'; return; }
  if (!estConducteur(s.roles)) { refuser('Cette page est réservée aux conducteurs.'); return; }
  if (!idEdit) return;

  const r = await apiTrajet('detail&id=' + encodeURIComponent(idEdit));
  if (!r.ok || !r.estProprietaire) { refuser(r.ok ? 'Ce trajet ne vous appartient pas.' : r.message); return; }
  const t = r.trajet;
  document.getElementById('titre').textContent = 'Modifier le trajet';
  form.elements.idTrajet.value = t.idTrajet;
  form.elements.lieuDepart.value = t.lieuDepart;
  form.elements.lieuArrivee.value = t.lieuArrivee;
  form.elements.dateDepart.value = t.dateDepart.replace(' ', 'T').slice(0, 16);
  form.elements.dateArrivee.value = t.dateArrivee ? t.dateArrivee.replace(' ', 'T').slice(0, 16) : '';
  form.elements.prix.value = parseFloat(t.prix);
  form.elements.nbPlacesDisponibles.value = t.nbPlacesDisponibles;
  form.elements.description.value = t.description || '';
  r.arrets.forEach(a => ajouterArret(a.lieuArret, a.heurePassage));
});

// Validation côté client (le PHP revérifie tout)
function verifier() {
  const g = n => form.elements[n].value.trim();
  if (g('lieuDepart') === '' || g('lieuArrivee') === '') return 'Départ et arrivée obligatoires.';
  if (g('lieuDepart').toLowerCase() === g('lieuArrivee').toLowerCase()) return 'Le départ et l’arrivée doivent être différents.';
  if (g('dateDepart') === '') return 'Date et heure de départ obligatoires.';
  if (new Date(g('dateDepart')) <= new Date()) return 'La date de départ doit être dans le futur.';
  if (g('dateArrivee') !== '' && new Date(g('dateArrivee')) <= new Date(g('dateDepart'))) return 'L’arrivée doit être après le départ.';
  if (g('prix') === '' || Number(g('prix')) < 0 || Number(g('prix')) > 999) return 'Prix invalide (0 à 999 DT).';
  const p = Number(g('nbPlacesDisponibles'));
  if (!Number.isInteger(p) || p < 1 || p > 8) return 'Nombre de places invalide (1 à 8).';
  for (const l of zoneArrets.children) {
    const lieu = l.children[0].value.trim(), heure = l.children[1].value;
    if ((lieu === '') !== (heure === '')) return 'Chaque arrêt doit avoir un lieu et une heure.';
  }
  return '';
}

form.addEventListener('submit', async e => {
  e.preventDefault();
  const err = document.getElementById('erreurJs');
  err.textContent = verifier();
  if (err.textContent) return;
  const r = await apiTrajet('enregistrer', new FormData(form));
  if (r.ok) window.location.href = 'mes-trajets.html?ok=' + (form.elements.idTrajet.value ? 'modifie' : 'publie');
  else err.textContent = r.message;
});
