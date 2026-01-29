<?php
/**
 * HTU COMPSSA CODEFEST 2025 - Logout Logic
 */
require_once '../config/config.php';
require_once '../includes/functions.php';

session_start();
session_unset();
session_destroy();

redirect('login.php');
?>
