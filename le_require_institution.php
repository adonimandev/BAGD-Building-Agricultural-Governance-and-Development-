<?php
require_once __DIR__ . '/config/session.php';
if ($user->isLoggedIn()) {
    header('Location: login.php');
    exit();
}
require_once __DIR__ . '/config/LandInstitutionAuth.php';
$leInstAuth = new LandInstitutionAuth();
$leInstitution = $leInstAuth->requireInstitution();
