# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Tsinjo99 |
| ETU 1 (numéro étudiant du membre 1) | ETU004373 |
| Membre 2 (nom, prénom) | EddyProsper |
| ETU 2 (numéro étudiant du membre 2) | ETU004095 |
| Contexte choisi (gargote, papeterie, autre) | autre |
| Nom du projet | Livraison |
| Adresse du dépôt Git | https://github.com/Fiavy98/Livraison.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 05/12/2026 |
| 2 | Environnement installé | Terminé | 06/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 06/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 05/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 05/12/2026  |
| 6 | Première entité de bout en bout (clients) | En cours | 07/12/2026 |
| 7 | Authentification et rôles | Terminé | 06/12/2026 |
| 8 | Maquettes et retours visuels | À faire | 08/12/2026 |
| 9 | Jalon de fin de séance | À faire  | 07/12/2026  |
| 9 | Jalon de fin de séance | À faire  | 07/12/2026  |


---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [ ] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Terminé

**Difficultés rencontrées :** conflit, configuration du sqlite oublie,
i
---

## Étape 2 : Environnement

- [x] PHP installé (version : 8)
- [x] Composer installé (version : 2)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** La configuration SQLite a été oubliée au début ; la connexion PDO SQLite est maintenant configurée dans l'application.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [ ] Choix de départ : minimal / squelette (barrer la mention inutile)
- [ ] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
- navigateur : ``http://localhost:8000/``
- route : ``$router->get('/', [Controleur::class, 'accueil'], false, 'accueil');``
- repose : Hello World 
---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**
| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter l'accueil | ✓ | ✓ | ✓ | ✓ |
| Connexion | x | ✓ | ✓ | ✓ |
| Inscription client | ✓ | x | x | x |
| Tableau de bord client | x | ✓ | x | x |
| Gérer les demandes et affecter un livreur | x | x | ✓ | ✓ |


**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Protection des accès par rôle | Les routes client, gestionnaire et livreur sont regroupées avec des middlewares de rôle. Le middleware vérifie la session et le rôle avant de laisser accéder à l'espace correspondant. | `app/middlewares/RoleMiddleware.php`, `ClientMiddleware.php`, `GestionMiddleware.php`, `LivreurMiddleware.php` |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ ] Fichier `schema.sql` écrit
- [ ] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

`utilisateurs` (courriel unique, rôle, activation), `demandes_livraison` (code de suivi unique, client, état), `affectations_livraison`, `historique_etats_livraison` et `resultats_livraison`. Les relations utilisent des clés étrangères. Les états sont limités par des contraintes SQL. Les scripts correspondants sont nommés `sql/base.sql` et `sql/data.sql`.

**Difficultés rencontrées :** La configuration SQLite a été oubliée au début ; le schéma, les données de démonstration et la connexion PDO sont désormais présents.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07/12/2026 |  |
| Pagination | [x] | 07/12/2026 |  |
| Détail | [x] | 07/12/2026 |  |
| Page 404 pour un identifiant inexistant | [x] | 07/12/2026 |  |
| Formulaire de création avec validation côté serveur | [x] | 07/12/2026 |  |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Les demandes du client sont lues et créées avec des requêtes PDO préparées. La liste est filtrable et paginée ; le détail et l'annulation vérifient que la demande appartient au client connecté. La création valide les champs, le téléphone et le poids, puis génère un code de suivi unique et ajoute une entrée à l'historique. La modification générale et la suppression ne sont pas implémentées.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 07/12/2026 |  |
| Connexion avec mot de passe haché | [x] | 07/12/2026 |  |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [x] | 07/12/2026 |  |
| Contrôle des droits sur chaque route | [x] | 07/12/2026 |  |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Le détail d'une demande client est recherché avec l'identifiant de la demande et celui du client de la session ; une demande d'un autre client n'est donc pas retournée et produit une réponse 404. Les middlewares vérifient aussi le rôle sur les groupes de routes. Tests automatisés ou résultats manuels à documenter.

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Layout commun, navigation adaptée à l'espace, composants partagés pour les listes, détails, tableaux de bord et états vides ; feuille de style commune avec adaptation aux petits écrans.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 05/12/2026 | … | Organisation du binôme, lecture du cahier des charges, début du modèle de données | Compléter les fonctionnalités et la documentation | Conflit, configuration SQLite oubliée |
| 06/12/2026 | … | Environnement, installation FlightPHP et première route, authentification et rôles (statuts initiaux) | Vérifier les fonctionnalités sur les deux environnements | À confirmer |
| 07/12/2026 | … | Schéma et données SQLite, demandes client, profil, vues et contrôles d'accès présents dans le code | Déconnexion, tests métier, finaliser gestionnaire et livreur | Aucun blocage technique confirmé |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Tsinjo99 | sauelette,base de donnes,repository,l'authentification, le profil client et les demandes de livraison. |
| EddyProsper | le écrans d'aperçu gestionnaire/livreur et les structures opérationnelles. |

---

## Bilan du binôme

**Points réussis :** Le schéma SQLite, les données de démonstration, l'authentification par mot de passe haché, les protections par rôle et le parcours de consultation/création/annulation des demandes client sont présents.

**Difficultés principales du projet :** conflit et configuration SQLite oubliée au début du projet.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routage avec FlightPHP, traitement de formulaires GET/POST, sessions, contrôle des rôles, requêtes PDO préparées et rendu des vues.

**Points à reprendre avec l'enseignant :** Tests des autorisations et transitions d'état ; déconnexion ; mise en œuvre des actions gestionnaire et livreur. Les routes d'action présentes dans l'aperçu devront aussi être reliées à des formulaires POST conformément au cahier des charges.
