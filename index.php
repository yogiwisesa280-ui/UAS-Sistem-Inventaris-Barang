<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Auth.php';

if (Auth::isLoggedIn()) {
    header('Location: pages/dashboard.php');
} else {
    header('Location: login.php');
}
exit;
