UNIRIDE - MODULE GESTION DES TRAJETS
====================================

Cette version conserve le projet fourni et ajoute le module de gestion des trajets
connecté à la base uniride.sql du groupe.

FONCTIONNALITES AJOUTEES
- Recherche publique par départ, arrivée, date et prix maximum.
- Détail d'un trajet avec conducteur, véhicule et arrêts.
- Publication d'un trajet par un utilisateur connecté.
- Liste "Mes trajets".
- Modification et suppression par le propriétaire du trajet.
- Gestion de tous les trajets pour un administrateur.
- Liaison obligatoire entre trip.idUser et appuser.idUser.
- Liaison obligatoire entre trip.idVehicule et vehicule.idVehicule.
- Gestion des arrêts dans tripstop.
- Vérification CSRF, validation des champs et contrôle de propriété.

INSTALLATION
1. Garder une copie de sauvegarde du dossier UniRide actuel.
2. Extraire le contenu de ce ZIP dans C:\xampp\htdocs\UniRide (remplacer les fichiers).
3. Ne pas réimporter le SQL si la base uniride est déjà importée correctement.
4. Vérifier config.php : host localhost, base uniride, utilisateur root, mot de passe vide
   (adapter si votre configuration XAMPP est différente).
5. Ouvrir http://localhost/UniRide/index.php?page=trips

IMPORTANT - VEHICULES
La table vehicule est vide dans le dump SQL envoyé par le groupe. Pour publier un trajet,
il faut d'abord qu'un véhicule soit enregistré dans vehicule avec idUser égal à l'identifiant
de l'utilisateur connecté. Le module n'invente pas de véhicule et ne modifie pas la base.
La création/gestion des véhicules reste liée au module Véhicules du groupe.

ROUTES PRINCIPALES
?page=trips              Recherche publique
?page=detail-trajet&id=1 Détail d'un trajet
?page=publier-trajet     Publier (connexion requise)
?page=mes-trajets         Mes trajets (connexion requise)
?page=modifier-trajet&id=1 Modifier (propriétaire ou admin)
?page=gestion-trajets     Tous les trajets (admin)

VERIFICATION
Les fichiers PHP ont été vérifiés avec php -l. Le fonctionnement complet doit être testé
sur votre XAMPP avec les données réelles de vos utilisateurs et véhicules.
