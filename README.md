# UniRide - Covoiturage étudiant (Tunis) - VitaNova Team
1. Importer database/uniride.sql dans phpMyAdmin (schéma V2 du diagramme de classes).
2. Dossier dans C:\xampp\htdocs\uniride  ->  http://localhost/uniride/index.php?page=home
3. Admin de test : admin@uniride.tn / password (à changer).

## Ajouter votre module (même schéma que Vehicle)
Model (app/Models) + Controller (app/Controllers) + vues (app/Views/pages) + routes (app/routes.php) + lien navbar/sidebar.
Protéger avec $this->requireRole('CONDUCTEUR') ou ('ADMIN'). Toujours des requêtes préparées (PDO).
Modules : Nour = véhicules | Farah = trajets | Nassim = réservations + paiements | Aziz = évaluations + favoris | Yosri = messagerie + support | Mohamed = offres + fidélité.

## Sécurité (atelier Sessions & Sécurité PHP)

Modifications alignées sur le workshop PDF :

### Sessions
- `session_boot.php` : `use_strict_mode`, `cookie_httponly`, `cookie_samesite=Lax`
- Expiration par inactivité (30 min)
- `session_regenerate_id(true)` à la connexion (anti-fixation)

### Rôles (dans les contrôleurs)
- Rôles chargés et stockés en session à la connexion
- **Re-vérifiés en base à chaque requête** sensible (jamais seulement au login)
- `AdminController` refuse tout accès si le rôle admin n’est plus présent
- Inscription publique : seuls `Utilisateur` et `Conducteur` (jamais admin)

### CSRF
- Token généré côté serveur, renvoyé avec les réponses `session` / `moi`
- Obligatoire sur toutes les actions POST (écriture)

### Front-office / Back-office
- **Front** (`view/*.html` hors admin-*) : pages publiques + profil utilisateur
- **Back** (`view/admin-*.html`) : accès réservé, garde dans `AdminController` + UI distincte
- Lien Administration visible seulement si le rôle admin est détecté

### Mots de passe
- `password_hash(PASSWORD_DEFAULT)` + `password_verify` uniquement


## Module Gestion des véhicules (Nour)
Même schéma que la gestion d'utilisateur : Model sans SQL, Controller avec toutes les requêtes SQL + routeur JSON, vues front/back.
- `models/Vehicule.php` : attributs, constructeur, getters/setters, `fromArray()`, `toArray()`
- `controleurs/VehiculeController.php` : requêtes SQL préparées, validation PHP, gardes d'accès
- `view/front/vehicules.html|js` (rôle **Conducteur**), `view/front/vehicule.css`, `view/front/conducteur-nav.js` (ajoute le lien « Mes véhicules » dans la barre si l'utilisateur est Conducteur)
- `view/back/admin-vehicules.html|js` (rôle **Administrateur** : liste, statut, suppression)
- Sécurité (workshop) : `session_boot.php`, rôle relu en base à chaque requête, jeton CSRF sur toutes les écritures, un conducteur ne modifie que ses véhicules, affichage sans innerHTML (front) / `esc()` (back).
- Fichiers existants modifiés (lignes AJOUTÉES uniquement) : 4 pages front (+ `<script src="conducteur-nav.js">`) et 3 pages back (+ lien « Véhicules » dans la barre latérale).
