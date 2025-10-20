<?php
// config.php - Configuration de la base de données
class Database {
    private $host = "localhost";
    private $db_name = "gestion_AP";
    private $username = "root"; 
    private $password = "";     
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4", 
                $this->username, 
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Erreur de connexion: " . $exception->getMessage();
        }
        return $this->conn;
    }
}

// Fonctions utilitaires
function formatPrix($prix) {
    return number_format($prix, 0, ',', ' ') . ' F';
}

function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}
?>