<?php
session_start();
// On vide les variables de session, puis on détruit la session
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
