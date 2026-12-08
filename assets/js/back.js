// assets/js/back.js - Backoffice Offres & Fidélité
// Appelle les contrôleurs (JSON) et remplit views/back.html.
// Textes insérés avec textContent (jamais innerHTML) : protection XSS.
(function () {
  var csrf = '';
  var offres = [];

  var STATUT_LABEL = { ACTIF: 'ACTIF', EXPIRE: 'EXPIRÉ', EPUISE: 'ÉPUISÉ', DESACTIVE: 'DÉSACTIVÉ' };
  var STATUT_CLASS = { ACTIF: 'ok', EXPIRE: 'bad', EPUISE: 'warn', DESACTIVE: 'warn' };
  var BADGE = { BRONZE: 'bronze', ARGENT: 'silver', OR: 'gold' };

  var form = document.getElementById('offreForm');

  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  function td(content, cls) {
    var c = el('td', cls || '');
    if (content instanceof Node) c.appendChild(content); else c.textContent = content;
    return c;
  }

  function api(url, options) {
    options = options || {};
    options.credentials = 'same-origin';
    return fetch(url, options).then(function (r) {
      if (r.status === 401) { window.location = 'index.php?action=login'; throw new Error('401'); }
      return r.json();
    });
  }

  function post(action, data) {
    var fd = new FormData();
    fd.append('csrf_token', csrf);
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return api('index.php?action=' + action, { method: 'POST', body: fd });
  }

  function flash(ok, text) {
    var f = document.getElementById('flash');
    f.className = 'flash ' + (ok ? 'ok' : 'ko');
    f.textContent = text;
    f.hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function renderStats(s) {
    document.getElementById('statOffres').textContent = s.offresActives;
    document.getElementById('statUtilisations').textContent = s.utilisations;
    document.getElementById('statComptes').textContent = s.comptes;
    document.getElementById('statPoints').textContent = Number(s.points).toLocaleString('fr-FR');
  }

  function emptyRow(body, text, cols) {
    var tr = el('tr');
    var c = td(text, 'empty');
    c.colSpan = cols;
    tr.appendChild(c);
    body.appendChild(tr);
  }

  function renderOffres() {
    var body = document.getElementById('offresBody');
    body.textContent = '';
    if (!offres.length) { emptyRow(body, 'Aucune offre pour le moment.', 8); return; }

    offres.forEach(function (o) {
      var tr = el('tr');
      tr.appendChild(td(String(o.idOffre)));
      tr.appendChild(td(el('span', 'code', o.code)));
      tr.appendChild(td(o.description));
      tr.appendChild(td(o.pourcentage + ' %'));
      tr.appendChild(td(o.dateExpiration));
      tr.appendChild(td(o.nbUtilisations + ' / ' + (o.maxUtilisations === null ? 'illimité' : o.maxUtilisations)));
      tr.appendChild(td(el('span', 'status ' + (STATUT_CLASS[o.statutAffiche] || 'warn'), STATUT_LABEL[o.statutAffiche] || o.statutAffiche)));

      var actions = el('td', 'actions');
      var edit = el('button', 'btn light sm', 'Modifier');
      edit.type = 'button'; edit.dataset.act = 'edit'; edit.dataset.id = o.idOffre;
      actions.appendChild(edit);
      actions.appendChild(document.createTextNode(' '));

      var canDisable = o.statutAffiche === 'ACTIF' || o.statutAffiche === 'EPUISE';
      var del = el('button', 'btn danger sm', canDisable ? 'Désactiver' : 'Supprimer');
      del.type = 'button'; del.dataset.act = canDisable ? 'desactiver' : 'supprimer'; del.dataset.id = o.idOffre;
      actions.appendChild(del);

      tr.appendChild(actions);
      body.appendChild(tr);
    });
  }

  function renderComptes(comptes) {
    var body = document.getElementById('comptesBody');
    body.textContent = '';
    if (!comptes.length) { emptyRow(body, 'Aucun compte fidélité pour le moment.', 6); return; }

    comptes.forEach(function (c) {
      var tr = el('tr');
      tr.appendChild(td(String(c.idUser)));

      var user = el('div', 'user');
      user.appendChild(el('div', 'avatar', ((c.prenom || '').charAt(0) + (c.nom || '').charAt(0)).toUpperCase() || '?'));
      var who = el('div', '', (c.prenom + ' ' + c.nom).trim());
      who.appendChild(el('small', '', c.email));
      user.appendChild(who);
      tr.appendChild(td(user));

      tr.appendChild(td(String(c.points)));

      var prog = el('td');
      var bar = el('span', 'bar');
      var fill = document.createElement('i');
      fill.style.width = c.progression + '%';
      bar.appendChild(fill);
      prog.appendChild(bar);
      prog.appendChild(document.createTextNode(c.niveau === 'OR' ? 'Max' : c.progression + ' %'));
      tr.appendChild(prog);

      tr.appendChild(td(el('span', 'badge ' + (BADGE[c.niveau] || 'bronze'), c.niveau)));

      var f = el('form', 'adjust');
      f.dataset.idUser = c.idUser;
      var input = el('input');
      input.type = 'number'; input.name = 'delta'; input.placeholder = '± pts'; input.required = true;
      var btn = el('button', 'btn light sm', 'Ajuster');
      btn.type = 'submit';
      f.appendChild(input); f.appendChild(btn);
      tr.appendChild(td(f, 'actions'));

      body.appendChild(tr);
    });
  }

  function applySearch() {
    var v = document.getElementById('q').value.toLowerCase();
    document.querySelectorAll('.search-table tbody tr').forEach(function (tr) {
      tr.style.display = tr.textContent.toLowerCase().indexOf(v) > -1 ? '' : 'none';
    });
  }

  function load() {
    return api('index.php?action=api_back').then(function (d) {
      if (!d.ok) { flash(false, d.message || 'Erreur de chargement.'); return; }
      csrf = d.csrf;
      document.getElementById('adminName').textContent = d.adminName;
      offres = d.offres;
      renderStats(d.stats);
      renderOffres();
      renderComptes(d.comptes);
      applySearch();
    });
  }

  // ---------------- Formulaire ----------------
  function resetForm() {
    form.reset();
    form.elements.idOffre.value = '';
    document.getElementById('formTitle').textContent = 'Nouvelle offre';
    document.getElementById('formErrors').hidden = true;
  }

  function fillForm(o) {
    form.elements.idOffre.value = o.idOffre;
    form.elements.code.value = o.code;
    form.elements.description.value = o.description;
    form.elements.pourcentage.value = o.pourcentage;
    form.elements.dateExpiration.value = o.dateExpiration;
    form.elements.maxUtilisations.value = o.maxUtilisations === null ? '' : o.maxUtilisations;
    form.elements.statut.value = o.statut;
    document.getElementById('formTitle').textContent = "Modifier l'offre " + o.code;
    document.getElementById('formErrors').hidden = true;
    document.getElementById('form').scrollIntoView({ behavior: 'smooth' });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var data = {};
    Array.prototype.forEach.call(form.elements, function (f) { if (f.name) data[f.name] = f.value; });
    post('offre_save', data).then(function (r) {
      var box = document.getElementById('formErrors');
      if (r.ok) {
        box.hidden = true;
        resetForm();
        flash(true, r.message);
        return load();
      }
      box.textContent = '';
      (r.errors || [r.message]).forEach(function (m) { box.appendChild(el('div', '', m)); });
      box.hidden = false;
    }).catch(function () { flash(false, 'Erreur réseau, réessayez.'); });
  });

  document.getElementById('cancelForm').addEventListener('click', resetForm);
  document.getElementById('newOffre').addEventListener('click', resetForm);

  // ---------------- Actions sur les offres ----------------
  document.getElementById('offresBody').addEventListener('click', function (e) {
    var b = e.target.closest('button[data-act]');
    if (!b) return;
    var id = parseInt(b.dataset.id, 10);
    var offre = offres.filter(function (o) { return o.idOffre === id; })[0];
    if (!offre) return;

    if (b.dataset.act === 'edit') { fillForm(offre); return; }

    var verbe = b.dataset.act === 'desactiver' ? "Désactiver l'offre " : "Supprimer définitivement l'offre ";
    if (!window.confirm(verbe + offre.code + ' ?')) return;

    post('offre_' + b.dataset.act, { idOffre: id }).then(function (r) {
      flash(r.ok, r.message);
      return load();
    }).catch(function () { flash(false, 'Erreur réseau, réessayez.'); });
  });

  // ---------------- Ajuster les points ----------------
  document.getElementById('comptesBody').addEventListener('submit', function (e) {
    e.preventDefault();
    var f = e.target;
    post('compte_ajuster', { idUser: f.dataset.idUser, delta: f.elements.delta.value }).then(function (r) {
      flash(r.ok, r.message);
      return load();
    }).catch(function () { flash(false, 'Erreur réseau, réessayez.'); });
  });

  // ---------------- Recherche ----------------
  document.getElementById('q').addEventListener('input', applySearch);

  load().catch(function () { flash(false, 'Erreur de chargement.'); });
})();
