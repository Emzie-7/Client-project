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
        redirect_to('customer_login.php');
    }

    if ($email === '' || $password === '') {
        set_flash('danger', 'Email and password are required.');
        redirect_to('customer_login.php');
    }

    if (!login_attempt_for_portal($email, $password, 'customer', $loginError)) {
        set_flash('danger', $loginError ?? 'Invalid customer credentials.');
        redirect_to('customer_login.php');
    }

    set_flash('success', 'Welcome back.');
    redirect_to(role_landing_page(current_user_role()));
}

$flash = get_flash();
$loginTitle = 'Customer Login | VIP FARM';
$loginHeading = 'Sign In';
$loginIntro = '';
$loginBackgroundClass = 'login-bg--customer-signin';
$formAction = 'customer_login.php';
$loginButtonLabel = 'Sign In';
$helperPrompt = "Need an account?";
$helperLinkHref = '../auth/signup.php';
$helperLinkLabel = 'Create one';
$secondaryPrompt = '';
$secondaryLinkHref = null;
$secondaryLinkLabel = '';

require_once __DIR__ . '/../views/login.view.php';
