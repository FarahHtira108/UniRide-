# UniRide — Module Offres & Fidélité (MVC PHP)

Module PHP en architecture MVC connecté à la base MySQL `uniride`.

## Organisation

```text
index.php                              Routeur principal (?action=...)
config/database.php                    Connexion PDO MySQL (base uniride)
config/api.php                         Clé et configuration API Google Gemini (Front Office)
controllers/
  AuthGuard.php                        Gestion CSRF
  OffreController.php                  Logique et jointures `offre` × `offre_utilisation` × `appuser`
  FideliteController.php               Logique et jointures `fidelitecompte` × `appuser` × `userrole` × `role` × `points_historique`
  OffreFideliteController.php          Contrôleur des vues PHP (accès direct et via index.php)
  GeminiAdvisorService.php             Métier avancé Front Office : Conseiller IA Offres & Fidélité (API Gemini)
  PdfExporter.php                      Métier avancé Back Office : Export PDF natif
models/
  OffreModel.php
  FideliteCompteModel.php
  FideliteHistoriqueModel.php
views/
  front.php                            Vue Front Office (testable directement sans index.php) + Conseiller IA
  back.php                             Vue Back Office (testable directement sans index.php ni mot de passe)
  css/front.css, css/back.css          Feuilles de style
GUIDE_API_GEMINI.md                    Guide d'obtention et de configuration de la clé API Gemini
```

## Accès direct (XAMPP)

- Front Office : `http://localhost/uniride/views/front.php` (ou `http://localhost/uniride/index.php?action=offres`)
- Back Office : `http://localhost/uniride/views/back.php` (ou `http://localhost/uniride/index.php?action=admin_offres`)

## Hooks pour les autres modules

- Trajet terminé : `$fideliteController->ajouterPointsTrajet($idUser, 'Trajet Tunis → Sousse');`
- Réservation confirmée avec un code : `$offreController->utiliserOffre($idUser, $_SESSION['offre_en_cours']['code']);`
