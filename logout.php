<?php
// logout.php
require_once 'config/session.php';
$user->logout();
header('Location: index.php');
exit();
?>