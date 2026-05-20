<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/LandInstitutionAuth.php';
$leAuth = new LandInstitutionAuth();
$leAuth->logout();
header('Location: le_institution_login.php');
exit();
