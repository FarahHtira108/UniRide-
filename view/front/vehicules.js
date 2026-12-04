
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

function ouvrirFormulaire(v) {
  effacerErreurs(form);
  document.getElementById('erreurJs').textContent = '';
  form.reset();
  form.elements.idVehicule.value = v ? v.idVehicule : '';
  if (v) {
    ['marque', 'modele', 'immatriculation', 'couleur', 'annee', 'nbPlaces', 'typeVehicule', 'statut']
      .forEach((c) => (form.elements[c].value = v[c]));
  } else {
    form.elements.statut.value = 'disponible';
  }
  afficherApercu(v && v.photo ? '../../' + v.photo : null);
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
  actions.append(bMod, bSup);
  a.append(photo, plaque, h, meta, etat, actions);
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

// Démarrage : l'accès est vérifié par le serveur
apiVehicule('acces').then((r) => {
  if (!r.ok && r.code === 'connexion') { window.location.href = 'connexion.html'; return; }
  if (!r.ok || !r.conducteur) {
    document.getElementById('zoneRefus').style.display = 'block';
    return;
  }
  remplirSelect(form.elements.typeVehicule, r.types, 'Choisir');
  remplirSelect(form.elements.statut, r.statuts);
  document.getElementById('btnNouveau').style.display = 'inline-block';
  charger();
});
