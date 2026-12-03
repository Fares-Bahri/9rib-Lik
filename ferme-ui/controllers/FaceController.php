<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/AuthController.php';





class FaceController
{
    public const SEUIL = 0.5; 
    public const MAX_TENTATIVES = 5;
    public const FENETRE_TENTATIVES_MIN = 15;
    private const CLE_TENTATIVES = '__visage__';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function aVisage(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM visages WHERE utilisateur_id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    public function countActifs(): int
    {
        try {
            return (int) $this->db->query(
                "SELECT COUNT(*) FROM visages v
                   JOIN utilisateur u ON u.id = v.utilisateur_id
                  WHERE u.statut = 'actif' AND u.role = 'user'"
            )->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    public function enregistrer(int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }

        $user = $this->utilisateur($userId);
        if (!$user || $user->isBloque()) {
            return ['Ce compte ne peut pas enregistrer de visage.'];
        }
        if ($user->getRole() === 'admin') {
            return ['La connexion par visage est réservée aux comptes utilisateurs.'];
        }

        $descripteur = $this->lireDescripteur($post['descripteur'] ?? null);
        if ($descripteur === null) {
            return ['Le descripteur facial est invalide. Réessayez la capture.'];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO visages (utilisateur_id, descripteur)
             VALUES (:id, :descripteur)
             ON DUPLICATE KEY UPDATE descripteur = VALUES(descripteur), cree_le = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            'id'          => $userId,
            'descripteur' => json_encode($descripteur, JSON_UNESCAPED_SLASHES),
        ]);

        return [];
    }

    public function supprimer(int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        }
        $this->db->prepare('DELETE FROM visages WHERE utilisateur_id = :id')->execute(['id' => $userId]);
        return [];
    }

    


    public function connexion(array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'error' => 'Session expirée. Rechargez la page.'];
        }

        $ip = $this->clientIp();
        if ($this->tentativesEchouees($ip) >= self::MAX_TENTATIVES) {
            return [
                'ok'    => false,
                'error' => 'Trop de tentatives échouées. Réessayez dans ' . self::FENETRE_TENTATIVES_MIN . ' minutes.',
            ];
        }

        $descripteur = $this->lireDescripteur($post['descripteur'] ?? null);
        if ($descripteur === null) {
            $this->journaliserTentative($ip);
            return ['ok' => false, 'error' => 'Visage non reconnu. Réessayez ou utilisez votre mot de passe.'];
        }

        $stmt = $this->db->query(
                "SELECT v.utilisateur_id, v.descripteur
                   FROM visages v
                   JOIN utilisateur u ON u.id = v.utilisateur_id
                  WHERE u.statut = 'actif' AND u.role = 'user'"
        );

        $meilleurId = null;
        $meilleureDistance = self::SEUIL;
        foreach ($stmt as $row) {
            $reference = json_decode((string) $row['descripteur'], true);
            if (!is_array($reference) || count($reference) !== 128) {
                continue;
            }
            $distance = $this->distance($descripteur, $reference);
            if ($distance !== null && $distance < $meilleureDistance) {
                $meilleureDistance = $distance;
                $meilleurId = (int) $row['utilisateur_id'];
            }
        }

        $user = $meilleurId !== null ? $this->utilisateur($meilleurId) : null;
        if (!$user || $user->isBloque()) {
            $this->journaliserTentative($ip);
            return ['ok' => false, 'error' => 'Visage non reconnu. Réessayez ou utilisez votre mot de passe.'];
        }

        $this->effacerTentatives($ip);
        AuthController::ouvrirSession($user);
        return ['ok' => true, 'redirect' => 'index.php?action=home'];
    }

    

    private function utilisateur(int $id): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    private function lireDescripteur(mixed $brut): ?array
    {
        if (is_string($brut)) {
            $brut = json_decode($brut, true);
        }
        if (!is_array($brut) || count($brut) !== 128) {
            return null;
        }
        $descripteur = [];
        foreach ($brut as $valeur) {
            if (!is_int($valeur) && !is_float($valeur)) {
                return null;
            }
            $flottant = (float) $valeur;
            if (!is_finite($flottant) || abs($flottant) > 10) {
                return null;
            }
            $descripteur[] = round($flottant, 6);
        }
        return $descripteur;
    }

    private function distance(array $a, array $b): ?float
    {
        $somme = 0.0;
        for ($i = 0; $i < 128; $i++) {
            $delta = (float) $a[$i] - (float) $b[$i];
            $somme += $delta * $delta;
        }
        return sqrt($somme);
    }

    private function clientIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue'), 0, 45);
    }

    private function tentativesEchouees(string $ip): int
    {
        try {
            $this->db->exec('DELETE FROM tentatives_connexion WHERE tentee_le < DATE_SUB(NOW(), INTERVAL 1 DAY)');
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM tentatives_connexion
                  WHERE email = :email AND ip = :ip AND succes = 0
                    AND tentee_le >= DATE_SUB(NOW(), INTERVAL ' . self::FENETRE_TENTATIVES_MIN . ' MINUTE)'
            );
            $stmt->execute(['email' => self::CLE_TENTATIVES, 'ip' => $ip]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function journaliserTentative(string $ip): void
    {
        try {
            $stmt = $this->db->prepare('INSERT INTO tentatives_connexion (email, ip, succes) VALUES (:email, :ip, 0)');
            $stmt->execute(['email' => self::CLE_TENTATIVES, 'ip' => $ip]);
        } catch (Throwable $e) {
            
        }
    }

    private function effacerTentatives(string $ip): void
    {
        try {
            $this->db->prepare('DELETE FROM tentatives_connexion WHERE email = :email AND ip = :ip')
                ->execute(['email' => self::CLE_TENTATIVES, 'ip' => $ip]);
        } catch (Throwable $e) {
            
        }
    }
}
