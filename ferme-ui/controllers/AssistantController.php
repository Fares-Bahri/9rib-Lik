<?php
require_once __DIR__ . '/../config/database.php';





class AssistantController
{
    private const MAX_MESSAGES = 20;
    private const FENETRE_SECONDES = 600;
    private const MAX_LONGUEUR = 300;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function repondre(string $message): array
    {
        $message = trim($message);
        if ($message === '') {
            return $this->reponse('Posez-moi une question sur les produits, les fermes, votre compte ou la sécurité.');
        }
        if (mb_strlen($message) > self::MAX_LONGUEUR) {
            $message = mb_substr($message, 0, self::MAX_LONGUEUR);
        }
        if ($this->tropDeMessages()) {
            return $this->reponse("Vous avez envoyé beaucoup de messages. Patientez quelques minutes avant de continuer.");
        }

        try {
            return $this->analyser($this->normaliser($message));
        } catch (Throwable $e) {
            return $this->reponse("L'assistant est momentanément indisponible. Réessayez plus tard.");
        }
    }

    private function analyser(string $m): array
    {
        if ($this->contient($m, ['bonjour', 'salut', 'bonsoir', 'hello', 'coucou'])) {
            return $this->reponse(
                "Bonjour ! Je suis l'assistant 9rib Lik. Je peux vous renseigner sur les produits, les fermes, l'inscription, la connexion et la sécurité.",
                $this->liensPrincipaux()
            );
        }

        if ($this->contient($m, ['mot de passe oublie', 'motdepasse', 'oubli', 'reinitial', 'reset', 'changer mot de passe', 'connexion perdue'])) {
            return $this->reponse(
                "Pour réinitialiser votre mot de passe, ouvrez la page « Mot de passe oublié » depuis la connexion. Un lien valable 1 heure est généré. En local (XAMPP), le lien s'affiche directement à l'écran.",
                [['label' => 'Mot de passe oublié', 'url' => 'index.php?action=forgot_password']]
            );
        }

        if ($this->contient($m, ['bloque', 'bloquee', 'suspendu', 'suspendue', 'acces refuse'])) {
            return $this->reponse(
                "Un compte bloqué ne peut plus se connecter ni réinitialiser son mot de passe. Seul un administrateur peut lever le blocage depuis la gestion des utilisateurs.",
                [['label' => 'Page de connexion', 'url' => 'index.php?action=login']]
            );
        }

        if ($this->contient($m, ['securite', 'protection', 'securis', 'pirat', 'hacker', 'mot de passe fort'])) {
            return $this->reponse(
                "Le site protège les comptes avec : mots de passe hachés, jetons CSRF, sessions renouvelées, limitation des tentatives de connexion et blocage des comptes suspects. Choisissez un mot de passe unique d'au moins 8 caractères avec une lettre et un chiffre.",
                [['label' => 'Mon profil', 'url' => 'index.php?action=profile']]
            );
        }

        if ($this->contient($m, ['inscription', 'inscrire', 'creer un compte', 'nouveau compte', 'connexion', 'connecter', 'compte'])) {
            return $this->reponse(
                "Pour créer un compte, ouvrez la page Inscription et choisissez Consommateur ou Producteur. Après validation, vous revenez à la connexion pour accéder à votre profil.",
                [
                    ['label' => 'Créer un compte', 'url' => 'index.php?action=register'],
                    ['label' => 'Se connecter', 'url' => 'index.php?action=login'],
                ]
            );
        }

        if ($this->contient($m, ['admin', 'tableau de bord', 'backoffice', 'administrateur'])) {
            return $this->reponse(
                "Le tableau de bord est réservé aux administrateurs. Il permet de gérer les fermes, les produits, les stocks et les comptes. Un utilisateur normal accède à son profil.",
                [['label' => 'Se connecter', 'url' => 'index.php?action=login']]
            );
        }

        $produits = $this->produitsCorrespondants($m);
        if ($produits !== []) {
            $lignes = [];
            foreach ($produits as $p) {
                $etat = (int) $p['quantite_stock'] <= 0
                    ? 'rupture'
                    : ((int) $p['quantite_stock'] <= 50 ? 'stock faible' : 'en stock');
                $lignes[] = $p['nom'] . ' — ' . number_format((float) $p['prix'], 2, ',', ' ')
                    . ' TND/' . $p['unite'] . ' (' . $etat . ', ' . (int) $p['quantite_stock'] . ' '
                    . $p['unite'] . ', ' . $p['ferme_nom'] . ')';
            }
            return $this->reponse(
                "Voici ce que j'ai trouvé :\n• " . implode("\n• ", $lignes),
                [['label' => 'Voir les fermes', 'url' => 'index.php?action=fermes']]
            );
        }

        if ($this->contient($m, ['ferme', 'exploitation', 'producteur', 'agriculture'])) {
            $stmt = $this->db->query(
                'SELECT nom, emplacement, type_agriculture FROM fermes ORDER BY nom ASC LIMIT 4'
            );
            $fermes = $stmt->fetchAll();
            if ($fermes === []) {
                return $this->reponse("Aucune ferme n'est enregistrée pour le moment.");
            }
            $lignes = [];
            foreach ($fermes as $f) {
                $lignes[] = $f['nom'] . ' — ' . $f['emplacement'] . ' (' . $f['type_agriculture'] . ')';
            }
            return $this->reponse(
                "Voici les fermes disponibles :\n• " . implode("\n• ", $lignes),
                [['label' => 'Voir les fermes', 'url' => 'index.php?action=fermes']]
            );
        }

        if ($this->contient($m, ['produit', 'stock', 'prix', 'recolte', 'disponible'])) {
            $stats = $this->db->query(
                'SELECT COUNT(*) AS total,
                        SUM(CASE WHEN quantite_stock <= 0 THEN 1 ELSE 0 END) AS ruptures,
                        SUM(CASE WHEN quantite_stock > 0 AND quantite_stock <= 50 THEN 1 ELSE 0 END) AS faibles
                   FROM produits'
            )->fetch();
            return $this->reponse(
                'La plateforme propose ' . (int) $stats['total'] . ' produits : '
                . (int) $stats['ruptures'] . ' en rupture et ' . (int) $stats['faibles']
                . " en stock faible. Dites-moi un nom (tomates, huile d'olive, oranges…) pour connaître son prix et sa disponibilité.",
                [['label' => 'Voir les fermes', 'url' => 'index.php?action=fermes']]
            );
        }

        if ($this->contient($m, ['merci', 'thanks', 'parfait'])) {
            return $this->reponse('Avec plaisir !');
        }

        if ($this->contient($m, ['aide', 'aider', 'que peux', 'que sais', 'fonction'])) {
            return $this->reponse(
                "Je peux répondre sur : les produits et leurs prix, les fermes, l'inscription et la connexion, le mot de passe oublié, la sécurité et les comptes bloqués.",
                $this->liensPrincipaux()
            );
        }

        return $this->reponse(
            "Je n'ai pas bien compris. Essayez par exemple : « prix des tomates », « quelles fermes ? », « comment créer un compte ? » ou « mot de passe oublié ».",
            $this->liensPrincipaux()
        );
    }

    
    private function liensPrincipaux(): array
    {
        return [
            ['label' => 'Voir les fermes', 'url' => 'index.php?action=fermes'],
            ['label' => 'Créer un compte', 'url' => 'index.php?action=register'],
            ['label' => 'Se connecter', 'url' => 'index.php?action=login'],
        ];
    }

    private function reponse(string $texte, array $liens = []): array
    {
        return ['reply' => $texte, 'links' => $liens];
    }

    private function contient(string $texte, array $mots): bool
    {
        foreach ($mots as $mot) {
            if (str_contains($texte, $mot)) {
                return true;
            }
        }
        return false;
    }

    private function normaliser(string $texte): string
    {
        $texte = mb_strtolower($texte, 'UTF-8');
        return strtr($texte, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a',
            'ç' => 'c',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'õ' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae',
        ]);
    }

    



    private function produitsCorrespondants(string $m): array
    {
        $stmt = $this->db->query(
            'SELECT p.nom, p.categorie, p.prix, p.quantite_stock, p.unite, f.nom AS ferme_nom
               FROM produits p JOIN fermes f ON f.id = p.ferme_id
              ORDER BY p.nom ASC'
        );
        $produits = $stmt->fetchAll();

        $stopWords = [
            'les', 'des', 'une', 'que', 'qui', 'pour', 'avec', 'dans', 'sur', 'est', 'sont',
            'quel', 'quelle', 'votre', 'notre', 'vous', 'nous', 'tout', 'tous', 'plus',
            'comment', 'combien', 'quoi', 'prix', 'stock', 'produit', 'produits', 'ferme',
            'fermes', 'bonjour', 'merci', 'aide', 'disponible', 'recolte',
        ];
        $tokens = preg_split('/[^a-z0-9]+/', $m, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = array_values(array_filter(
            $tokens,
            fn(string $t): bool => mb_strlen($t) >= 3 && !in_array($t, $stopWords, true)
        ));

        $matches = [];
        foreach ($produits as $p) {
            $nom = $this->normaliser((string) $p['nom']);
            $categorie = $this->normaliser((string) $p['categorie']);
            $found = false;

            if (mb_strlen($nom) >= 4 && str_contains($m, $nom)) {
                $found = true;
            }
            if (!$found) {
                foreach ($tokens as $token) {
                    if ($token === $nom
                        || (mb_strlen($token) >= 3 && str_starts_with($nom, $token))
                        || (mb_strlen($token) >= 4 && (str_contains($nom, $token) || str_contains($token, $nom)))
                        || (mb_strlen($token) >= 4 && str_contains($categorie, $token))) {
                        $found = true;
                        break;
                    }
                }
            }
            if ($found) {
                $matches[] = $p;
            }
        }
        return array_slice($matches, 0, 4);
    }

    private function tropDeMessages(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }
        $maintenant = time();
        $historique = $_SESSION['assistant_messages'] ?? [];
        if (!is_array($historique)) {
            $historique = [];
        }
        $historique = array_values(array_filter(
            $historique,
            fn($t): bool => is_int($t) && $t > $maintenant - self::FENETRE_SECONDES
        ));
        if (count($historique) >= self::MAX_MESSAGES) {
            $_SESSION['assistant_messages'] = $historique;
            return true;
        }
        $historique[] = $maintenant;
        $_SESSION['assistant_messages'] = $historique;
        return false;
    }
}
