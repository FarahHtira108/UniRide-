// ===== Fonctions communes aux pages « trajets » =====

async function apiTrajet(action, data) {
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

// Protège le HTML inséré dynamiquement
function esc(t) {
  const d = document.createElement('div');
  d.textContent = t == null ? '' : t;
  return d.innerHTML;
}

// '2026-12-01 08:30:00' -> '01/12/2026 à 08:30'
function fmtDate(s) {
  const m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(s || '');
  return m ? m[3] + '/' + m[2] + '/' + m[1] + ' à ' + m[4] + ':' + m[5] : '';
}
function fmtPrix(p) { return Number(p).toFixed(2).replace(/\.00$/, '').replace('.', ',') + ' DT'; }
function dansLeFutur(s) { return new Date(String(s).replace(' ', 'T')) > new Date(); }
function estConducteur(roles) { return roles.some(r => r.toLowerCase().includes('conducteur')); }

// Etat affiché d'un trajet
function etatTrajet(t) {
  if (t.statut === 'annule') return { texte: 'Annulé', classe: 'badge-rouge' };
  if (!dansLeFutur(t.dateDepart)) return { texte: 'Terminé', classe: 'badge-gris' };
  if (Number(t.nbPlacesDisponibles) === 0) return { texte: 'Complet', classe: 'badge-dark' };
  return { texte: 'En ligne', classe: '' };
}
