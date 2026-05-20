<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/user.php';

class LandInstitutionAuth {
    private $conn;
    const SESSION_KEY = 'le_institution_id';

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function login(string $username, string $password): array {
        $username = trim($username);
        $q = 'SELECT id, org_name, org_type, username, password_hash FROM le_institutions WHERE username = :u AND is_active = 1 LIMIT 1';
        $st = $this->conn->prepare($q);
        $st->execute([':u' => $username]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        $hash = isset($row['password_hash']) ? trim((string) $row['password_hash']) : '';
        if (!$row || $hash === '' || !password_verify($password, $hash)) {
            return ['success' => false, 'message' => 'Invalid institution username or password'];
        }
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $farmerUser = new User();
        if ($farmerUser->isLoggedIn()) {
            $farmerUser->clearFarmerAuth();
        }
        session_regenerate_id(true);
        $_SESSION[self::SESSION_KEY] = (int) $row['id'];
        unset($row['password_hash']);
        return ['success' => true, 'institution' => $row];
    }

    public function isLoggedIn(): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return !empty($_SESSION[self::SESSION_KEY]);
    }

    public function getCurrent(): ?array {
        if (!$this->isLoggedIn()) {
            return null;
        }
        $id = (int) $_SESSION[self::SESSION_KEY];
        $st = $this->conn->prepare('SELECT id, org_name, org_type, username FROM le_institutions WHERE id = :id AND is_active = 1');
        $st->execute([':id' => $id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION[self::SESSION_KEY]);
    }

    public function requireNoFarmerSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!empty($_SESSION['user_id'])) {
            header('Location: le_institution_login.php?blocked=1');
            exit();
        }
    }

    public function requireInstitution(): array {
        $cur = $this->getCurrent();
        if (!$cur) {
            header('Location: le_institution_login.php');
            exit();
        }
        return $cur;
    }
}
