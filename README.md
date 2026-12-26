# UniRide - Module Gestion offre et fidélité (MVC PHP)

```
uniride/
├── index.php                   point d'entrée unique + routage (?action=...)
├── database.sql                tables : offre, fidelite_compte, fidelite_historique, offre_utilisation
├── config/database.php         connexion PDO (Singleton)
├── controllers/
│   ├── AuthGuard.php           session, rôle, CSRF, flash
│   ├── OffreController.php     requêtes SQL + logique des offres
│   └── FideliteController.php  requêtes SQL + logique des points / niveaux
├── models/
│   ├── OffreModel.php
│   ├── FideliteCompteModel.php
│   └── FideliteHistoriqueModel.php
└── views/
    ├── front.html              frontoffice (HTML)
    ├── back.html               backoffice  (HTML)
    ├── css/  front.css, back.css
    └── js/   front.js, back.js (appellent les contrôleurs en JSON)
```

## Routes
| Action | Accès | Rôle |
|---|---|---|
| `?action=offres` | user connecté | page front (views/front.html) |
| `?action=api_front` (JSON) | user connecté | offres + compte + historique |
| `?action=appliquer_code` (POST) | user connecté | vérifie le code |
| `?action=admin_offres` | admin | page back (views/back.html) |
| `?action=api_back` (JSON) | admin | stats + offres + comptes |
| `offre_save`, `offre_desactiver`, `offre_supprimer`, `compte_ajuster` (POST) | admin | actions back |

## Hooks pour les autres modules
- Trajet terminé  : `$fideliteController->ajouterPointsTrajet($idUser, 'Trajet Tunis → Sousse');`
- Réservation confirmée avec un code : `$offreController->utiliserOffre($idUser, $_SESSION['offre_en_cours']['code']);`

## À adapter
- Nom de la table utilisateur : `AppUser` (database.sql + `FideliteController::USER_TABLE`)
- Session attendue (comme dans le workshop) : `$_SESSION['user_id']`, `$_SESSION['role']` ('admin'/'user'), `$_SESSION['username']`
- `AuthGuard::LOGIN_URL` = page de connexion du module Authentification
