<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../services/Mailer.php';
require_once __DIR__ . '/../services/Captcha.php';

class AuthController
{
    public const TYPES = [
        'consommateur' => 'Consommateur',
        'producteur'   => 'Producteur',
    ];

    public const MAX_TENTATIVES = 5;
    public const FENETRE_TENTATIVES_MIN = 15;
    public const MSG_CAPTCHA = 'Veuillez cocher la case « Je ne suis pas un robot ».';
    public const REGLE_MOT_DE_PASSE = 'Le mot de passe doit contenir entre 8 et 72 caractères, avec au moins une lettre et un chiffre.';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            header('Location: index.php?action=login');
            exit;
        }

        
        $db = Database::getConnexion();
        $stmt = $db->prepare('SELECT statut FROM utilisateur WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);
        $statut = $stmt->fetchColumn();
        if ($statut === false || $statut === 'bloque') {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['login_error'] = 'Votre compte a été bloqué. Contactez un administrateur.';
            header('Location: index.php?action=login');
            exit;
        }
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            http_response_code(403);
            die('Accès refusé : vous n\'avez pas les permissions nécessaires.');
        }
    }

    
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    
    private function existsByEmail(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM utilisateur WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return (bool) $stmt->fetch();
    }

    private function insertUser(UserModel $user): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, password, role, type_user)
             VALUES (:nom, :prenom, :email, :password, :role, :type_user)'
        );
        return $stmt->execute([
            'nom'       => $user->getNom(),
            'prenom'    => $user->getPrenom(),
            'email'     => $user->getEmail(),
            'password'  => $user->getPassword(),
            'role'      => $user->getRole(),
            'type_user' => $user->getTypeUser(),
        ]);
    }

    private function findByEmail(string $email): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    private function createPasswordReset(string $email): ?array
    {
        $user = $this->findByEmail($email);
        if (!$user || $user->isBloque()) return null;
        $email = $user->getEmail();

        $stmt = $this->db->prepare('SELECT 1 FROM password_resets WHERE email = :email AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND) LIMIT 1');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetchColumn()) return null;

        $token = bin2hex(random_bytes(32));
        $stmt = $this->db->prepare('DELETE FROM password_resets WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $stmt = $this->db->prepare('INSERT INTO password_resets (email, token_hash, expires_at) VALUES (:email, :token_hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR))');
        $stmt->execute(['email' => $email, 'token_hash' => hash('sha256', $token)]);
        return ['token' => $token, 'user' => $user];
    }

    private function baseUrl(): string
    {
        if (APP_URL !== '') return rtrim(APP_URL, '/');
        $dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'), '/\\');
        $dir = implode('/', array_map('rawurlencode', explode('/', $dir)));
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
    }

    private function captchaValide(array $post): bool
    {
        return Captcha::verify($post['g-recaptcha-response'] ?? null, $this->clientIp());
    }

    public function requestPasswordReset(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        if (!$this->captchaValide($post)) return [self::MSG_CAPTCHA];
        $email = trim($post['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['Veuillez saisir une adresse email valide.'];

        $reset = $this->createPasswordReset($email);
        if ($reset !== null) {
            $link = $this->baseUrl() . '/index.php?action=reset_password&token=' . urlencode($reset['token']);
            $envoye = Mailer::sendPasswordReset($reset['user']->getEmail(), $reset['user']->getPrenom(), $link);
            if (!$envoye && defined('APP_DEBUG') && APP_DEBUG) {
                $_SESSION['reset_link'] = $link;
            }
        }
        return [];
    }

    public function resetPassword(array $post, string $token): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) return ['Jeton de sécurité invalide. Veuillez réessayer.'];
        $password = $post['password'] ?? '';
        if (!self::motDePasseValide($password)) return [self::REGLE_MOT_DE_PASSE];
        if ($password !== ($post['password_confirm'] ?? '')) return ['Les mots de passe ne correspondent pas.'];
        $stmt = $this->db->prepare('SELECT email FROM password_resets WHERE token_hash = :token_hash AND expires_at > UTC_TIMESTAMP() LIMIT 1');
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        $reset = $stmt->fetch();
        if (!$reset) return ['Ce lien est invalide ou a expiré. Demandez un nouveau lien.'];

        $stmt = $this->db->prepare('SELECT statut FROM utilisateur WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $reset['email']]);
        if ($stmt->fetchColumn() !== 'actif') {
            return ['Ce compte est bloqué. Contactez un administrateur.'];
        }
        $stmt = $this->db->prepare('UPDATE utilisateur SET password = :password WHERE email = :email');
        $stmt->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'email' => $reset['email']]);
        $stmt = $this->db->prepare('DELETE FROM password_resets WHERE email = :email');
        $stmt->execute(['email' => $reset['email']]);
        return [];
    }

    public function findById(int $id): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateur WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    
    public function register(array $post): array
    {
        $errors = [];
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            return $errors;
        }
        if (!$this->captchaValide($post)) {
            return [self::MSG_CAPTCHA];
        }

        $nom             = trim($post['nom'] ?? '');
        $prenom          = trim($post['prenom'] ?? '');
        $email           = trim($post['email'] ?? '');
        $password        = $post['password'] ?? '';
        $passwordConfirm = $post['password_confirm'] ?? '';
        $typeUser        = (string) ($post['type_user'] ?? 'consommateur');

        if ($nom === '' || $prenom === '' || $email === '' || $password === '') {
            $errors[] = "Tous les champs sont obligatoires.";
        }
        if (!isset(self::TYPES[$typeUser])) {
            $errors[] = "Veuillez choisir votre type de compte (consommateur ou producteur).";
        }
        if (!preg_match('/^[\p{L}\s\'\-]{2,50}$/u', $nom) || !preg_match('/^[\p{L}\s\'\-]{2,50}$/u', $prenom)) {
            $errors[] = "Nom et prénom : 2 à 50 caractères (lettres, espaces, ' ou -).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Adresse email invalide.";
        }
        if (!self::motDePasseValide($password)) {
            $errors[] = self::REGLE_MOT_DE_PASSE;
        }
        if ($password !== $passwordConfirm) {
            $errors[] = "Les mots de passe ne correspondent pas.";
        }
        if (!empty($errors)) {
            return $errors;
        }
        if ($this->existsByEmail($email)) {
            $errors[] = "Cet email est déjà utilisé.";
            return $errors;
        }

        $user = new UserModel();
        $user->setNom($nom);
        $user->setPrenom($prenom);
        $user->setEmail($email);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
        $user->setRole('user'); 
        $user->setTypeUser($typeUser);

        if (!$this->insertUser($user)) {
            $errors[] = "Erreur lors de la création du compte.";
        }
        return $errors;
    }

    
    public function login(array $post): array
    {
        $errors = [];
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            return $errors;
        }
        if (!$this->captchaValide($post)) {
            return [self::MSG_CAPTCHA];
        }

        $email    = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        if ($email === '' || $password === '') {
            $errors[] = "Veuillez saisir votre email et votre mot de passe.";
            return $errors;
        }

        $emailKey = mb_strtolower($email);
        $ip = $this->clientIp();
        if ($this->tentativesEchouees($emailKey, $ip) >= self::MAX_TENTATIVES) {
            $errors[] = 'Trop de tentatives échouées. Réessayez dans ' . self::FENETRE_TENTATIVES_MIN . ' minutes.';
            return $errors;
        }

        $user = $this->findByEmail($email);
        if (!$user || !password_verify($password, $user->getPassword())) {
            $this->journaliserTentative($emailKey, $ip, false);
            $restantes = self::MAX_TENTATIVES - $this->tentativesEchouees($emailKey, $ip);
            $errors[] = $restantes > 0
                ? "Email ou mot de passe incorrect. Tentatives restantes : $restantes."
                : 'Trop de tentatives échouées. Réessayez dans ' . self::FENETRE_TENTATIVES_MIN . ' minutes.';
            return $errors;
        }

        if ($user->isBloque()) {
            $errors[] = 'Votre compte a été bloqué par un administrateur. Contactez le support.';
            return $errors;
        }

        if (password_needs_rehash($user->getPassword(), PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            if ($newHash !== false) {
                $this->db->prepare('UPDATE utilisateur SET password = :password WHERE id = :id')
                    ->execute(['password' => $newHash, 'id' => $user->getId()]);
            }
        }

        $this->effacerTentatives($emailKey, $ip);
        self::ouvrirSession($user);
        return [];
    }

    
    public static function ouvrirSession(UserModel $user): void
    {
        session_regenerate_id(true); 
        $_SESSION['user_id']       = $user->getId();
        $_SESSION['username']      = $user->getNomComplet();
        $_SESSION['role']          = $user->getRole();
        $_SESSION['last_activity'] = time();
        unset($_SESSION['login_error']);
    }

    
    private function clientIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue'), 0, 45);
    }

    private function tentativesEchouees(string $email, string $ip): int
    {
        try {
            $this->db->exec('DELETE FROM tentatives_connexion WHERE tentee_le < DATE_SUB(NOW(), INTERVAL 1 DAY)');
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM tentatives_connexion
                  WHERE email = :email AND ip = :ip AND succes = 0
                    AND tentee_le >= DATE_SUB(NOW(), INTERVAL ' . self::FENETRE_TENTATIVES_MIN . ' MINUTE)'
            );
            $stmt->execute(['email' => $email, 'ip' => $ip]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function journaliserTentative(string $email, string $ip, bool $succes): void
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO tentatives_connexion (email, ip, succes) VALUES (:email, :ip, :succes)'
            );
            $stmt->execute(['email' => $email, 'ip' => $ip, 'succes' => $succes ? 1 : 0]);
        } catch (Throwable $e) {
            
        }
    }

    private function effacerTentatives(string $email, string $ip): void
    {
        try {
            $this->db->prepare('DELETE FROM tentatives_connexion WHERE email = :email AND ip = :ip')
                ->execute(['email' => $email, 'ip' => $ip]);
        } catch (Throwable $e) {
            
        }
    }

    public static function motDePasseValide(string $password): bool
    {
        $length = strlen($password);
        return $length >= 8 && $length <= 72
            && preg_match('/\p{L}/u', $password) === 1
            && preg_match('/[0-9]/', $password) === 1;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
