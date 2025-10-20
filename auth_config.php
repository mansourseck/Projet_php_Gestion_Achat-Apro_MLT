<?php
// auth_config.php - Configuration et fonctions d'authentification
require_once 'config.php';

class Auth {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    // Vérifier si l'utilisateur est connecté
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['session_token']);
    }
    
    // Obtenir les informations de l'utilisateur connecté
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        $query = "SELECT id, nom, email, date_creation FROM utilisateurs WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Connexion utilisateur
    public function login($email, $password, $remember_me = false) {
        if ($this->isRateLimited($email)) {
            return ['success' => false, 'message' => 'Trop de tentatives de connexion. Réessayez dans 15 minutes.'];
        }
        
        // Utilise le bon champ de mot de passe
        $query = "SELECT id, nom, email, mot_de_passe FROM utilisateurs WHERE email = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $passwordOk = $user && password_verify($password, $user['mot_de_passe']);
        // Enregistre la tentative
        $this->logAttempt($email, $passwordOk);
        
        if ($passwordOk) {
            $session_token = $this->generateSessionToken();
            $expires_at = date('Y-m-d H:i:s', time() + ($remember_me ? 30*24*3600 : 24*3600));
            
            $query = "INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($query);
            $stmt->execute([
                $user['id'],
                $session_token,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
                $expires_at
            ]);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['session_token'] = $session_token;
            
            if ($remember_me) {
                setcookie('remember_token', $session_token, time() + 30*24*3600, '/', '', false, true);
            }
            
            return ['success' => true, 'message' => 'Connexion réussie'];
        }
        
        return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
    }
    
    // Créer un nouveau compte
    public function register($data) {
        // Vérifier email existant
        $stmt = $this->db->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Cet email est déjà utilisé.'];
        }

        // Hachage du mot de passe
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);

        // Insertion adaptée à la table
        $sql = "INSERT INTO utilisateurs (nom, email, mot_de_passe) VALUES (?, ?, ?)";
        $stmt = $this->db->prepare($sql);

        $success = $stmt->execute([
            $data['nom'],
            $data['email'],
            $hashed_password
        ]);

        if ($success) {
            return ['success' => true, 'message' => 'Inscription réussie.'];
        } else {
            return ['success' => false, 'message' => 'Erreur lors de l\'inscription.'];
        }
    }
    
    // Déconnexion
    public function logout() {
        if (isset($_SESSION['session_token'])) {
            $query = "DELETE FROM sessions WHERE session_token = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute([$_SESSION['session_token']]);
        }
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
        session_unset();
        session_destroy();
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }
    private function isRateLimited($email) {
        $query = "SELECT COUNT(*) as attempts FROM tentatives_connexion 
                  WHERE email = ? AND ip_address = ? AND tentative_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE) AND succes = 0";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$email, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['attempts'] >= 5;
    }
    private function logAttempt($email, $success) {
        $query = "INSERT INTO tentatives_connexion (email, ip_address, succes) VALUES (?, ?, ?)";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$email, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $success]);
    }
    private function generateSessionToken() {
        return bin2hex(random_bytes(32));
    }
    public function cleanExpiredSessions() {
        $query = "DELETE FROM sessions WHERE expires_at < NOW()";
        $this->db->query($query);
        $query = "DELETE FROM tentatives_connexion WHERE tentative_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        $this->db->query($query);
    }
}

// Instancier la classe Auth globalement
$auth = new Auth();
$auth->cleanExpiredSessions();
?>