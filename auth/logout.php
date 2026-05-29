<?php
session_start();

// Destruir la sesión
if (isset($_SESSION)) {
    $_SESSION = array();
    session_destroy();
}

// Redirigir al login
header('Location: login.php');
exit();
?>
