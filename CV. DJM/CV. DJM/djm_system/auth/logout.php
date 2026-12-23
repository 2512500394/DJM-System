<?php
/**
 * User Logout
 */
if (session_status() === PHP_SESSION_NONE) session_start();
session_unset();
session_destroy();
header('Location: /djm_system/auth/login.php');
exit;
