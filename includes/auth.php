<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isB2BLoggedIn(): bool {
    return !empty($_SESSION['b2b_user_id']);
}

function requireB2BLogin(): void {
    if (!isB2BLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}