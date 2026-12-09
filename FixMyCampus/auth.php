<?php
declare(strict_types=1);

/* Check whether a staff member is logged in.*/
function isStaffLoggedIn(): bool
{
    return !empty($_SESSION['staff_logged_in']);
}

/*Check whether the logged-in user is an admin.*/
function isAdmin(): bool
{
    return isStaffLoggedIn()
        && ($_SESSION['staff_role'] ?? '') === 'admin';
}

/*Check whether the logged-in user is staff or admin.*/
function hasStaffAccess(): bool
{
    return isStaffLoggedIn()
        && in_array(
            $_SESSION['staff_role'] ?? '',
            ['staff', 'admin'],
            true
        );
}

/*Require staff or admin access.*/
function requireStaffAccess(): void
{
    if (!hasStaffAccess()) {
        header('Location: login.php');
        exit;
    }
}
