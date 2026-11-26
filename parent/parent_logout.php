<?php

session_start();

$_SESSION = [];

session_destroy();

header("Location: /nyacyina/login.php");

exit;
?>