<?php
require_once __DIR__ . '/../app/auth.php';

if (is_logged_in()) {
    redirect_to(role_landing_page(current_user_role()));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $token = (string) ($_POST['csrf_token'] ?? '');
    $loginError = null;

    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Invalid request token. Please try again.');
        redirect_to('system_login.php');
    }

    if ($email === '' || $password === '') {
        set_flash('danger', 'Email and password are required.');
        redirect_to('system_login.php');
    }

    if (!login_attempt_for_portal($email, $password, 'internal', $loginError)) {
        set_flash('danger', $loginError ?? 'Invalid internal user credentials.');
        redirect_to('system_login.php');
    }

    set_flash('success', 'Welcome back.');
    redirect_to(role_landing_page(current_user_role()));
}

$flash = get_flash();
$loginTitle = 'System Login | VIP FARM';
$loginHeading = 'Sign In';
$loginIntro = '';
$loginBackgroundClass = 'login-bg--system-signin';
$formAction = 'system_login.php';
$loginButtonLabel = 'Sign In';
$helperPrompt = '';
$helperLinkHref = null;
$helperLinkLabel = '';
$secondaryPrompt = '';
$secondaryLinkHref = null;
$secondaryLinkLabel = '';

require_once __DIR__ . '/../views/login.view.php';
