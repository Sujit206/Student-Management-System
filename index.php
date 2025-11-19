<?php
require_once 'config/config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    redirect(APP_URL . '/auth/login.php');
}

// Redirect to dashboard if logged in
redirect(APP_URL . '/dashboard.php');
