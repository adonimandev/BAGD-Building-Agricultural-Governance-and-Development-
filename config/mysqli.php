<?php
/**
 * MySQLi connection for API scripts that use mysqli_stmt (bind_param).
 * User/session code uses PDO via config/database.php.
 */
function bagd_mysqli(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli('localhost', 'root', '', 'bagd');
        if ($conn->connect_error) {
            throw new RuntimeException('Database connection failed: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}
