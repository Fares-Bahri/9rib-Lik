<?php

declare(strict_types=1);


ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}
session_start();


$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();


header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Permissions-Policy: camera=(self), microphone=(), geolocation=()");
header('X-Permitted-Cross-Domain-Policies: none');
header('Cross-Origin-Opener-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://www.google.com/recaptcha/ https://www.gstatic.com/recaptcha/; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; frame-src https://www.google.com/recaptcha/ https://recaptcha.google.com/recaptcha/; img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'; object-src 'none'");
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}


require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/FermeController.php';
require_once __DIR__ . '/controllers/ProduitController.php';
require_once __DIR__ . '/controllers/ProfileController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/AssistantController.php';
require_once __DIR__ . '/controllers/FaceController.php';
require_once __DIR__ . '/controllers/AssociationController.php';
require_once __DIR__ . '/controllers/DonController.php';

$authController        = new AuthController();
$fermeController       = new FermeController();
$produitController     = new ProduitController();
$profileController     = new ProfileController();
$userController        = new UserController();
$faceController        = new FaceController();
$associationController = new AssociationController();
$donController         = new DonController();


function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(AuthController::getCsrfToken()) . '">';
}
function redirect(string $action): void
{
    header('Location: index.php?action=' . $action);
    exit;
}
function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}
function flash_error(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash_error'] = $msg;
        return null;
    }
    $m = $_SESSION['flash_error'] ?? null;
    unset($_SESSION['flash_error']);
    return $m;
}
function isPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}


$action = $_GET['action'] ?? 'home';

switch ($action) {

    
    
    
    case 'home':
        if (AuthController::isAuthenticated()) {
            redirect(($_SESSION['role'] ?? '') === 'admin' ? 'admin_dashboard' : 'profile');
        }
        redirect('login');

        
    case 'register':
        if (AuthController::isAuthenticated()) {
            redirect('home');
        }
        $errors = [];
        $old = [];
        if (isPost()) {
            $errors = $authController->register($_POST);
            $old = [
                'nom'       => $_POST['nom'] ?? '',
                'prenom'    => $_POST['prenom'] ?? '',
                'email'     => $_POST['email'] ?? '',
                'type_user' => $_POST['type_user'] ?? 'consommateur',
            ];
            if (empty($errors)) {
                header('Location: index.php?action=login&registered=1');
                exit;
            }
        }
        require __DIR__ . '/views/register.php';
        break;

    
    case 'login':
        if (AuthController::isAuthenticated()) {
            redirect('home');
        }
        $errors = [];
        if (!empty($_SESSION['login_error'])) {
            $errors[] = (string) $_SESSION['login_error'];
            unset($_SESSION['login_error']);
        }
        if (isPost()) {
            $errors = $authController->login($_POST);
            if (empty($errors)) {
                redirect('home');
            }
        }
        $faceDisponible = $faceController->countActifs() > 0;
        require __DIR__ . '/views/login.php';
        break;

    case 'forgot_password':
        $errors = [];
        if (isPost()) {
            $errors = $authController->requestPasswordReset($_POST);
            if (empty($errors)) flash('Si cette adresse correspond à un compte, un lien de réinitialisation a été envoyé.');
        }
        require __DIR__ . '/views/forgot_password.php';
        break;

    case 'reset_password':
        $token = (string) ($_GET['token'] ?? '');
        $errors = [];
        if (isPost()) {
            $errors = $authController->resetPassword($_POST, $token);
            if (empty($errors)) {
                flash('Mot de passe modifié. Vous pouvez vous connecter.');
                redirect('login');
            }
        }
        require __DIR__ . '/views/reset_password.php';
        break;

    case 'logout':
        $authController->logout();
        redirect('login');

        
    case 'fermes':
        AuthController::requireAuth();
        $q = trim($_GET['q'] ?? '');
        $type = (string) ($_GET['type'] ?? '');
        $fermes = $fermeController->findAll($q, $type);
        require __DIR__ . '/views/front/fermes.php';
        break;

    case 'ferme':
        AuthController::requireAuth();
        $ferme = $fermeController->findById((int) ($_GET['id'] ?? 0));
        if (!$ferme) {
            http_response_code(404);
            die('404 - Ferme introuvable');
        }
        $produits = $produitController->findAll($ferme->getId());
        require __DIR__ . '/views/front/ferme_detail.php';
        break;

        
    case 'associations':
        AuthController::requireAuth();
        $q = trim((string) ($_GET['q'] ?? ''));
        $domaine = (string) ($_GET['domaine'] ?? '');
        if (!in_array($domaine, AssociationController::DOMAINES, true)) {
            $domaine = '';
        }
        $associations = $associationController->findAll($q, $domaine);
        require __DIR__ . '/views/front/associations.php';
        break;

    case 'association':
        AuthController::requireAuth();
        $association = $associationController->findById((int) ($_GET['id'] ?? 0));
        if (!$association) {
            http_response_code(404);
            die('404 - Association introuvable');
        }
        require __DIR__ . '/views/front/association_detail.php';
        break;

    case 'don_form':
        AuthController::requireAuth();
        $association = $associationController->findById((int) ($_GET['id'] ?? 0));
        if (!$association) {
            http_response_code(404);
            die('404 - Association introuvable');
        }
        $user = $authController->findById((int) $_SESSION['user_id']);
        $errors = [];
        if (isPost()) {
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $errors = $donController->validate($_POST, $association->getIdAssociation());
                if (empty($errors)) {
                    $don = $donController->fromPost($_POST, $association->getIdAssociation(), $user->getId());
                    $donController->save($don);
                    flash('Merci ! Votre don a été enregistré. Il sera examiné par l\'association.');
                    redirect('mes_dons');
                }
            }
        }
        require __DIR__ . '/views/front/don_form.php';
        break;

    case 'mes_dons':
        AuthController::requireAuth();
        $user = $authController->findById((int) $_SESSION['user_id']);
        $dons = $donController->findForUser($user->getId(), $user->getEmail());
        require __DIR__ . '/views/front/mes_dons.php';
        break;

        
    case 'profile':
        AuthController::requireAuth();
        $user = $authController->findById((int) $_SESSION['user_id']);
        if (!$user) {
            redirect('logout');
        }
        $aVisage = $faceController->aVisage((int) $_SESSION['user_id']);

        $errors = [];
        $activeForm = '';
        if (isPost()) {
            $activeForm = (string) ($_POST['form'] ?? '');
            $success = '';
            switch ($activeForm) {
                case 'infos':
                    $errors = $profileController->updateInfos($user, $_POST);
                    $success = 'Profil mis à jour avec succès.';
                    break;
                case 'preferences':
                    $errors = $profileController->updatePreferences($user, $_POST);
                    $success = 'Préférences enregistrées.';
                    break;
                case 'password':
                    $errors = $profileController->changePassword($user, $_POST);
                    $success = 'Mot de passe modifié avec succès.';
                    break;
                case 'avatar':
                    $errors = $profileController->updateAvatar($user, $_FILES, $_POST);
                    $success = 'Photo de profil mise à jour.';
                    break;
                case 'avatar_delete':
                    $errors = $profileController->removeAvatar($user, $_POST);
                    $success = 'Photo de profil supprimée.';
                    break;
                default:
                    $errors = ['Requête invalide.'];
                    $success = '';
            }
            if (empty($errors)) {
                flash($success);
                redirect('profile');
            }
        }
        require __DIR__ . '/views/front/profile.php';
        break;

    
    case 'admin_dashboard':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $totalFermes = $fermeController->countAll();
        $totalProduits = $produitController->countAll();
        $totalUsers = $userController->countAll();
        $totalProducteurs = $userController->countByType('producteur');
        $totalBloques = $userController->countBloques();
        $derniersInscrits = $userController->findLatest(5);
        $alertesStock = $produitController->alertesStock(5);
        $totalAlertesStock = $produitController->countAlertesStock();
        $totalAssociations = $associationController->countAll();
        $totalDons = $donController->countAll();
        $totalDonsAttente = $donController->countByStatut('en_attente');
        require __DIR__ . '/views/admin/dashboard.php';
        break;

    
    case 'admin_users':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);

        $q    = trim((string) ($_GET['q'] ?? ''));
        $role = (string) ($_GET['role'] ?? '');
        $sort = (string) ($_GET['sort'] ?? 'id');
        $dir  = (($_GET['dir'] ?? 'asc') === 'desc') ? 'desc' : 'asc';

        $total = $userController->countFiltered($q, $role);
        $pages = $userController->pageCount($total);
        $page  = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
        $users = $userController->findAll($q, $role, $sort, $dir, $page);

        $totalUsers    = $userController->countAll();
        $totalAdmins   = $userController->countByRole('admin');
        $totalNouveaux = $userController->countNewThisMonth();
        $totalBloques  = $userController->countBloques();
        require __DIR__ . '/views/admin/users.php';
        break;

    case 'admin_user_toggle_block':
        AuthController::requireRole('admin');
        if (isPost() && AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $error = $userController->toggleBlocage((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id']);
            if ($error === null) {
                flash('Statut du compte mis à jour.');
            } else {
                flash_error($error);
            }
        }
        redirect('admin_users');

    
    case 'admin_fermes':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $q = trim($_GET['q'] ?? '');
        $fermes = $fermeController->findAll($q);
        $totalFermes = $fermeController->countAll();
        $totalAire = $fermeController->totalAire();
        $totalProduits = $produitController->countAll();
        require __DIR__ . '/views/admin/fermes.php';
        break;

    case 'admin_ferme_form': 
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $id = (int) ($_GET['id'] ?? 0);
        $ferme = $id > 0 ? $fermeController->findById($id) : new FermeModel();
        if (!$ferme) {
            http_response_code(404);
            die('404 - Ferme introuvable');
        }
        $errors = [];
        if (isPost()) {
            $ferme = $fermeController->fromPost($_POST, $id);
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            } else {
                $errors = $fermeController->validate($_POST);
            }
            if (empty($errors)) {
                $fermeController->save($ferme);
                flash($id > 0 ? 'Ferme modifiée avec succès.' : 'Ferme ajoutée avec succès.');
                redirect('admin_fermes');
            }
        }
        require __DIR__ . '/views/admin/ferme_form.php';
        break;

    case 'admin_ferme_delete':
        AuthController::requireRole('admin');
        if (isPost() && AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $fermeController->delete((int) ($_POST['id'] ?? 0));
            flash('Ferme supprimée (ses produits aussi).');
        }
        redirect('admin_fermes');

        
    case 'admin_produits':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $fermeId = (int) ($_GET['ferme_id'] ?? 0);
        $q = trim($_GET['q'] ?? '');
        $produits = $produitController->findAll($fermeId, $q);
        $fermes = $fermeController->findAll();
        require __DIR__ . '/views/admin/produits.php';
        break;

    case 'admin_produit_form':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $id = (int) ($_GET['id'] ?? 0);
        $produit = $id > 0 ? $produitController->findById($id) : new ProduitModel();
        if (!$produit) {
            http_response_code(404);
            die('404 - Produit introuvable');
        }
        $fermes = $fermeController->findAll();
        $errors = [];
        if (isPost()) {
            $produit = $produitController->fromPost($_POST, $id);
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            } else {
                $errors = $produitController->validate($_POST);
            }
            if (empty($errors)) {
                $produitController->save($produit);
                flash($id > 0 ? 'Produit modifié avec succès.' : 'Produit ajouté avec succès.');
                redirect('admin_produits');
            }
        }
        require __DIR__ . '/views/admin/produit_form.php';
        break;

    case 'admin_produit_delete':
        AuthController::requireRole('admin');
        if (isPost() && AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $produitController->delete((int) ($_POST['id'] ?? 0));
            flash('Produit supprimé.');
        }
        redirect('admin_produits');

        
    case 'admin_associations':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $q = trim((string) ($_GET['q'] ?? ''));
        $domaine = (string) ($_GET['domaine'] ?? '');
        if (!in_array($domaine, AssociationController::DOMAINES, true)) {
            $domaine = '';
        }
        $associations = $associationController->findAll($q, $domaine);
        $totalAssociations = $associationController->countAll();
        $totalDons = $donController->countAll();
        $donsEnAttente = $donController->countByStatut('en_attente');
        require __DIR__ . '/views/admin/associations.php';
        break;

    case 'admin_association_form': 
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $id = (int) ($_GET['id'] ?? 0);
        $association = $id > 0 ? $associationController->findById($id) : new AssociationModel();
        if (!$association) {
            http_response_code(404);
            die('404 - Association introuvable');
        }
        $errors = [];
        if (isPost()) {
            $imageActuelle = $association->getImage();
            $association = $associationController->fromPost($_POST, $id);
            $association->setImage($imageActuelle);
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            } else {
                $errors = $associationController->validate($_POST, $_FILES);
            }
            if (empty($errors)) {
                $errors = $associationController->save($association, $_FILES);
                if (empty($errors)) {
                    flash($id > 0 ? 'Association modifiée avec succès.' : 'Association ajoutée avec succès.');
                    redirect('admin_associations');
                }
            }
        }
        require __DIR__ . '/views/admin/association_form.php';
        break;

    case 'admin_association_delete':
        AuthController::requireRole('admin');
        if (isPost() && AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $associationController->delete((int) ($_POST['id'] ?? 0));
            flash('Association supprimée (ses dons aussi).');
        }
        redirect('admin_associations');

        
    case 'admin_dons':
        AuthController::requireRole('admin');
        $user = $authController->findById((int) $_SESSION['user_id']);
        $q = trim((string) ($_GET['q'] ?? ''));
        $type = (string) ($_GET['type'] ?? '');
        if (!isset(DonController::TYPES_DON[$type])) {
            $type = '';
        }
        $statut = (string) ($_GET['statut'] ?? '');
        if (!isset(DonController::STATUTS[$statut])) {
            $statut = '';
        }
        $associationId = (int) ($_GET['association_id'] ?? 0);
        $dons = $donController->findAll($q, $type, $statut, $associationId);
        $associations = $associationController->findAll();
        $totalDons = $donController->countAll();
        $enAttente = $donController->countByStatut('en_attente');
        $acceptes = $donController->countByStatut('accepte');
        $refuses = $donController->countByStatut('refuse');
        require __DIR__ . '/views/admin/dons.php';
        break;

    case 'admin_don_statut':
        AuthController::requireRole('admin');
        $retour = (string) ($_POST['retour'] ?? '');
        if (!preg_match('/^index\.php\?action=admin_dons(&[A-Za-z0-9_%+=.&\-]*)?$/', $retour)) {
            $retour = 'index.php?action=admin_dons';
        }
        if (isPost() && AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $ok = $donController->updateStatut((int) ($_POST['id'] ?? 0), (string) ($_POST['statut'] ?? ''));
            if ($ok) {
                flash('Statut du don mis à jour.');
            } else {
                flash_error('Impossible de mettre à jour le statut de ce don.');
            }
        }
        header('Location: ' . $retour);
        exit;

    
    case 'face_login':
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée.']);
            exit;
        }
        if (AuthController::isAuthenticated()) {
            echo json_encode(['ok' => true, 'redirect' => 'index.php?action=home']);
            exit;
        }
        echo json_encode($faceController->connexion($_POST), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;

    case 'face_enroll':
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée.']);
            exit;
        }
        if (!AuthController::isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Session expirée. Reconnectez-vous.']);
            exit;
        }
        AuthController::requireAuth();
        $faceErrors = $faceController->enregistrer((int) $_SESSION['user_id'], $_POST);
        echo json_encode(
            empty($faceErrors) ? ['ok' => true] : ['ok' => false, 'error' => $faceErrors[0]],
            JSON_UNESCAPED_UNICODE
        );
        exit;

    case 'face_delete':
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Méthode non autorisée.']);
            exit;
        }
        if (!AuthController::isAuthenticated()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Session expirée. Reconnectez-vous.']);
            exit;
        }
        AuthController::requireAuth();
        $faceErrors = $faceController->supprimer((int) $_SESSION['user_id'], $_POST);
        echo json_encode(
            empty($faceErrors) ? ['ok' => true] : ['ok' => false, 'error' => $faceErrors[0]],
            JSON_UNESCAPED_UNICODE
        );
        exit;

    
    case 'assistant':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit;
        }
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        $assistant = new AssistantController();
        echo json_encode(
            $assistant->repondre((string) ($_POST['message'] ?? '')),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;

    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;
}
