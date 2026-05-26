<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['id_usuario'])) {
    // Ruta absoluta desde la raíz del sitio para que funcione desde cualquier carpeta
    $base = dirname($_SERVER['PHP_SELF']);
    header("Location: ../Principal/login.php");
    exit();
}
?>