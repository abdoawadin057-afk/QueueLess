<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('ADMIN_USER', 'Awadin');
define('ADMIN_PASS', '1234');

function current_role(): ?string {
    return $_SESSION['ql_role'] ?? null; // 'admin' | 'user' | null
}

function current_username(): string {
    return (string)($_SESSION['ql_user'] ?? '');
}

function require_login(): void {
    if (current_role() === null) {
        header("Location: login.php");
        exit;
    }
}

function require_admin_only(): void {
    if (current_role() !== 'admin') {
        header("Location: index.php");
        exit;
    }
}

function require_user_only(): void {
    if (current_role() !== 'user') {
        header("Location: admin.php");
        exit;
    }
}