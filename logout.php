<?php
require_once 'auth_config.php';

// Déconnecter l'utilisateur
$auth->logout();

// Rediriger vers la page de connexion
header('Location: login.php?logout=1');
exit;
?>