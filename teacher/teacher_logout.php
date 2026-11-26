<?php
session_start();
unset($_SESSION['teacher_id']);
unset($_SESSION['teacher_name']);
unset($_SESSION['teacher_username']);
unset($_SESSION['teacher_image']);
session_destroy();

header("Location: /nyacyina/login.php");
exit();
?>