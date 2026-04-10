<?php
require_once __DIR__ . '/../app/auth.php';

if (is_logged_in()) {
    redirect_to(role_landing_page(current_user_role()));
}

redirect_to(login_path_for_request());
