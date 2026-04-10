<?php
require_once __DIR__ . '/../app/auth.php';

if (is_logged_in()) {
    redirect_to(role_landing_page(current_user_role()));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $role = 'customer';
    $token = (string) ($_POST['csrf_token'] ?? '');

    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Invalid request token. Please try again.');
        redirect_to('signup.php');
    }

    if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
        set_flash('danger', 'All fields are required.');
        redirect_to('signup.php');
    }

    if ($password !== $confirmPassword) {
        set_flash('danger', 'Passwords do not match.');
        redirect_to('signup.php');
    }

    $error = null;
    if (!register_user($name, $email, $password, $role, $error)) {
        set_flash('danger', $error ?? 'Registration failed.');
        redirect_to('signup.php');
    }

    set_flash('success', 'Account created successfully. Please sign in.');
    redirect_to('customer_login.php');
}

$flash = get_flash();

require_once __DIR__ . '/../views/signup.view.php';
