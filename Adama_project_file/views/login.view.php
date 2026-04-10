<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($loginTitle ?? 'Login | VIP FARM'); ?></title>
    <link rel="stylesheet" href="../public/css/bootstrap.min.css">
    <link rel="stylesheet" href="../public/css/custom.css">
</head>
<body>
<div class="login-bg <?php echo htmlspecialchars($loginBackgroundClass ?? 'login-bg--signin'); ?>">
    <div class="card login-card p-4">
        <div class="auth-brand mb-3">
            <span class="auth-brand__mark">V</span>
            <div>
                <p class="auth-brand__eyebrow mb-1">VIP FARM</p>
            </div>
        </div>
        <h4 class="mb-1"><?php echo htmlspecialchars($loginHeading ?? 'Welcome Back'); ?></h4>
        <?php if (!empty($loginIntro ?? '')): ?>
            <p class="text-secondary mb-4"><?php echo htmlspecialchars($loginIntro); ?></p>
        <?php endif; ?>
        <?php if ($flash): ?>
            <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?>" role="alert">
                <?php echo htmlspecialchars($flash['message']); ?>
            </div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($formAction ?? 'login.php'); ?>" method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="worker@farm.com" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="********" required>
            </div>

            <button class="btn btn-success w-100" type="submit"><?php echo htmlspecialchars($loginButtonLabel ?? 'Sign In'); ?></button>
        </form>

        <?php if (!empty($helperLinkHref ?? '')): ?>
            <p class="text-center small text-secondary mt-3 mb-0">
                <?php echo htmlspecialchars($helperPrompt ?? "I don't have an account."); ?>
                <a href="<?php echo htmlspecialchars($helperLinkHref); ?>"><?php echo htmlspecialchars($helperLinkLabel ?? 'Learn more'); ?></a>
            </p>
        <?php endif; ?>

        <?php if (!empty($secondaryPrompt ?? '')): ?>
            <p class="text-center small text-secondary mt-2 mb-0">
                <?php echo htmlspecialchars($secondaryPrompt); ?>
                <?php if (!empty($secondaryLinkHref ?? '')): ?>
                    <a href="<?php echo htmlspecialchars($secondaryLinkHref); ?>"><?php echo htmlspecialchars($secondaryLinkLabel ?? 'Open'); ?></a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
