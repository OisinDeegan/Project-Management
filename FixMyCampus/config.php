<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF protection token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Temporary session storage
if (!isset($_SESSION['drafts'])) {
    $_SESSION['drafts'] = [];
}

if (!isset($_SESSION['reports'])) {
    $_SESSION['reports'] = [];
}
