<?php
// public/index.php - Front Controller
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/App.php';
require_once __DIR__ . '/../core/Database.php';

// Start session if not already started (hardened cookie flags)
harden_session_cookie();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Initialize the app router
$app = new App();
