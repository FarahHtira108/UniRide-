// ===== Fonctions communes du back office =====
// Role checks are enforced in AdminController on every request (PDF rule)

let csrfToken = '';

async function api(action, data) {
  const options = data ? { method: 'POST', body: data } : { method: 'GET' };

  if (data && csrfToken) {
    data.append('csrf', csrfToken);
  }

  try {
    const reponse = await fetch(
      '../../controleurs/AdminController.php?action=' + action,
      options
    );
    const texte = await reponse.text();
    try {
      const json = JSON.parse(texte);
      if (json.csrf) {
        csrfToken = json.csrf;
      }
      return json;
    } catch (e) {
      return { ok: false, message: 'Erreur PHP : ' + texte.substring(0, 150) };
    }
  } catch (e) {
    return { ok: false, message: 'Serveur injoignable. Vérifiez Apache et MySQL.' };
  }
}

// Protège le HTML inséré dynamiquement (XSS defense in the view layer)
function esc(t) {
  const d = document.createElement('div');
  d.textContent = t == null ? '' : t;
  return d.innerHTML;
}

function afficherMessage(type, texte) {
  const z = document.getElementById('message');
  z.className = 'alert alert-' + type;
  z.textContent = texte;
  z.style.display = 'block';
  clearTimeout(afficherMessage.t);
  afficherMessage.t = setTimeout(() => (z.style.display = 'none'), 4000);
}

// Garde frontale : seuls les administrateurs connectés accèdent aux pages.
// La vraie protection est dans AdminController (requireAdmin on every call).
const gardePromise = api('moi').then((r) => {
  if (r.ok) {
    document.getElementById('adminNom').textContent = '👤 ' + r.nom;
    return r;
  }
  if (r.code === 'connexion') {
    // pas connecté → front-office login
    window.location.href = '../front/connexion.html';
  } else if (r.code === 'interdit') {
    // connecté mais pas administrateur → back-office refus
    document.querySelector('.contenu').innerHTML =
      '<div class="panel"><h3>Accès refusé</h3><p>Votre compte n’a pas le rôle <b>Administrateur</b>.</p>' +
      '<p style="margin-top:10px">Dans phpMyAdmin, ajoutez ce rôle à votre utilisateur (tables <b>role</b> et <b>userrole</b>), ' +
      'puis déconnectez-vous et reconnectez-vous.</p><p style="margin-top:14px"><a href="../front/index.html">← Retour au site</a></p></div>';
  } else {
    afficherMessage('erreur', r.message);
    document.getElementById('message').style.display = 'block';
    clearTimeout(afficherMessage.t);
  }
  return r;
});

document.getElementById('btnDeconnexion').addEventListener('click', async (e) => {
  e.preventDefault();
  const fd = new FormData();
  // Use AuthController for logout
  await fetch('../../controleurs/AuthController.php?action=deconnexion', {
    method: 'POST',
    body: fd,
  });
  window.location.href = '../front/index.html';
});


// ----- Message d'erreur sous un champ (formulaires admin) -----
function effacerErreurs(form) {
  form.querySelectorAll('.erreur-champ').forEach((e) => e.remove());
  form.querySelectorAll('.invalide').forEach((i) => i.classList.remove('invalide'));
}

function erreurChamp(form, nom, msg) {
  const champ = form.elements[nom];
  if (!champ) return false;
  const zone = champ.closest('.field') || champ.parentNode;
  if (zone.querySelector('.erreur-champ')) return true;
  const p = document.createElement('small');
  p.className = 'erreur-champ';
  p.textContent = msg;
  zone.appendChild(p);
  champ.classList.add('invalide');
  return true;
}

// Réponse d'erreur du PHP : sous le champ concerné
function erreurServeur(form, msg) {
  effacerErreurs(form);
  const m = msg.toLowerCase();
  let nom = '';
  if (m.includes('email')) nom = 'email';
  else if (m.includes('téléphone')) nom = 'telephone';
  else if (m.includes('mot de passe')) nom = 'password';
  else if (m.includes('nom et prénom')) nom = 'nom';
  else if (m.includes('statut') || m.includes('désactiver')) nom = 'statut';
  if (!nom || !erreurChamp(form, nom, msg)) {
    const z = document.getElementById('erreurJs');
    if (z) z.textContent = msg;
  }
}
