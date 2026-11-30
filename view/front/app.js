// ===== Fonctions communes à toutes les pages (front-office) =====

// CSRF token received from the server (PDF security)
let csrfToken = '';
let sessionReady = null;

// Ensure we have a CSRF token before any POST
async function ensureCsrf() {
  if (csrfToken) return csrfToken;
  const s = await fetch('../../controleurs/AuthController.php?action=session')
    .then((r) => r.text())
    .then((t) => {
      try {
        return JSON.parse(t);
      } catch (e) {
        return {};
      }
    })
    .catch(() => ({}));
  if (s.csrf) csrfToken = s.csrf;
  return csrfToken;
}

// Appel du PHP (retourne du JSON) avec messages d'erreur clairs
async function api(action, formData) {
  if (formData) {
    await ensureCsrf();
    if (csrfToken) {
      formData.append('csrf', csrfToken);
    }
  }

  const options = formData
    ? { method: 'POST', body: formData }
    : { method: 'GET' };

  try {
    const reponse = await fetch(
      '../../controleurs/AuthController.php?action=' + action,
      options
    );
    const texte = await reponse.text();
    try {
      const data = JSON.parse(texte);
      if (data.csrf) {
        csrfToken = data.csrf;
      }
      return data;
    } catch (e) {
      return {
        ok: false,
        message:
          "Le PHP ne s'exécute pas ou contient une erreur. Réponse reçue : " +
          texte.substring(0, 150) +
          ' — Ouvrez la page avec http://localhost/UniRide/view/... (pas Live Server).',
      };
    }
  } catch (e) {
    return {
      ok: false,
      message:
        "Impossible de joindre le serveur. Vérifiez qu'Apache est démarré et ouvrez http://localhost/UniRide/view/",
    };
  }
}

// Message de succès / d'erreur
function afficherMessage(type, texte) {
  const zone = document.getElementById('message');
  if (!zone) return;
  zone.className = 'alert alert-' + type;
  zone.textContent = texte;
  zone.style.display = 'block';
}

// ----- Messages d'erreur sous chaque champ -----
function effacerErreurs(form) {
  form.querySelectorAll('.erreur-champ').forEach((e) => e.remove());
  form.querySelectorAll('.invalide').forEach((i) => i.classList.remove('invalide'));
}

function erreurChamp(form, nom, msg) {
  const champ =
    form.elements[nom] || form.querySelector('input[name="' + nom + '[]"]');
  if (!champ) return false;
  const zone = champ.closest('.field') || champ.parentNode;
  if (zone.querySelector('.erreur-champ')) return true; // une seule erreur par champ
  const p = document.createElement('small');
  p.className = 'erreur-champ';
  p.textContent = msg;
  zone.appendChild(p);
  if (champ.classList) champ.classList.add('invalide');
  return true;
}

// Réponse d'erreur du PHP : on la place sous le champ concerné
function erreurServeur(form, msg) {
  effacerErreurs(form);
  const m = msg.toLowerCase();
  let nom = '';
  if (m.includes('email')) nom = 'email';
  else if (m.includes('téléphone')) nom = 'telephone';
  else if (m.includes('correspondent')) nom = 'confirm';
  else if (m.includes('mot de passe') || m.includes('password')) nom = 'password';
  else if (m.includes('nom et prénom')) nom = 'nom';
  else if (m.includes('rôle')) nom = 'roles';
  if (!nom || !erreurChamp(form, nom, msg)) afficherMessage('erreur', msg);
}

// Validation côté client (le PHP revérifie tout) — une erreur sous chaque champ
function valider(form) {
  effacerErreurs(form);
  const g = (n) => (form.elements[n] ? form.elements[n].value.trim() : '');
  const mdp = form.elements.password ? form.elements.password.value : '';
  let premier = null;
  const err = (nom, msg) => {
    erreurChamp(form, nom, msg);
    if (!premier) premier = form.elements[nom] || form.querySelector('input[name="' + nom + '[]"]');
  };

  if (form.elements.nom && g('nom') === '') err('nom', 'Nom obligatoire.');
  if (form.elements.prenom && g('prenom') === '') err('prenom', 'Prénom obligatoire.');
  if (form.elements.email && !form.elements.email.disabled) {
    if (g('email') === '') err('email', 'Email obligatoire.');
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(g('email'))) err('email', 'Email invalide.');
  }
  if (form.elements.telephone && !/^[0-9+ ]{8,15}$/.test(g('telephone'))) {
    err('telephone', 'Téléphone invalide (8 à 15 chiffres).');
  }
  if (form.id === 'formInscription' && !form.querySelector('input[name="roles[]"]:checked')) {
    err('roles', 'Choisissez au moins un rôle : Utilisateur ou Conducteur.');
  }
  if (form.elements.password) {
    if (form.id === 'formConnexion' && mdp === '') err('password', 'Mot de passe obligatoire.');
    else if (form.id === 'formInscription' && mdp.length < 8) err('password', 'Mot de passe : 8 caractères minimum.');
    else if (form.id === 'formProfil' && mdp !== '' && mdp.length < 8) err('password', 'Mot de passe : 8 caractères minimum.');
  }
  if (form.elements.confirm && form.elements.confirm.value !== mdp) {
    err('confirm', 'Les mots de passe ne correspondent pas.');
  }

  if (premier) {
    premier.focus();
    return false;
  }
  return true;
}

// Bouton « afficher / masquer » sur les champs mot de passe
document.querySelectorAll('input[type=password]').forEach((champ) => {
  const boite = document.createElement('div');
  boite.className = 'pw';
  champ.parentNode.insertBefore(boite, champ);
  boite.appendChild(champ);
  const bouton = document.createElement('button');
  bouton.type = 'button';
  bouton.textContent = '👁';
  bouton.addEventListener('click', () => {
    champ.type = champ.type === 'password' ? 'text' : 'password';
  });
  boite.appendChild(bouton);
});

// Session probe: adapts UI (front-office vs admin link)
// Real role enforcement is always done in the controller (PDF rule)
sessionReady = api('session').then((s) => {
  if (s.ok) {
    document.body.classList.add('est-connecte');
    if (s.roles && s.roles.some((r) => r.toLowerCase().includes('admin'))) {
      document.body.classList.add('est-admin');
    }
  }
  return s;
});

const btnDeconnexion = document.getElementById('btnDeconnexion');
if (btnDeconnexion) {
  btnDeconnexion.addEventListener('click', async (e) => {
    e.preventDefault();
    const fd = new FormData();
    await api('deconnexion', fd);
    window.location.href = 'index.html';
  });
}
