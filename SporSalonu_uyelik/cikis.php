<?php
/**
 * cikis.php — Güvenli Oturum Kapatma
 */
session_start();
session_unset();
session_destroy();
header('Location: ../login.html');
exit;
?>
