<?php

namespace app\services;

use DateTimeImmutable;

class OptionsListe
{
    public const LIVRAISONS = [
        'suivi' => 'd.code_suivi',
        'destinataire' => 'd.nom_destinataire',
        'destination' => 'd.adresse_destination',
        'etat' => 'd.etat',
        'date' => 'd.date_creation',
        'livreur' => "(SELECT u_tri.nom FROM affectations_livraison a_tri
            JOIN utilisateurs u_tri ON u_tri.id = a_tri.id_livreur
            WHERE a_tri.id_demande_livraison = d.id AND a_tri.est_active = 1 LIMIT 1)",
    ];

    private array $colonnes;
    private string $tri;
    private string $ordre;
    private string $debut;
    private string $fin;
    private array $erreurs = [];
    private string $alerte;

    public function __construct(
        $query,
        array $colonnes,
        string $defaut = 'date',
        string $ordre = 'desc'
    ) {
        $this->colonnes = $colonnes;
        $this->alerte = in_array($query->alerte, ['retard', 'attente_longue'], true)
            ? $query->alerte : '';
        $this->tri =
            is_string($query->tri) && isset($colonnes[$query->tri]) ? $query->tri : $defaut;
        $this->ordre =
            is_string($query->ordre) && in_array($query->ordre, ['asc', 'desc'], true)
                ? $query->ordre
                : $ordre;
        $this->debut = $this->date($query->debut);
        $this->fin = $this->date($query->fin);
        if ($this->debut !== '' && $this->fin !== '' && $this->debut > $this->fin) {
            $this->erreurs[] = 'La date de début doit précéder la date de fin.';
        }
    }

    private function date($valeur): string
    {
        if ($valeur === null || $valeur === '') {
            return '';
        }
        $date =
            is_string($valeur) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valeur)
                ? DateTimeImmutable::createFromFormat('!Y-m-d', $valeur)
                : false;
        if (!$date || $date->format('Y-m-d') !== $valeur) {
            $this->erreurs[] = 'Utilisez une date valide au format année-mois-jour.';
            return '';
        }
        return $valeur;
    }

    public function filtrerDates(
        string &$sql,
        array &$params,
        string $colonne = 'd.date_creation'
    ): void {
        if ($this->erreurs !== []) {
            $sql .= ' AND 1 = 0';
            return;
        }
        if ($this->debut !== '') {
            $sql .= ' AND ' . $colonne . ' >= ?';
            $params[] = $this->debut . ' 00:00:00';
        }
        if ($this->fin !== '') {
            $sql .= ' AND ' . $colonne . ' <= ?';
            $params[] = $this->fin . ' 23:59:59.999999';
        }
    }

    public function ordreSql(string $identifiant = 'd.id'): string
    {
        // Les noms SQL proviennent uniquement de la liste autorisée du contrôleur.
        $direction = strtoupper($this->ordre);
        return ' ORDER BY ' .
            $this->colonnes[$this->tri] .
            ' COLLATE NOCASE ' .
            $direction .
            ', ' .
            $identifiant .
            ' ' .
            $direction;
    }

    public function filtrerAlertes(string &$sql): void
    {
        if ($this->alerte === 'retard') {
            $sql .= " AND d.date_souhaitee < date('now')
                AND d.etat IN ('EN_ATTENTE', 'ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT')";
        } elseif ($this->alerte === 'attente_longue') {
            $sql .= " AND d.etat = 'EN_ATTENTE' AND d.date_creation < datetime('now', '-48 hours')";
        }
    }

    public function vue(string $recherche, string $statut = ''): array
    {
        return [
            'tri' => $this->tri,
            'alerte' => $this->alerte,
            'ordre' => $this->ordre,
            'dateDebut' => $this->debut,
            'dateFin' => $this->fin,
            'erreursFiltres' => array_unique($this->erreurs),
            'listeQuery' => array_filter(
                [
                    'q' => $recherche,
                    'alerte' => $this->alerte,
                    'statut' => $statut,
                    'tri' => $this->tri,
                    'ordre' => $this->ordre,
                    'debut' => $this->debut,
                    'fin' => $this->fin,
                ],
                static function ($valeur) {
                    return $valeur !== '';
                },
            ),
        ];
    }
}
