<?php
/**
 * Logout Handler untuk Admin Panel
 */
require_once __DIR__ . '/../config/security.php';

destroySecureSession();

header('Location: login.php');
exit();
