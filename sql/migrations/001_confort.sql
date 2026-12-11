ALTER TABLE demandes_livraison ADD COLUMN deleted_at TEXT;
CREATE INDEX idx_demandes_corbeille ON demandes_livraison(deleted_at);

CREATE TABLE preferences_utilisateur (
    id_utilisateur INTEGER PRIMARY KEY REFERENCES utilisateurs(id) ON DELETE CASCADE,
    langue TEXT NOT NULL DEFAULT 'fr' CHECK (langue IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE journal_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_utilisateur INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
    action TEXT NOT NULL CHECK (action IN ('mise_corbeille', 'restauration', 'suppression_definitive')),
    id_demande INTEGER NOT NULL,
    code_suivi TEXT NOT NULL,
    date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_journal_date ON journal_actions(date_action, id);
