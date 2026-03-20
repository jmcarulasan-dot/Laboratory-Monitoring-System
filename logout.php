<?php
session_start();
session_destroy();
header("Location: /LabSystem/login.php");
exit();
?>