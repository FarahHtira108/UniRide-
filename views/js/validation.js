// Contrôle de saisie : messages en rouge sous chaque champ
function afficher(champ, message, apres) {
  var cible = apres || champ;
  var p = cible.nextElementSibling;
  if (!p || p.className !== 'erreur') {
    p = document.createElement('div');
    p.className = 'erreur';
    p.style.color = '#B91C1C';
    p.style.fontSize = '12px';
    p.style.margin = '4px 0 8px';
    p.style.whiteSpace = 'normal';
    cible.parentNode.insertBefore(p, cible.nextSibling);
  }
  p.textContent = message;
  champ.style.borderColor = message ? '#B91C1C' : '';
}

// Chaque règle retourne le message d'erreur, ou '' si la valeur est correcte
var regles = {
  offre_save: {
    code: function (v) {
      if (v === '') return 'Le code est obligatoire.';
      if (v !== v.toUpperCase()) return 'Le code doit être en majuscules.';
      if (!/^[A-Z0-9_\-]{3,30}$/.test(v)) return '3 à 30 caractères : majuscules, chiffres, _ ou - (sans espace).';
      return '';
    },
    description: function (v) {
      return v.length > 150 ? '150 caractères maximum.' : '';
    },
    pourcentage: function (v) {
      if (v === '') return 'La réduction est obligatoire (nombre).';
      if (!/^\d+$/.test(v) || +v < 1 || +v > 100) return 'Entier entre 1 et 100.';
      return '';
    },
    dateExpiration: function (v, champ) {
      if (champ.validity.badInput || v === '') return 'Date invalide : saisissez une date complète.';
      var p = v.split('-');
      var date = new Date(+p[0], +p[1] - 1, +p[2]);
      var min = new Date();
      min.setHours(0, 0, 0, 0);              // aujourd'hui
      var max = new Date(min);
      max.setDate(max.getDate() + 7);        // limite : une semaine
      if (date < min) return 'Date invalide : elle est déjà passée.';
      if (date > max) return 'Limite maximale : une semaine (jusqu\'au ' + max.toLocaleDateString('fr-FR') + ').';
      return '';
    },
    maxUtilisations: function (v, champ) {
      if (champ.validity.badInput) return 'Saisissez un nombre.';
      if (v !== '' && (!/^\d+$/.test(v) || +v < 1)) return 'Entier supérieur ou égal à 1, ou vide.';
      return '';
    }
  },
  compte_ajuster: {
    delta: function (v) {
      if (!/^-?\d+$/.test(v) || +v === 0 || Math.abs(+v) > 10000) return 'Nombre non nul entre -10000 et 10000.';
      return '';
    }
  },
  appliquer_code: {
    code: function (v) {
      if (v === '') return 'Veuillez saisir un code.';
      if (!/^[A-Za-z0-9_\-]{3,30}$/.test(v)) return 'Code : 3 à 30 lettres, chiffres, _ ou -.';
      return '';
    }
  }
};

document.querySelectorAll('form').forEach(function (form) {
  var action = (form.getAttribute('action') || '').split('action=')[1];
  var liste = regles[action];
  if (!liste) return;
  form.noValidate = true; // désactive les bulles du navigateur

  function verifier(nom) {
    var champ = form.elements[nom];
    var message = liste[nom](champ.value.trim(), champ);
    // pour ces deux formulaires en ligne, le message va sous le formulaire
    afficher(champ, message, action === 'offre_save' ? null : form);
    return message === '';
  }

  Object.keys(liste).forEach(function (nom) {
    form.elements[nom].addEventListener('input', function () { verifier(nom); });
  });

  form.addEventListener('submit', function (e) {
    var ok = true;
    Object.keys(liste).forEach(function (nom) {
      if (!verifier(nom)) ok = false; // on vérifie tous les champs
    });
    if (!ok) e.preventDefault();
  });
});
