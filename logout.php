<?php
// logout.php - Kullanıcı oturumunu sonlandırır.
session_start();
session_unset();
session_destroy();
header('Location: login.php');
exit;
?>
