<?php
require_once '../config/config.php';
require_once '../includes/Auth.php';

$auth = new Auth(getDB());
$auth->logout();

redirect(APP_URL . '/auth/login.php');
