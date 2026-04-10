<?php
require_once __DIR__ . '/../app/auth.php';

$redirectPath = login_path_for_role(current_user_role());
logout_user();
set_flash('success', 'You have been signed out.');
redirect_to($redirectPath);
