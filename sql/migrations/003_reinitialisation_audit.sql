CREATE TABLE IF NOT EXISTS jetons_reinitialisation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER NOT NULL REFERENCES utilisateurs(id) ON DELETE CASCADE,
    jeton_hash TEXT NOT NULL UNIQUE,
    expire_le TEXT NOT NULL,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_jetons_reinitialisation_utilisateur ON jetons_reinitialisation(id_utilisateur);

CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
    action TEXT NOT NULL,
    ressource TEXT,
    ressource_id INTEGER,
    details TEXT,
    adresse_ip TEXT,
    user_agent TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_audit_log_utilisateur_date ON AuditLog(utilisateur_id, date_creation);
CREATE INDEX IF NOT EXISTS idx_audit_log_action_date ON AuditLog(action, date_creation);
