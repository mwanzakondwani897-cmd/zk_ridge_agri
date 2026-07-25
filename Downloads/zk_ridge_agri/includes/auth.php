<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    global $base_url;
    if (!isLoggedIn()) {
        header("Location: " . $base_url . "auth/login.php");
        exit;
    }
}

function requireAdmin() {
    global $base_url;
    if (!isAdmin()) {
        header("Location: " . $base_url . "index.php");
        exit;
    }
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}
