<?php
require_once __DIR__ . '/config/session.php';
if (!$user->isLoggedIn()) {
    header('Location: login.php?redirect=le_farmer_dashboard.php');
    exit();
}
$leFarmer = $user->getCurrentUser();
if (!$leFarmer || ($leFarmer['user_type'] ?? '') !== 'farmer') {
    header('Location: ' . ($leFarmer['user_type'] ?? 'index') . '.php');
    exit();
}
require_once __DIR__ . '/config/LandInstitutionAuth.php';
$__leInst = new LandInstitutionAuth();
if ($__leInst->isLoggedIn()) {
    $__leInst->logout();
}
