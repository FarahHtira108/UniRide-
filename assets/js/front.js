// assets/js/front.js - Frontoffice Offres & Fidélité
// Appelle le contrôleur (JSON) et remplit views/front.html.
// Textes insérés avec textContent (jamais innerHTML) : protection XSS.
(function () {
  var csrf = '';

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  function fmtDate(iso) {
    var p = String(iso).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
  }

  function api(url, options) {
    options = options || {};
    options.credentials = 'same-origin';
    return fetch(url, options).then(function (r) {
      if (r.status === 401) { window.location = 'index.php?action=login'; throw new Error('401'); }
      return r.json();
    });
  }

  function renderOffres(offres) {
    var box = document.getElementById('offers');
    box.textContent = '';
    if (!offres.length) {
      box.appendChild(el('p', '', 'Aucune offre disponible pour le moment.'));
      return;
    }
    offres.forEach(function (o) {
      var actif = o.statutAffiche === 'ACTIF';
      var card = el('div', 'offer' + (actif ? '' : ' expired'));
      card.appendChild(el('div', 'pct', '-' + o.pourcentage + '%'));

      var info = el('div', 'info');
      info.appendChild(el('h3', '', o.description || o.code));
      var txt = actif ? "Valable jusqu'au " + fmtDate(o.dateExpiration)
              : o.statutAffiche === 'EPUISE' ? 'Offre épuisée'
              : 'Expirée le ' + fmtDate(o.dateExpiration);
      info.appendChild(el('p', '', txt));
      info.appendChild(el('span', 'code', o.code));
      card.appendChild(info);
      box.appendChild(card);
    });
  }

  function renderCompte(c) {
    var classes = { BRONZE: 'bronze', ARGENT: 'silver', OR: '' };
    document.getElementById('points').textContent = c.points;
    var lvl = document.getElementById('level');
    lvl.textContent = 'NIVEAU ' + c.niveau;
    lvl.className = 'level ' + (classes[c.niveau] || '');
    document.getElementById('progressBar').style.width = c.progression + '%';
    document.getElementById('next').textContent = c.prochainNiveau
      ? 'Encore ' + c.pointsRestants + ' points pour atteindre le niveau ' +
        c.prochainNiveau.charAt(0) + c.prochainNiveau.slice(1).toLowerCase()
      : 'Niveau maximum atteint, bravo !';
  }

  function renderHistorique(list) {
    var ul = document.getElementById('history');
    ul.textContent = '';
    if (!list.length) {
      var li0 = el('li');
      li0.appendChild(el('span', '', 'Aucun mouvement pour le moment'));
      ul.appendChild(li0);
      return;
    }
    list.forEach(function (h) {
      var li = el('li');
      li.appendChild(el('span', '', h.libelle));
      li.appendChild(el('span', h.points < 0 ? 'minus' : 'plus', (h.points > 0 ? '+' : '') + h.points + ' pts'));
      ul.appendChild(li);
    });
  }

  function showMsg(ok, text) {
    var m = document.getElementById('msg');
    m.className = 'msg ' + (ok ? 'ok' : 'ko');
    m.textContent = text;
  }

  function load() {
    return api('index.php?action=api_front').then(function (d) {
      if (!d.ok) { showMsg(false, d.message || 'Erreur de chargement.'); return; }
      csrf = d.csrf;
      renderOffres(d.offres);
      renderCompte(d.compte);
      renderHistorique(d.historique);
    });
  }

  document.getElementById('redeemForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(this);
    fd.append('csrf_token', csrf);
    api('index.php?action=appliquer_code', { method: 'POST', body: fd })
      .then(function (r) { showMsg(r.ok, r.message); })
      .catch(function () { showMsg(false, 'Erreur réseau, réessayez.'); });
  });

  load().catch(function () { showMsg(false, 'Erreur de chargement.'); });
})();
