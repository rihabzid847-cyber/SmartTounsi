<?php
require_once(__DIR__ . "/../config/database.php");

class UserController {
    private $db;

    public function __construct($cnx) {
        $this->db = $cnx;
    }

    public function login($email, $password) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && password_verify($password, $user['password'])) {
                return $user;
            }
        } catch (PDOException $e) {
            return false;
        }
        return false;
    }

    public function register($nom, $prenom, $email, $password, $class_id) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (nom, prenom, email, password, class_id, role, placement_done)
                VALUES (?, ?, ?, ?, ?, 'eleve', 0)";
        try {
            $stmt = $this->db->prepare($sql);
            $res  = $stmt->execute([$nom, $prenom, $email, $hashedPassword, $class_id]);
            if ($res) {
               
                $new_id = $this->db->lastInsertId();
                $param  = $this->db->prepare("INSERT IGNORE INTO user_parametres (user_id) VALUES (?)");
                $param->execute([$new_id]);
                return true;
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) return "Cet email est déjà utilisé.";
            return "Erreur : " . $e->getMessage();
        }
        return false;
    }
}
?>