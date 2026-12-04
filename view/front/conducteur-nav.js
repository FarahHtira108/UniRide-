
(function () {
  const nav = document.querySelector('header.navbar nav');
  if (!nav || typeof sessionReady === 'undefined' || !sessionReady) return;

  sessionReady.then((s) => {
    if (!s || !s.ok || !s.roles || !s.roles.some((r) => r.toLowerCase().includes('conducteur'))) return;

    const lien = document.createElement('a');
    lien.href = 'vehicules.html';
    lien.textContent = 'Mes véhicules';
    lien.id = 'lienVehicules';
    if (location.pathname.endsWith('vehicules.html')) lien.className = 'actif';

    // placé juste avant « Mon profil » (ou avant Déconnexion à défaut)
    const profil = nav.querySelector('a[href="profil.html"]');
    const cible = profil || document.getElementById('btnDeconnexion');
    nav.insertBefore(lien, cible);
  });
})();
