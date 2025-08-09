<?php
session_start(); #inicializa la sesión
session_destroy(); #destruye la sesión activa
header('Location: ./index.php'); #regresa a la pagina principal
exit;
?>