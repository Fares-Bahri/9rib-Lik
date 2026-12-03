<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AssociationModel.php';

class AssociationController
{
    public const DOMAINES = ['Environnement', 'Éducation', 'Santé', 'Alimentation', 'Culture', 'Aide sociale', 'Animaux', 'Sport', 'Autre'];
    public const IMAGE_REL = 'assets/uploads/associations';
    public const IMAGE_DEFAUT = 'assets/img/association-default.svg';
    private const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    
    
    public function findAll(string $q = '', string $domaine = ''): array
    {
        $sql = 'SELECT a.*, (SELECT COUNT(*) FROM don d WHERE d.id_association = a.id_association) AS nb_dons
                FROM association a WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (a.nom LIKE :q1 OR a.adresse LIKE :q2 OR a.domaine LIKE :q3 OR a.email LIKE :q4)';
            $params['q1'] = $params['q2'] = $params['q3'] = $params['q4'] = '%' . $q . '%';
        }
        if ($domaine !== '') {
            $sql .= ' AND a.domaine = :domaine';
            $params['domaine'] = $domaine;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY a.nom ASC');
        $stmt->execute($params);
        return array_map(fn(array $r) => AssociationModel::fromArray($r), $stmt->fetchAll());
    }

    public function findById(int $id): ?AssociationModel
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, (SELECT COUNT(*) FROM don d WHERE d.id_association = a.id_association) AS nb_dons
             FROM association a WHERE a.id_association = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? AssociationModel::fromArray($row) : null;
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM association')->fetchColumn();
    }

    
    public static function imageSrc(AssociationModel $a): string
    {
        $image = str_replace('\\', '/', $a->getImage());
        if ($image !== '' && is_file(__DIR__ . '/../' . $image)) {
            return $image;
        }
        return self::IMAGE_DEFAUT;
    }

    
    public function validate(array $post, array $files = []): array
    {
        $errors = [];
        $nom     = trim((string) ($post['nom'] ?? ''));
        $desc    = trim((string) ($post['description'] ?? ''));
        $adresse = trim((string) ($post['adresse'] ?? ''));
        $email   = trim((string) ($post['email'] ?? ''));
        $tel     = trim((string) ($post['telephone'] ?? ''));
        $date    = trim((string) ($post['date_creation'] ?? ''));
        $domaine = (string) ($post['domaine'] ?? '');

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors[] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }
        if (mb_strlen($desc) < 10 || mb_strlen($desc) > 1000) {
            $errors[] = 'La description doit contenir entre 10 et 1000 caractères.';
        }
        if ($adresse === '' || mb_strlen($adresse) > 150) {
            $errors[] = "L'adresse est obligatoire (150 caractères maximum).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            $errors[] = 'Adresse email invalide.';
        }
        if (!preg_match('/^[0-9+().\s\-]{6,30}$/', $tel)) {
            $errors[] = 'Numéro de téléphone invalide (6 à 30 caractères : chiffres, espaces, +, -, parenthèses).';
        }
        if ($date === '') {
            $errors[] = 'La date de création est obligatoire.';
        } else {
            $d = DateTime::createFromFormat('Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date) {
                $errors[] = 'Date de création invalide.';
            } elseif ($d > new DateTime('today')) {
                $errors[] = 'La date de création ne peut pas être dans le futur.';
            }
        }
        if (!in_array($domaine, self::DOMAINES, true)) {
            $errors[] = 'Domaine invalide.';
        }

        $file = $files['image'] ?? null;
        if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $errors[] = "L'envoi de l'image a échoué. Réessayez avec un fichier plus petit.";
            } elseif (($file['size'] ?? 0) > self::MAX_IMAGE_BYTES) {
                $errors[] = "L'image ne doit pas dépasser 2 Mo.";
            } else {
                $info = @getimagesize($file['tmp_name']);
                $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
                if (!is_array($info) || !in_array((int) ($info[2] ?? 0), $allowed, true)) {
                    $errors[] = "Format non pris en charge. Utilisez une image JPG, PNG ou WebP.";
                }
            }
        }
        return $errors;
    }

    public function fromPost(array $post, int $id = 0): AssociationModel
    {
        $a = new AssociationModel();
        $a->setIdAssociation($id);
        $a->setNom(trim((string) ($post['nom'] ?? '')));
        $a->setDescription(trim((string) ($post['description'] ?? '')));
        $a->setAdresse(trim((string) ($post['adresse'] ?? '')));
        $a->setEmail(trim((string) ($post['email'] ?? '')));
        $a->setTelephone(trim((string) ($post['telephone'] ?? '')));
        $a->setDateCreation(trim((string) ($post['date_creation'] ?? '')));
        $a->setDomaine((string) ($post['domaine'] ?? ''));
        return $a;
    }

    
    
    public function save(AssociationModel $a, array $files = []): array
    {
        [$nouvelleImage, $erreur] = $this->storeImage($files, $a->getIdAssociation());
        if ($erreur !== null) {
            return [$erreur];
        }

        $ancienneImage = $a->getImage();
        if ($nouvelleImage !== null) {
            $a->setImage($nouvelleImage);
        }

        $params = [
            'nom'         => $a->getNom(),
            'description' => $a->getDescription(),
            'adresse'     => $a->getAdresse(),
            'email'       => $a->getEmail(),
            'telephone'   => $a->getTelephone(),
            'date'        => $a->getDateCreation(),
            'domaine'     => $a->getDomaine(),
            'image'       => $a->getImage() !== '' ? $a->getImage() : null,
        ];

        if ($a->getIdAssociation() > 0) {
            $params['id'] = $a->getIdAssociation();
            $this->db->prepare(
                'UPDATE association SET nom = :nom, description = :description, adresse = :adresse,
                 email = :email, telephone = :telephone, date_creation = :date, domaine = :domaine, image = :image
                 WHERE id_association = :id'
            )->execute($params);
        } else {
            $this->db->prepare(
                'INSERT INTO association (nom, description, adresse, email, telephone, date_creation, domaine, image)
                 VALUES (:nom, :description, :adresse, :email, :telephone, :date, :domaine, :image)'
            )->execute($params);
            $a->setIdAssociation((int) $this->db->lastInsertId());
        }

        if ($nouvelleImage !== null && $ancienneImage !== '' && $ancienneImage !== $nouvelleImage) {
            $this->deleteImageFile($ancienneImage);
        }
        return [];
    }

    
    public function delete(int $id): void
    {
        $association = $this->findById($id);
        
        $this->db->prepare('DELETE FROM association WHERE id_association = :id')->execute(['id' => $id]);
        if ($association) {
            $this->deleteImageFile($association->getImage());
        }
    }

    
    
    private function storeImage(array $files, int $id): array
    {
        $file = $files['image'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return [null, "L'envoi de l'image a échoué. Réessayez."];
        }

        $info = @getimagesize($file['tmp_name']);
        $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $type = is_array($info) ? (int) ($info[2] ?? 0) : 0;
        if (!isset($allowed[$type])) {
            return [null, 'Format non pris en charge. Utilisez une image JPG, PNG ou WebP.'];
        }

        $dir = __DIR__ . '/../' . self::IMAGE_REL;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return [null, "Impossible de préparer le dossier des images."];
        }

        $name = 'association_' . ($id > 0 ? $id : bin2hex(random_bytes(4))) . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$type];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            return [null, "Impossible d'enregistrer l'image. Vérifiez les droits du dossier."];
        }
        return [self::IMAGE_REL . '/' . $name, null];
    }

    private function deleteImageFile(string $image): void
    {
        $image = str_replace('\\', '/', $image);
        if ($image === '' || !str_starts_with($image, self::IMAGE_REL . '/')) {
            return;
        }

        $path = realpath(__DIR__ . '/../' . $image);
        $dir  = realpath(__DIR__ . '/../' . self::IMAGE_REL);
        if ($path === false || $dir === false) {
            return;
        }

        $dir = rtrim(str_replace('\\', '/', $dir), '/') . '/';
        $normalizedPath = str_replace('\\', '/', $path);
        if (str_starts_with($normalizedPath, $dir) && is_file($path)) {
            @unlink($path);
        }
    }
}
