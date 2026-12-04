
// Liens « Trajets » et « Mes réservations » dans la barre, pour les utilisateurs connectés
// (la vraie protection est faite par le PHP à chaque requête)
(function () {
  const nav = document.querySelector('header.navbar nav');
  if (!nav || typeof sessionReady === 'undefined' || !sessionReady) return;

  sessionReady.then((s) => {
    if (!s || !s.ok || !s.roles || !s.roles.some((r) => r.toLowerCase().includes('utilisateur'))) return;

    const page = location.pathname.split('/').pop();
    const profil = nav.querySelector('a[href="profil.html"]');
    const cible = profil || document.getElementById('btnDeconnexion');

    [['trajets.html', 'Trajets', 'lienTrajets'], ['reservations.html', 'Mes réservations', 'lienReservations']]
      .forEach(([href, texte, id]) => {
        const lien = document.createElement('a');
        lien.href = href;
        lien.textContent = texte;
        lien.id = id;
        if (page === href) lien.className = 'actif';
        nav.insertBefore(lien, cible);
      });
  });
})();
