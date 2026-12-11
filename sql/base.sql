PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    courriel TEXT NOT NULL UNIQUE,
    telephone TEXT,
    mot_de_passe_chiffre TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('CLIENT', 'GESTIONNAIRE', 'LIVREUR', 'ADMINISTRATEUR')),
    est_actif INTEGER NOT NULL DEFAULT 1 CHECK (est_actif IN (0, 1)),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS jetons_reinitialisation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL,
    jeton_hash TEXT NOT NULL UNIQUE,
    expire_le TEXT NOT NULL,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_jetons_reinitialisation_utilisateur
    ON jetons_reinitialisation(id_utilisateur);

CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    action TEXT NOT NULL,
    ressource TEXT,
    ressource_id INTEGER,
    details TEXT,
    adresse_ip TEXT,
    user_agent TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_audit_log_utilisateur_date
    ON AuditLog(utilisateur_id, date_creation);
CREATE INDEX IF NOT EXISTS idx_audit_log_action_date
    ON AuditLog(action, date_creation);

CREATE TABLE IF NOT EXISTS demandes_livraison (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code_suivi TEXT NOT NULL UNIQUE,
    id_client INTEGER NOT NULL,
    adresse_collecte TEXT NOT NULL,
    adresse_destination TEXT NOT NULL,
    nom_destinataire TEXT NOT NULL,
    telephone_destinataire TEXT NOT NULL,
    description_colis TEXT NOT NULL,
    poids REAL,
    date_souhaitee TEXT,
    commentaire TEXT,
    etat TEXT NOT NULL DEFAULT 'EN_ATTENTE' CHECK (etat IN ('EN_ATTENTE','ACCEPTEE','REFUSEE','ANNULEE','AFFECTEE','RECUPEREE','EN_TRANSIT','LIVREE','ECHEC')),
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_client) REFERENCES utilisateurs(id)
);

CREATE TABLE IF NOT EXISTS affectations_livraison (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_demande_livraison INTEGER NOT NULL,
    id_livreur INTEGER NOT NULL,
    id_gestionnaire INTEGER NOT NULL,
    date_affectation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    est_active INTEGER NOT NULL DEFAULT 1 CHECK (est_active IN (0, 1)),
    FOREIGN KEY (id_demande_livraison) REFERENCES demandes_livraison(id),
    FOREIGN KEY (id_livreur) REFERENCES utilisateurs(id),
    FOREIGN KEY (id_gestionnaire) REFERENCES utilisateurs(id)
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_affectation_active_unique ON affectations_livraison(id_demande_livraison) WHERE est_active = 1;

CREATE TABLE IF NOT EXISTS historique_etats_livraison (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_demande_livraison INTEGER NOT NULL,
    ancien_etat TEXT,
    nouvel_etat TEXT NOT NULL CHECK (nouvel_etat IN ('EN_ATTENTE','ACCEPTEE','REFUSEE','ANNULEE','AFFECTEE','RECUPEREE','EN_TRANSIT','LIVREE','ECHEC')),
    id_utilisateur INTEGER NOT NULL,
    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    commentaire TEXT,
    FOREIGN KEY (id_demande_livraison) REFERENCES demandes_livraison(id),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateurs(id)
);

CREATE TABLE IF NOT EXISTS resultats_livraison (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_demande_livraison INTEGER NOT NULL UNIQUE,
    nom_personne_reception TEXT,
    motif_echec TEXT,
    date_livraison TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_demande_livraison) REFERENCES demandes_livraison(id)
);

CREATE INDEX IF NOT EXISTS idx_demandes_client ON demandes_livraison(id_client);
CREATE INDEX IF NOT EXISTS idx_demandes_etat ON demandes_livraison(etat);
CREATE INDEX IF NOT EXISTS idx_affectations_livreur ON affectations_livraison(id_livreur);
CREATE INDEX IF NOT EXISTS idx_historique_demande ON historique_etats_livraison(id_demande_livraison);
