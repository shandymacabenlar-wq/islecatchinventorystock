<?php
/**
 * Authentication guard — include on every protected page.
 * Redirects guests to the login page and exposes $currentUser.
 */

require_once __DIR__ . '/functions.php';

if (empty($_SESSION['user_id'])) {
    flash('error', 'Please sign in to continue.');
    redirect('login.php');
}

$currentUser = current_user();

// Ensure a CSRF token exists for forms rendered on this request.
csrf_token();
