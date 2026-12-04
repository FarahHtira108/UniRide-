// Mes réservations + paiement
const R_URL = '../../controleurs/ReservationController.php?action=';
const P_URL = '../../controleurs/PaiementController.php?action=';
let csrf = '';
let reservations = [];
const form = document.getElementById('formPaiement');

async function appel(url, action, fd) {
  if (fd && csrf) fd.append('csrf', csrf);
  try {
    const rep = await fetch(url + action, fd ? { method: 'POST', body: fd } : { method: 'GET' });
    const txt = await rep.text();
    try {
      const j = JSON.parse(txt);
      if (j.csrf) csrf = j.csrf;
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

const libelle = (s) => String(s).replace(/_/g, ' ');

function el(tag, classe, texte) {
  const e = document.createElement(tag);
  if (classe) e.className = classe;
  if (texte !== undefined) e.textContent = texte;
  return e;
}

function etat(statut) {
  return el('span', 'etat etat-' + statut, libelle(statut));
}

function ouvrirPaiement(r) {
  effacerErreurs(form);
  form.reset();
  afficherBlocs();
  form.elements.idReservation.value = r.idReservation;
  document.getElementById('resumePaiement').textContent =
    r.trajet + ' · ' + r.nbPlaces + ' place(s) · Total à payer : ' + Number(r.montantTotal).toFixed(2) + ' DT';
  document.getElementById('zonePaiement').style.display = 'block';
  document.getElementById('zonePaiement').scrollIntoView({ behavior: 'smooth' });
}

function fermerPaiement() {
  document.getElementById('zonePaiement').style.display = 'none';
}

function carte(r) {
  const a = el('article', 'carte-v carte-r');
  a.appendChild(etat(r.statut));
  a.appendChild(el('p', 'trajet', r.trajet));
  a.appendChild(el('p', 'meta', 'Départ le ' + r.dateDepart + ' · ' + r.nbPlaces + ' place(s) · réservé le ' + r.dateReservation));
  const prix = el('p', 'prix', Number(r.montantTotal).toFixed(2) + ' DT');
  a.appendChild(prix);
  const pay = el('p', 'meta', 'Paiement : ');
  pay.appendChild(r.statutPaiement ? etat(r.statutPaiement) : el('span', '', 'non payé'));
  a.appendChild(pay);

  const actions = el('div', 'actions-carte');
  if (r.statut === 'en_attente' && r.statutPaiement !== 'paye') {
    const bPay = el('button', 'btn-sm', 'Payer');
    bPay.type = 'button';
    bPay.addEventListener('click', () => ouvrirPaiement(r));
    actions.appendChild(bPay);
  }
  if (r.statut !== 'annulee') {
    const bAnn = el('button', 'btn-sm btn-danger', 'Annuler');
    bAnn.type = 'button';
    bAnn.addEventListener('click', async () => {
      if (!confirm('Annuler la réservation « ' + r.trajet + ' » ?')) return;
      const fd = new FormData();
      fd.append('idReservation', r.idReservation);
      const rep = await apiReservation('annuler', fd);
      afficherMessage(rep.ok ? 'succes' : 'erreur', rep.message);
      fermerPaiement();
      charger();
    });
    actions.appendChild(bAnn);
  }
  if (actions.children.length) a.appendChild(actions);
  return a;
}

async function charger() {
  const r = await apiReservation('mes_reservations');
  if (!r.ok) { afficherMessage('erreur', r.message); return; }
  reservations = r.reservations;
  const grille = document.getElementById('grille');
  grille.innerHTML = '';
  reservations.forEach((x) => grille.appendChild(carte(x)));
  document.getElementById('vide').style.display = reservations.length ? 'none' : 'block';

  const p = await apiPaiement('mes_paiements');
  const corps = document.getElementById('corpsPaiements');
  corps.innerHTML = '';
  if (!p.ok || !p.paiements.length) {
    const tr = el('tr');
    const td = el('td', 'vide', 'Aucun paiement.');
    td.colSpan = 6;
    tr.appendChild(td);
    corps.appendChild(tr);
    return;
  }
  p.paiements.forEach((x) => {
    const tr = el('tr');
    [x.idPaiement, x.trajet, Number(x.montant).toFixed(2) + ' DT', x.datePaiement, x.modePaiement].forEach((v) =>
      tr.appendChild(el('td', '', v)));
    const td = el('td');
    td.appendChild(etat(x.statut));
    tr.appendChild(td);
    corps.appendChild(tr);
  });
}

// ==================================================================
// Contrôle de saisie (carte / virement)
// Les données bancaires restent dans le navigateur : elles ne sont
// JAMAIS envoyées au serveur (paiement simulé).
// ==================================================================
const CHAMPS_CARTE = ['titulaireCarte', 'numeroCarte', 'expiration', 'cvv'];
const CHAMPS_VIREMENT = ['titulaireCompte', 'rib'];

function champsActifs() {
  const mode = form.elements.modePaiement.value;
  if (mode === 'carte') return CHAMPS_CARTE;
  if (mode === 'virement') return CHAMPS_VIREMENT;
  return [];
}

function afficherBlocs() {
  const mode = form.elements.modePaiement.value;
  document.getElementById('blocCarte').style.display = mode === 'carte' ? 'block' : 'none';
  document.getElementById('blocVirement').style.display = mode === 'virement' ? 'block' : 'none';
}

// algorithme de Luhn (vérifie qu'un numéro de carte est plausible)
function luhn(num) {
  let somme = 0;
  let double = false;
  for (let i = num.length - 1; i >= 0; i--) {
    let n = Number(num[i]);
    if (double) { n *= 2; if (n > 9) n -= 9; }
    somme += n;
    double = !double;
  }
  return somme % 10 === 0;
}

const REGEX_NOM = /^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ' -]{2,39}$/;

// retourne un message d'erreur, ou '' si le champ est valide
function messageErreur(nom) {
  const v = form.elements[nom].value.trim();
  switch (nom) {
    case 'titulaireCarte':
    case 'titulaireCompte':
      if (v === '') return 'Le nom du titulaire est obligatoire.';
      if (!REGEX_NOM.test(v)) return 'Nom invalide (lettres uniquement, 3 à 40 caractères).';
      return '';
    case 'numeroCarte': {
      const n = v.replace(/\s/g, '');
      if (n === '') return 'Le numéro de carte est obligatoire.';
      if (!/^\d{16}$/.test(n)) return 'Le numéro doit contenir 16 chiffres.';
      if (!luhn(n)) return 'Numéro de carte invalide.';
      return '';
    }
    case 'expiration': {
      if (v === '') return "La date d'expiration est obligatoire.";
      const m = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(v);
      if (!m) return 'Format attendu : MM/AA (ex : 08/28).';
      const mois = Number(m[1]);
      const annee = 2000 + Number(m[2]);
      const now = new Date();
      if (annee < now.getFullYear() || (annee === now.getFullYear() && mois < now.getMonth() + 1)) {
        return 'Cette carte est expirée.';
      }
      if (annee > now.getFullYear() + 10) return "Date d'expiration trop éloignée.";
      return '';
    }
    case 'cvv':
      if (v === '') return 'Le code CVV est obligatoire.';
      if (!/^\d{3}$/.test(v)) return 'Le CVV doit contenir 3 chiffres.';
      return '';
    case 'rib': {
      const n = v.replace(/\s/g, '');
      if (n === '') return 'Le RIB est obligatoire.';
      if (!/^\d+$/.test(n)) return 'Le RIB ne contient que des chiffres.';
      if (n.length !== 20) return 'Le RIB doit contenir exactement 20 chiffres (' + n.length + ' saisis).';
      return '';
    }
  }
  return '';
}

function retirerErreur(champ) {
  const zone = champ.closest('.field');
  if (zone) {
    const p = zone.querySelector('.erreur-champ');
    if (p) p.remove();
  }
  champ.classList.remove('invalide');
}

// valide tous les champs du mode choisi ; retourne le 1er champ en erreur (ou null)
function validerFormulaire() {
  let premier = null;
  champsActifs().forEach((nom) => {
    const msg = messageErreur(nom);
    if (msg) {
      erreurChamp(form, nom, msg);
      if (!premier) premier = form.elements[nom];
    }
  });
  return premier;
}

// ----- aides à la saisie (formatage automatique) -----
const soloChiffres = (s) => s.replace(/\D/g, '');

form.elements.numeroCarte.addEventListener('input', (e) => {
  e.target.value = soloChiffres(e.target.value).slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1 ');
});
form.elements.expiration.addEventListener('input', (e) => {
  let d = soloChiffres(e.target.value).slice(0, 4);
  if (d.length > 2) d = d.slice(0, 2) + '/' + d.slice(2);
  e.target.value = d;
});
form.elements.cvv.addEventListener('input', (e) => {
  e.target.value = soloChiffres(e.target.value).slice(0, 3);
});
form.elements.rib.addEventListener('input', (e) => {
  const d = soloChiffres(e.target.value).slice(0, 20);
  // 2 (banque) + 3 (agence) + 13 (compte) + 2 (clé)
  e.target.value = [d.slice(0, 2), d.slice(2, 5), d.slice(5, 18), d.slice(18, 20)].filter(Boolean).join(' ');
});

// effacer l'erreur dès que l'utilisateur corrige, vérifier en quittant le champ
[...CHAMPS_CARTE, ...CHAMPS_VIREMENT].forEach((nom) => {
  const champ = form.elements[nom];
  champ.addEventListener('input', () => retirerErreur(champ));
  champ.addEventListener('blur', () => {
    if (champ.value.trim() === '') return; // pas d'erreur tant que rien n'est tapé
    retirerErreur(champ);
    const msg = messageErreur(nom);
    if (msg) erreurChamp(form, nom, msg);
  });
});

// changement de mode : afficher le bon formulaire
form.elements.modePaiement.addEventListener('change', () => {
  effacerErreurs(form);
  afficherBlocs();
});

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  effacerErreurs(form);
  if (form.elements.modePaiement.value === '') {
    erreurChamp(form, 'modePaiement', 'Choisissez un mode de paiement.');
    return;
  }
  const premier = validerFormulaire();
  if (premier) {            // erreurs de saisie : on ne confirme pas
    premier.focus();
    return;
  }
  // on n'envoie au serveur QUE la réservation et le mode (rien de bancaire)
  const fd = new FormData();
  fd.append('idReservation', form.elements.idReservation.value);
  fd.append('modePaiement', form.elements.modePaiement.value);
  const r = await apiPaiement('payer', fd);
  if (r.ok) {
    afficherMessage('succes', r.message);
    fermerPaiement();
    charger();
  } else if (r.erreurs) {
    Object.keys(r.erreurs).forEach((c) => erreurChamp(form, c, r.erreurs[c]));
  } else {
    afficherMessage('erreur', r.message);
    fermerPaiement();
    charger();
  }
});

document.getElementById('btnAnnulerPaiement').addEventListener('click', fermerPaiement);

// Démarrage : l'accès est vérifié par le serveur
apiPaiement('acces').then(async (r) => {
  if (!r.ok) {
    if (r.code === 'connexion') window.location.href = 'connexion.html';
    else afficherMessage('erreur', r.message);
    return;
  }
  const sel = form.elements.modePaiement;
  sel.appendChild(new Option('Choisir', ''));
  r.modes.forEach((m) => sel.appendChild(new Option(m.charAt(0).toUpperCase() + m.slice(1), m)));
  await charger();
  // arrivée depuis la page des trajets : ouvre directement le paiement
  const id = new URLSearchParams(location.search).get('payer');
  const cible = id && reservations.find((x) => String(x.idReservation) === id);
  if (cible && cible.statut === 'en_attente' && cible.statutPaiement !== 'paye') ouvrirPaiement(cible);
});
