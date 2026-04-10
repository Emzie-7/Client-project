<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign Up | VIP FARM</title>
    <link rel="stylesheet" href="../public/css/bootstrap.min.css">
    <link rel="stylesheet" href="../public/css/custom.css">
</head>
<body>
<div class="login-bg login-bg--signup">
    <div class="card login-card p-4">
        <div class="auth-brand mb-3">
            <span class="auth-brand__mark">V</span>
            <div>
                <p class="auth-brand__eyebrow mb-1">VIP FARM</p>
            </div>
        </div>
        <h4 class="mb-1" style="text-align: center;">Create An Account</h4>
        
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>" role="alert">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>

        <form action="signup.php" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" placeholder="Your full name" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="At least 8 characters" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Repeat your password" required>
            </div>

            <button class="btn btn-success w-100" type="submit">Sign Up</button>
        </form>

        <p class="text-center small text-secondary mt-3 mb-0">
            I have an account.
            <a href="../auth/customer_login.php">Login</a>
        </p>
    </div>
</div>
</body>
</html>
