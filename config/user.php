<?php
// config/User.php
require_once 'database.php';

class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $full_name;
    public $email;
    public $phone;
    public $password;
    public $user_type;
    public $created_at;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Register new user
    public function register() {
        // Check if email already exists
        $check_query = "SELECT id FROM " . $this->table_name . " WHERE email = :email";
        $check_stmt = $this->conn->prepare($check_query);
        $check_stmt->bindParam(':email', $this->email);
        $check_stmt->execute();

        if($check_stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

        // Insert new user
        $query = "INSERT INTO " . $this->table_name . "
                  SET full_name = :full_name,
                      email = :email,
                      phone = :phone,
                      password = :password,
                      user_type = :user_type";

        $stmt = $this->conn->prepare($query);

        $this->full_name = htmlspecialchars(strip_tags($this->full_name));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->user_type = htmlspecialchars(strip_tags($this->user_type));
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);

        $stmt->bindParam(':full_name', $this->full_name);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':phone', $this->phone);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':user_type', $this->user_type);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            $this->createUserProfile($this->id);
            $this->createSession($this->id);
            
            return ['success' => true, 'message' => 'Registration successful', 'user_id' => $this->id];
        }
        return ['success' => false, 'message' => 'Registration failed'];
    }

    // Login user
    public function login($email, $password, $remember = false) {
        $query = "SELECT id, full_name, email, phone, password, user_type 
                  FROM " . $this->table_name . " 
                  WHERE email = :email AND is_active = 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($password, $row['password'])) {
                $update_query = "UPDATE " . $this->table_name . " SET last_login = NOW() WHERE id = :id";
                $update_stmt = $this->conn->prepare($update_query);
                $update_stmt->bindParam(':id', $row['id']);
                $update_stmt->execute();

                $this->createSession($row['id'], $remember);

                return [
                    'success' => true,
                    'user' => [
                        'id' => $row['id'],
                        'full_name' => $row['full_name'],
                        'email' => $row['email'],
                        'phone' => $row['phone'],
                        'user_type' => $row['user_type']
                    ]
                ];
            }
        }
        return ['success' => false, 'message' => 'Invalid email or password'];
    }

    // Create user session
    private function createSession($user_id, $remember = false) {
        $token = bin2hex(random_bytes(32));
        $expires = $remember ? date('Y-m-d H:i:s', strtotime('+30 days')) : date('Y-m-d H:i:s', strtotime('+1 day'));

        $delete_query = "DELETE FROM user_sessions WHERE user_id = :user_id";
        $delete_stmt = $this->conn->prepare($delete_query);
        $delete_stmt->bindParam(':user_id', $user_id);
        $delete_stmt->execute();

        $query = "INSERT INTO user_sessions (user_id, session_token, expires_at) 
                  VALUES (:user_id, :session_token, :expires_at)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':session_token', $token);
        $stmt->bindParam(':expires_at', $expires);
        
        if($stmt->execute()) {
            setcookie('bagd_session', $token, strtotime($expires), '/', '', false, true);
            $_SESSION['user_id'] = $user_id;
            unset($_SESSION['le_institution_id']);
        }
    }

    /** Clear farmer marketplace session without destroying PHP session (e.g. before institution login). */
    public function clearFarmerAuth(): void {
        if (!isset($_SESSION['user_id'])) {
            return;
        }
        $uid = $_SESSION['user_id'];
        $q = 'DELETE FROM user_sessions WHERE user_id = :user_id';
        $st = $this->conn->prepare($q);
        $st->bindParam(':user_id', $uid);
        $st->execute();
        unset($_SESSION['user_id']);
        setcookie('bagd_session', '', time() - 3600, '/');
    }

    // Check if user is logged in
    public function isLoggedIn() {
        if(isset($_SESSION['user_id'])) {
            return true;
        }
        
        if(isset($_COOKIE['bagd_session'])) {
            $query = "SELECT user_id FROM user_sessions 
                      WHERE session_token = :token AND expires_at > NOW()";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':token', $_COOKIE['bagd_session']);
            $stmt->execute();
            
            if($stmt->rowCount() > 0) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                $_SESSION['user_id'] = $row['user_id'];
                return true;
            }
        }
        return false;
    }

    // Get current user
    public function getCurrentUser() {
        if(!$this->isLoggedIn()) {
            return null;
        }

        $query = "SELECT id, full_name, email, phone, user_type FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $_SESSION['user_id']);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }

    // Logout
    public function logout() {
        if(isset($_SESSION['user_id'])) {
            $query = "DELETE FROM user_sessions WHERE user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();

            unset($_SESSION['user_id']);
            setcookie('bagd_session', '', time() - 3600, '/');
            session_destroy();
        }
    }

    private function createUserProfile($user_id) {
        $query = "INSERT INTO user_profiles (user_id) VALUES (:user_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
    }

    public function getUserById($id) {
        $query = "SELECT u.*, up.business_name, up.location, up.verified, up.rating 
                  FROM " . $this->table_name . " u 
                  LEFT JOIN user_profiles up ON u.id = up.user_id 
                  WHERE u.id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }
}
?>