<?php
// config/session.php
session_start();

require_once 'User.php';

// Create User object
$user = new User();

// Get current user data
$currentUser = $user->getCurrentUser();

// If user is not logged in via session, check cookie
if (!$currentUser && isset($_COOKIE['bagd_session'])) {
    if ($user->isLoggedIn()) {
        $currentUser = $user->getCurrentUser();
    }
}
?>