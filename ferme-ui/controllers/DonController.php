<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/DonModel.php';

class DonController
{
    public const TYPES_DON = [
        'financier'   => 'Financier',
        'alimentaire' => 'Alimentaire',
        'materiel'    => 'Matériel',
    ];

    public const STATUTS = [
        'en_attente' => 'En attente',
        'accepte'    => 'Accepté',
        'refuse'     => 'Refusé',
    ];

    private const MONTANT_MAX = 1000000;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    
    
    public function findAll(string $q = '', string $type = '', string $statut = '', int $associationId = 0): array
    {
        $sql = 'SELECT d.*, a.nom AS association_nom FROM don d
                JOIN association a ON a.id_association = d.id_association WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (d.nom_donneur LIKE :q1 OR d.email_donneur LIKE :q2 OR d.description LIKE :q3 OR a.nom LIKE :q4)';
            $params['q1'] = $params['q2'] = $params['q3'] = $params['q4'] = '%' . $q . '%';
        }
        if (isset(self::TYPES_DON[$type])) {
            $sql .= ' AND d.type_don = :type';
            $params['type'] = $type;
        }
        if (isset(self::STATUTS[$statut])) {
            $sql .= ' AND d.statut = :statut';
            $params['statut'] = $statut;
        }
        if ($associationId > 0) {
            $sql .= ' AND d.id_association = :association';
            $params['association'] = $associationId;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY d.date_don DESC, d.id_don DESC');
        $stmt->execute($params);
        return array_map(fn(array $r) => DonModel::fromArray($r), $stmt->fetchAll());
    }

    
    public function findForUser(int $userId, string $email): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, a.nom AS association_nom FROM don d
             JOIN association a ON a.id_association = d.id_association
             WHERE d.id_utilisateur = :uid
                OR (d.id_utilisateur IS NULL AND LOWER(d.email_donneur) = LOWER(:email))
             ORDER BY d.date_don DESC, d.id_don DESC'
        );
        $stmt->execute(['uid' => $userId, 'email' => $email]);
        return array_map(fn(array $r) => DonModel::fromArray($r), $stmt->fetchAll());
    }

    public function findById(int $id): ?DonModel
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, a.nom AS association_nom FROM don d
             JOIN association a ON a.id_association = d.id_association
             WHERE d.id_don = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? DonModel::fromArray($row) : null;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM don')->fetchColumn();
    }

    public function countByStatut(string $statut): int
    {
        if (!isset(self::STATUTS[$statut])) {
            return 0;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM don WHERE statut = :statut');
        $stmt->execute(['statut' => $statut]);
        return (int) $stmt->fetchColumn();
    }

    
    public static function statutClasse(string $statut): string
    {
        return match ($statut) {
            'accepte' => 'accepte',
            'refuse'  => 'refuse',
            default   => 'attente',
        };
    }

    
    public function validate(array $post, int $associationId): array
    {
        $errors = [];
        $nom   = trim((string) ($post['nom_donneur'] ?? ''));
        $email = trim((string) ($post['email_donneur'] ?? ''));
        $type  = (string) ($post['type_don'] ?? '');
        $desc  = trim((string) ($post['description'] ?? ''));

        if (!preg_match("/^[\p{L}\s'.\-]{2,100}$/u", $nom)) {
            $errors[] = "Nom du donneur : 2 à 100 caractères (lettres, espaces, ' , - ou .).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            $errors[] = 'Adresse email invalide.';
        }
        if (!isset(self::TYPES_DON[$type])) {
            $errors[] = 'Type de don invalide.';
        }
        if (mb_strlen($desc) < 5 || mb_strlen($desc) > 1000) {
            $errors[] = 'La description doit contenir entre 5 et 1000 caractères.';
        }
        if ($type === 'financier') {
            $montant = str_replace(',', '.', trim((string) ($post['montant'] ?? '')));
            if (!is_numeric($montant) || (float) $montant <= 0) {
                $errors[] = 'Le montant doit être un nombre supérieur à 0 pour un don financier.';
            } elseif ((float) $montant > self::MONTANT_MAX) {
                $errors[] = 'Le montant ne doit pas dépasser ' . number_format(self::MONTANT_MAX, 0, ',', ' ') . ' TND.';
            }
        }
        if (!$this->associationExists($associationId)) {
            $errors[] = "L'association bénéficiaire est introuvable.";
        }
        return $errors;
    }

    public function fromPost(array $post, int $associationId, ?int $idUtilisateur = null): DonModel
    {
        $type = (string) ($post['type_don'] ?? '');
        $montant = null;
        if ($type === 'financier') {
            $montant = (float) str_replace(',', '.', trim((string) ($post['montant'] ?? '0')));
        }

        $d = new DonModel();
        $d->setTypeDon($type);
        $d->setMontant($montant);
        $d->setDescription(trim((string) ($post['description'] ?? '')));
        $d->setNomDonneur(trim((string) ($post['nom_donneur'] ?? '')));
        $d->setEmailDonneur(trim((string) ($post['email_donneur'] ?? '')));
        $d->setStatut('en_attente');
        $d->setIdAssociation($associationId);
        $d->setIdUtilisateur($idUtilisateur);
        return $d;
    }

    
    public function save(DonModel $d): int
    {
        $this->db->prepare(
            'INSERT INTO don (type_don, montant, description, nom_donneur, email_donneur, statut, id_association, id_utilisateur)
             VALUES (:type, :montant, :description, :nom, :email, :statut, :association, :utilisateur)'
        )->execute([
            'type'        => $d->getTypeDon(),
            'montant'     => $d->getMontant(),
            'description' => $d->getDescription(),
            'nom'         => $d->getNomDonneur(),
            'email'       => $d->getEmailDonneur(),
            'statut'      => $d->getStatut(),
            'association' => $d->getIdAssociation(),
            'utilisateur' => $d->getIdUtilisateur(),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateStatut(int $idDon, string $statut): bool
    {
        if ($idDon <= 0 || !isset(self::STATUTS[$statut])) {
            return false;
        }
        $stmt = $this->db->prepare('UPDATE don SET statut = :statut WHERE id_don = :id');
        $stmt->execute(['statut' => $statut, 'id' => $idDon]);
        return $stmt->rowCount() > 0;
    }

    private function associationExists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT id_association FROM association WHERE id_association = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetch();
    }
}
