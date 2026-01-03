<?php

function is_logged_in(): bool {
    return isset($_SESSION['user']) && isset($_SESSION['user']['role']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function current_user(): array {
    return $_SESSION['user'] ?? [];
}

function require_role(array $roles): void {
    require_login();
    $role = $_SESSION['user']['role'] ?? '';
    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        die("Access denied");
    }
}
