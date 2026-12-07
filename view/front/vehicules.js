
const V_URL = '../../controleurs/VehiculeController.php?action=';
let vCsrf = '';
let vehicules = [];
const form = document.getElementById('formVehicule');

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

const libelle = (s) => String(s).replace(/_/g, ' ');

function remplirSelect(select, valeurs, premier) {
  select.innerHTML = '';
  if (premier) select.appendChild(new Option(premier, ''));
  valeurs.forEach((v) => select.appendChild(new Option(libelle(v), v)));
}

const photoInput = document.getElementById('photoVehicule');
const photoApercu = document.getElementById('photoApercu');

function afficherApercu(url) {
  photoApercu.innerHTML = '';
  if (url) {
    const img = document.createElement('img');
    img.src = url;
    img.alt = 'Aperçu';
    photoApercu.appendChild(img);
  } else {
    const sp = document.createElement('span');
    sp.textContent = 'Aucune photo';
    photoApercu.appendChild(sp);
  }
}

photoInput.addEventListener('change', () => {
  const f = photoInput.files[0];
  if (!f) { afficherApercu(null); return; }
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) {
    document.getElementById('erreurJs').textContent = 'Format de photo invalide (JPG, PNG ou WebP).';
    photoInput.value = '';
    afficherApercu(null);
    return;
  }
  if (f.size > 5 * 1024 * 1024) {
    document.getElementById('erreurJs').textContent = 'La photo dépasse 5 Mo.';
    photoInput.value = '';
    afficherApercu(null);
    return;
  }
  document.getElementById('erreurJs').textContent = '';
  afficherApercu(URL.createObjectURL(f));
});

// ---- Identification du véhicule par IA ----
const btnIA = document.getElementById('btnIdentifierIA');
const iaStatut = document.getElementById('iaStatut');

function statutIA(type, texte) {
  iaStatut.className = 'ia-statut' + (type ? ' ia-' + type : '');
  iaStatut.textContent = texte || '';
}

btnIA.addEventListener('click', async () => {
  const f = photoInput.files[0];
  if (!f) {
    statutIA('erreur', "Choisissez d'abord une photo du véhicule.");
    return;
  }
  const libelleBouton = btnIA.textContent;
  btnIA.disabled = true;
  btnIA.textContent = 'Analyse en cours...';
  statutIA('info', 'Analyse de la photo par l\'IA en cours...');
  const fd = new FormData();
  fd.append('photo', f);
  const r = await apiVehicule('identifier_photo', fd);
  btnIA.disabled = false;
  btnIA.textContent = libelleBouton;
  if (!r.ok) {
    statutIA('erreur', r.message);   // l'utilisateur remplit à la main
    return;
  }
  effacerErreurs(form);
  const d = r.vehicule || {};
  ['marque', 'modele', 'couleur', 'immatriculation', 'annee', 'nbPlaces']
    .forEach((c) => { if (d[c]) form.elements[c].value = d[c]; });
  if (d.typeVehicule) form.elements.typeVehicule.value = d.typeVehicule;
  statutIA(r.confiance === 'faible' ? 'alerte' : 'ok', r.message);
});

// ---- Équipements du véhicule ----
let equipements = [];   // catalogue envoyé par le serveur : [{idEquipement, libelle}]
const listeEquip = document.getElementById('listeEquipements');

function construireEquipements(liste) {
  equipements = liste || [];
  listeEquip.innerHTML = '';
  equipements.forEach((e) => {
    const lab = document.createElement('label');
    lab.className = 'role-option';
    const cb = document.createElement('input');
    cb.type = 'checkbox';
    cb.name = 'equipements[]';
    cb.value = e.idEquipement;
    const sp = document.createElement('span');
    sp.textContent = e.libelle;
    lab.append(cb, sp);
    listeEquip.appendChild(lab);
  });
  document.getElementById('champEquipements').style.display = equipements.length ? '' : 'none';
}

function cocherEquipements(ids) {
  const choisis = new Set((ids || []).map(String));
  listeEquip.querySelectorAll('input').forEach((cb) => { cb.checked = choisis.has(cb.value); });
}

function ouvrirFormulaire(v) {
  effacerErreurs(form);
  document.getElementById('erreurJs').textContent = '';
  form.reset();
  statutIA('', '');
  form.elements.idVehicule.value = v ? v.idVehicule : '';
  if (v) {
    ['marque', 'modele', 'immatriculation', 'couleur', 'annee', 'nbPlaces', 'typeVehicule', 'statut']
      .forEach((c) => (form.elements[c].value = v[c]));
  } else {
    form.elements.statut.value = 'disponible';
  }
  afficherApercu(v && v.photo ? '../../' + v.photo : null);
  cocherEquipements(v ? v.equipements : []);
  document.getElementById('titreForm').textContent = v ? 'Modifier le véhicule' : 'Ajouter un véhicule';
  document.getElementById('zoneForm').style.display = 'block';
  form.elements.marque.focus();
  document.getElementById('zoneForm').scrollIntoView({ behavior: 'smooth' });
}

function fermerFormulaire() {
  document.getElementById('zoneForm').style.display = 'none';
}

function carte(v) {
  const a = document.createElement('article');
  a.className = 'carte-v';
  let photo;
  if (v.photo) {
    photo = document.createElement('img');
    photo.className = 'photo-v';
    photo.src = '../../' + v.photo;
    photo.alt = v.marque + ' ' + v.modele;
  } else {
    photo = document.createElement('div');
    photo.className = 'photo-v-vide';
    photo.textContent = 'Pas de photo';
  }
  const plaque = document.createElement('span');
  plaque.className = 'plaque';
  plaque.textContent = v.immatriculation;
  const h = document.createElement('h3');
  h.textContent = v.marque + ' ' + v.modele;
  const meta = document.createElement('p');
  meta.className = 'meta';
  meta.textContent = [v.typeVehicule, v.couleur, v.annee, v.nbPlaces + ' places'].join(' · ');
  const equip = document.createElement('div');
  equip.className = 'equip-v';
  (v.equipements || []).forEach((id) => {
    const e = equipements.find((x) => x.idEquipement === id);
    if (!e) return;
    const b = document.createElement('span');
    b.className = 'badge badge-dark';
    b.textContent = e.libelle;
    equip.appendChild(b);
  });
  const etat = document.createElement('span');
  etat.className = 'etat etat-' + (['disponible', 'indisponible', 'en_maintenance'].includes(v.statut) ? v.statut : 'indisponible');
  etat.textContent = libelle(v.statut);
  const actions = document.createElement('div');
  actions.className = 'actions-carte';
  const bMod = document.createElement('button');
  bMod.type = 'button';
  bMod.className = 'btn-sm';
  bMod.textContent = 'Modifier';
  bMod.addEventListener('click', () => ouvrirFormulaire(v));
  const bSup = document.createElement('button');
  bSup.type = 'button';
  bSup.className = 'btn-sm btn-danger';
  bSup.textContent = 'Supprimer';
  bSup.addEventListener('click', async () => {
    if (!confirm('Supprimer le véhicule « ' + v.marque + ' ' + v.modele + ' » ?')) return;
    const fd = new FormData();
    fd.append('idVehicule', v.idVehicule);
    const r = await apiVehicule('vehicule_supprimer', fd);
    afficherMessage(r.ok ? 'succes' : 'erreur', r.message);
    if (r.ok) charger();
  });
  const bDispo = document.createElement('button');
  bDispo.type = 'button';
  bDispo.className = 'btn-sm';
  bDispo.textContent = 'Disponibilités';
  bDispo.addEventListener('click', () => ouvrirDispo(v.idVehicule));
  actions.append(bDispo, bMod, bSup);
  a.append(photo, plaque, h, meta, equip, etat, actions);
  return a;
}

async function charger() {
  const r = await apiVehicule('mes_vehicules');
  if (!r.ok) { afficherMessage('erreur', r.message); return; }
  vehicules = r.vehicules;
  const grille = document.getElementById('grille');
  grille.innerHTML = '';
  vehicules.forEach((v) => grille.appendChild(carte(v)));
  document.getElementById('vide').style.display = vehicules.length ? 'none' : 'block';
  majSelecteurDispo();
}

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  effacerErreurs(form);
  // contrôle rapide côté navigateur — le PHP revérifie tout (c'est lui qui fait foi)
  const manquants = ['marque', 'modele', 'immatriculation', 'couleur', 'annee', 'nbPlaces', 'typeVehicule']
    .filter((c) => form.elements[c].value.trim() === '');
  if (manquants.length) {
    manquants.forEach((c) => erreurChamp(form, c, 'Champ obligatoire.'));
    form.elements[manquants[0]].focus();
    return;
  }
  const r = await apiVehicule('vehicule_enregistrer', new FormData(form));
  if (r.ok) {
    afficherMessage('succes', r.message);
    fermerFormulaire();
    charger();
  } else if (r.erreurs) {
    Object.keys(r.erreurs).forEach((c) => erreurChamp(form, c, r.erreurs[c]));
  } else {
    afficherMessage('erreur', r.message);
  }
});

document.getElementById('btnNouveau').addEventListener('click', () => ouvrirFormulaire(null));
document.getElementById('btnAnnuler').addEventListener('click', fermerFormulaire);

// ---- Calendrier de disponibilité (créneaux stockés dans vehicule.disponibilites) ----
const zoneDispo = document.getElementById('zoneDispo');
const selDispoVeh = document.getElementById('dispoVehicule');
const formDispo = document.getElementById('formDispo');
const calGrille = document.getElementById('calGrille');
const selEtat = document.getElementById('dispoEtat');
const inpDebut = document.getElementById('dispoDebut');
const inpFin = document.getElementById('dispoFin');
const chkJournee = document.getElementById('dispoJournee');
const JOURS_SEMAINE = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];

let dispoVehId = 0;
let dispoListe = [];
let dispoBloque = false;       // vrai si le serveur a refusé (ex. colonne SQL absente)
let dispoEdition = 0;          // id du créneau en cours de modification (0 = création)
let calSelection = new Set();  // jours sélectionnés (AAAA-MM-JJ)
const maintenant = new Date();
let calMois = new Date(maintenant.getFullYear(), maintenant.getMonth(), 1);

const pad2 = (n) => String(n).padStart(2, '0');
const isoDate = (y, m, d) => y + '-' + pad2(m + 1) + '-' + pad2(d);   // m : 0 à 11
function aujourdhuiIso() {
  const t = new Date();
  return isoDate(t.getFullYear(), t.getMonth(), t.getDate());
}
function dateLongue(iso) {
  const [y, m, d] = iso.split('-').map(Number);
  const t = new Date(y, m - 1, d).toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  return t.charAt(0).toUpperCase() + t.slice(1);
}
const dateCourte = (iso) => iso.slice(8, 10) + '/' + iso.slice(5, 7);
const libelleHeures = (c) => (c.debut === '00:00' && c.fin === '23:59' ? 'Toute la journée' : c.debut + ' – ' + c.fin);

function messageDispo(type, texte) {
  const z = document.getElementById('dispoMessage');
  if (!texte) { z.style.display = 'none'; return; }
  z.className = 'alert alert-' + type;
  z.textContent = texte;
  z.style.display = 'block';
}

function majSelecteurDispo() {
  zoneDispo.style.display = vehicules.length ? 'block' : 'none';
  if (!vehicules.length) { dispoVehId = 0; return; }
  selDispoVeh.innerHTML = '';
  vehicules.forEach((v) => selDispoVeh.appendChild(
    new Option(v.marque + ' ' + v.modele + ' — ' + v.immatriculation, String(v.idVehicule))
  ));
  const existe = vehicules.some((v) => Number(v.idVehicule) === dispoVehId);
  const cible = existe ? dispoVehId : Number(vehicules[0].idVehicule);
  selDispoVeh.value = String(cible);
  if (cible !== dispoVehId) {
    dispoVehId = cible;
    chargerDispo();
  }
}

function ouvrirDispo(idVehicule) {
  selDispoVeh.value = String(idVehicule);
  dispoVehId = Number(idVehicule);
  chargerDispo();
  zoneDispo.scrollIntoView({ behavior: 'smooth' });
}

async function chargerDispo() {
  const id = dispoVehId;
  finEditionDispo();
  calSelection = new Set();
  messageDispo('', '');
  const r = await apiVehicule('dispo_lister&idVehicule=' + id);
  if (id !== dispoVehId) return;   // l'utilisateur a changé de véhicule pendant le chargement
  dispoBloque = !r.ok;
  dispoListe = r.ok ? r.disponibilites : [];
  if (!r.ok) messageDispo('erreur', r.message);
  redessinerDispo();
}

function redessinerDispo() {
  dessinerCalendrier();
  dessinerListeDispo();
  majFormDispo();
}

function dessinerCalendrier() {
  const y = calMois.getFullYear();
  const m = calMois.getMonth();
  const titre = calMois.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
  document.getElementById('calTitre').textContent = titre.charAt(0).toUpperCase() + titre.slice(1);
  calGrille.innerHTML = '';
  JOURS_SEMAINE.forEach((j) => {
    const e = document.createElement('div');
    e.className = 'cal-entete';
    e.textContent = j;
    calGrille.appendChild(e);
  });
  const decalage = (new Date(y, m, 1).getDay() + 6) % 7;   // semaine commençant le lundi
  for (let i = 0; i < decalage; i++) {
    const e = document.createElement('div');
    e.className = 'cal-vide';
    calGrille.appendChild(e);
  }
  const auj = aujourdhuiIso();
  const nbJours = new Date(y, m + 1, 0).getDate();
  for (let d = 1; d <= nbJours; d++) {
    const iso = isoDate(y, m, d);
    const cs = dispoListe.filter((c) => c.date === iso);
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'cal-jour';
    const dispo = cs.some((c) => c.etat === 'disponible');
    const indispo = cs.some((c) => c.etat === 'indisponible');
    if (dispo && indispo) b.classList.add('cal-mixte');
    else if (dispo) b.classList.add('cal-dispo');
    else if (indispo) b.classList.add('cal-indispo');
    if (iso === auj) b.classList.add('cal-aujourdhui');
    if (iso < auj) { b.classList.add('cal-passe'); b.disabled = true; }
    const choisi = calSelection.has(iso);
    if (choisi) b.classList.add('cal-sel');
    b.setAttribute('aria-pressed', choisi ? 'true' : 'false');
    const num = document.createElement('span');
    num.className = 'cal-num';
    num.textContent = d;
    b.appendChild(num);
    if (cs.length) {
      const h = document.createElement('span');
      h.className = 'cal-h';
      h.textContent = (cs[0].debut === '00:00' && cs[0].fin === '23:59' ? 'Journée' : cs[0].debut + '-' + cs[0].fin)
        + (cs.length > 1 ? ' +' + (cs.length - 1) : '');
      b.appendChild(h);
      b.title = cs.map((c) => (c.etat === 'disponible' ? 'Disponible ' : 'Indisponible ') + libelleHeures(c)).join('\n');
    }
    b.addEventListener('click', () => basculerJour(iso));
    calGrille.appendChild(b);
  }
}

function basculerJour(iso) {
  if (dispoBloque) return;
  if (dispoEdition) {
    calSelection = new Set([iso]);        // en modification : un seul jour
  } else if (calSelection.has(iso)) {
    calSelection.delete(iso);
  } else {
    calSelection.add(iso);
  }
  dessinerCalendrier();
  majFormDispo();
}

function majFormDispo() {
  const jours = [...calSelection].sort();
  document.getElementById('dispoJours').textContent = jours.length
    ? (dispoEdition ? 'Modification du créneau du ' : 'Jours sélectionnés : ') + jours.map(dateCourte).join(', ')
    : 'Cliquez sur un ou plusieurs jours du calendrier.';
  const b = document.getElementById('btnDispoEnregistrer');
  b.textContent = dispoEdition ? 'Modifier le créneau' : 'Enregistrer';
  b.disabled = dispoBloque;
  document.getElementById('btnDispoEffacer').textContent = dispoEdition ? 'Annuler la modification' : 'Effacer la sélection';
}

function basculerJournee() {
  if (chkJournee.checked) {
    inpDebut.value = '00:00';
    inpFin.value = '23:59';
  }
  inpDebut.disabled = chkJournee.checked;
  inpFin.disabled = chkJournee.checked;
}

function finEditionDispo() {
  dispoEdition = 0;
}

function ligneDispo(c, passe) {
  const l = document.createElement('div');
  l.className = 'ligne-dispo' + (passe ? ' passe' : '');
  const d = document.createElement('span');
  d.className = 'ld-date';
  d.textContent = dateLongue(c.date);
  const h = document.createElement('span');
  h.className = 'ld-heures';
  h.textContent = libelleHeures(c);
  const e = document.createElement('span');
  e.className = 'etat etat-' + c.etat;
  e.textContent = c.etat === 'disponible' ? 'Disponible' : 'Indisponible';
  const actions = document.createElement('div');
  actions.className = 'ld-actions';
  if (!passe) {
    const bMod = document.createElement('button');
    bMod.type = 'button';
    bMod.className = 'btn-sm';
    bMod.textContent = 'Modifier';
    bMod.addEventListener('click', () => modifierCreneau(c));
    actions.appendChild(bMod);
  }
  const bSup = document.createElement('button');
  bSup.type = 'button';
  bSup.className = 'btn-sm btn-danger';
  bSup.textContent = 'Supprimer';
  bSup.addEventListener('click', () => supprimerCreneau(c));
  actions.appendChild(bSup);
  l.append(d, h, e, actions);
  return l;
}

function dessinerListeDispo() {
  const zone = document.getElementById('listeDispo');
  zone.innerHTML = '';
  if (!dispoListe.length) {
    const p = document.createElement('p');
    p.className = 'dispo-vide';
    p.textContent = 'Aucune disponibilité enregistrée pour ce véhicule.';
    zone.appendChild(p);
    return;
  }
  const auj = aujourdhuiIso();
  const avenir = dispoListe.filter((c) => c.date >= auj);
  const passes = dispoListe.filter((c) => c.date < auj).reverse();
  avenir.forEach((c) => zone.appendChild(ligneDispo(c, false)));
  if (passes.length) {
    const t = document.createElement('p');
    t.className = 'dispo-sous-titre';
    t.textContent = 'Créneaux passés';
    zone.appendChild(t);
    passes.forEach((c) => zone.appendChild(ligneDispo(c, true)));
  }
}

function modifierCreneau(c) {
  messageDispo('', '');
  dispoEdition = c.id;
  calSelection = new Set([c.date]);
  selEtat.value = c.etat;
  chkJournee.checked = c.debut === '00:00' && c.fin === '23:59';
  inpDebut.disabled = false;
  inpFin.disabled = false;
  inpDebut.value = c.debut;
  inpFin.value = c.fin;
  basculerJournee();
  calMois = new Date(Number(c.date.slice(0, 4)), Number(c.date.slice(5, 7)) - 1, 1);
  redessinerDispo();
  formDispo.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

async function supprimerCreneau(c) {
  if (!confirm('Supprimer la disponibilité du ' + dateCourte(c.date) + ' (' + libelleHeures(c) + ') ?')) return;
  const fd = new FormData();
  fd.append('idVehicule', dispoVehId);
  fd.append('idDispo', c.id);
  const r = await apiVehicule('dispo_supprimer', fd);
  if (!r.ok) { messageDispo('erreur', r.message); return; }
  if (dispoEdition === c.id) { finEditionDispo(); calSelection = new Set(); }
  dispoListe = r.disponibilites;
  messageDispo('succes', r.message);
  redessinerDispo();
}

formDispo.addEventListener('submit', async (e) => {
  e.preventDefault();
  messageDispo('', '');
  if (dispoBloque) return;
  if (!calSelection.size) { messageDispo('erreur', 'Cliquez sur un ou plusieurs jours du calendrier.'); return; }
  if (!inpDebut.value || !inpFin.value) { messageDispo('erreur', "Renseignez l'heure de début et l'heure de fin."); return; }
  if (inpDebut.value >= inpFin.value) { messageDispo('erreur', "L'heure de fin doit être après l'heure de début."); return; }
  const fd = new FormData();
  fd.append('idVehicule', dispoVehId);
  fd.append('idDispo', dispoEdition || '');
  fd.append('dates', [...calSelection].sort().join(','));
  fd.append('etat', selEtat.value);
  fd.append('debut', inpDebut.value);
  fd.append('fin', inpFin.value);
  const bouton = document.getElementById('btnDispoEnregistrer');
  bouton.disabled = true;
  const r = await apiVehicule('dispo_enregistrer', fd);
  bouton.disabled = dispoBloque;
  if (!r.ok) { messageDispo('erreur', r.message); return; }
  dispoListe = r.disponibilites;
  finEditionDispo();
  calSelection = new Set();
  messageDispo('succes', r.message);
  redessinerDispo();
});

document.getElementById('btnDispoEffacer').addEventListener('click', () => {
  finEditionDispo();
  calSelection = new Set();
  messageDispo('', '');
  dessinerCalendrier();
  majFormDispo();
});
document.getElementById('calPrec').addEventListener('click', () => {
  calMois = new Date(calMois.getFullYear(), calMois.getMonth() - 1, 1);
  dessinerCalendrier();
});
document.getElementById('calSuiv').addEventListener('click', () => {
  calMois = new Date(calMois.getFullYear(), calMois.getMonth() + 1, 1);
  dessinerCalendrier();
});
chkJournee.addEventListener('change', basculerJournee);
selDispoVeh.addEventListener('change', () => {
  dispoVehId = Number(selDispoVeh.value);
  chargerDispo();
});

// Démarrage : l'accès est vérifié par le serveur
apiVehicule('acces').then((r) => {
  if (!r.ok && r.code === 'connexion') { window.location.href = 'connexion.html'; return; }
  if (!r.ok || !r.conducteur) {
    document.getElementById('zoneRefus').style.display = 'block';
    return;
  }
  remplirSelect(form.elements.typeVehicule, r.types, 'Choisir');
  remplirSelect(form.elements.statut, r.statuts);
  construireEquipements(r.equipements);
  document.getElementById('btnNouveau').style.display = 'inline-block';
  charger();
});
