PRAGMA foreign_keys = ON;

-- Comptes de test : mot de passe commun « Test1234 »
INSERT OR IGNORE INTO utilisateurs
    (id, nom, courriel, telephone, mot_de_passe_chiffre, role, est_actif)
VALUES
    (1, 'Aina Rakoto', 'client@test.mg', '034 12 345 67', '$2y$10$2KOTkyJIG9zTNvXd8rnhY.cEu0ny8o/xuY.gzL.oWCGeP6/h8FYdy', 'CLIENT', 1),
    (2, 'Noro Rabe', 'client2@test.mg', '034 76 543 21', '$2y$10$2KOTkyJIG9zTNvXd8rnhY.cEu0ny8o/xuY.gzL.oWCGeP6/h8FYdy', 'CLIENT', 1),
    (3, 'Tojo Ralison', 'livreur@test.mg', '032 11 223 34', '$2y$10$2KOTkyJIG9zTNvXd8rnhY.cEu0ny8o/xuY.gzL.oWCGeP6/h8FYdy', 'LIVREUR', 1),
    (4, 'Mialy Andria', 'gestionnaire@test.mg', '033 44 556 67', '$2y$10$2KOTkyJIG9zTNvXd8rnhY.cEu0ny8o/xuY.gzL.oWCGeP6/h8FYdy', 'GESTIONNAIRE', 1),
    (5, 'Admin Livraison', 'admin@test.mg', '032 98 765 43', '$2y$10$2KOTkyJIG9zTNvXd8rnhY.cEu0ny8o/xuY.gzL.oWCGeP6/h8FYdy', 'ADMINISTRATEUR', 1);

INSERT OR IGNORE INTO demandes_livraison
    (id, code_suivi, id_client, adresse_collecte, adresse_destination,
     nom_destinataire, telephone_destinataire, description_colis, poids,
     date_souhaitee, commentaire, etat)
VALUES
    (1, 'LIV-2026-001', 1, '12 rue des Jasmins, Analakely', '24 avenue de l’Indépendance, Antanimena',
     'Miora Rabe', '034 00 000 01', 'Colis fragile : articles de papeterie', 2.5,
     '2026-12-08', 'Appeler avant la livraison.', 'EN_ATTENTE'),
    (2, 'LIV-2026-002', 1, '8 rue du Lac, Anosy', '15 rue du Marché, Ankorondrano',
     'Hery Andria', '034 00 000 02', 'Petit carton de vêtements', 1.2,
     '2026-12-09', NULL, 'ACCEPTEE'),
    (3, 'LIV-2026-003', 2, '3 lotissement Ambatonakanga', '18 route d’Ivandry, Ivandry',
     'Soa Ralison', '034 00 000 03', 'Commande électronique', 3.8,
     '2026-12-10', 'Ne pas laisser devant la porte.', 'EN_TRANSIT'),
    (4, 'LIV-2026-004', 2, '20 avenue du Général', '5 rue des Écoles, Ambohijatovo',
     'Fara Noro', '034 00 000 04', 'Sac de produits alimentaires', 5.0,
     '2026-12-11', NULL, 'LIVREE');

INSERT OR IGNORE INTO affectations_livraison
    (id, id_demande_livraison, id_livreur, id_gestionnaire, est_active)
VALUES
    (1, 2, 3, 4, 1),
    (2, 3, 3, 4, 1),
    (3, 4, 3, 4, 1);

INSERT OR IGNORE INTO historique_etats_livraison
    (id, id_demande_livraison, ancien_etat, nouvel_etat, id_utilisateur, commentaire)
VALUES
    (1, 1, NULL, 'EN_ATTENTE', 1, 'Demande créée par le client.'),
    (2, 2, 'EN_ATTENTE', 'ACCEPTEE', 4, 'Demande acceptée par le gestionnaire.'),
    (3, 2, 'ACCEPTEE', 'AFFECTEE', 4, 'Mission affectée au livreur.'),
    (4, 3, 'AFFECTEE', 'RECUPEREE', 3, 'Colis récupéré auprès du client.'),
    (5, 3, 'RECUPEREE', 'EN_TRANSIT', 3, 'Colis en cours de livraison.'),
    (6, 4, 'EN_TRANSIT', 'LIVREE', 3, 'Colis remis au destinataire.');

INSERT OR IGNORE INTO resultats_livraison
    (id, id_demande_livraison, nom_personne_reception, motif_echec, date_livraison)
VALUES
    (1, 4, 'Fara Noro', NULL, '2026-12-07 10:30:00');
