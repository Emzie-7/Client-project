<?php $page_role = function_exists('current_user_role') ? current_user_role() : 'guest'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($page_title ?? 'Farm Dashboard'); ?></title>
    <link rel="stylesheet" href="../public/css/bootstrap.min.css">
    <link rel="stylesheet" href="../public/css/custom.css">
</head>
<body class="app-shell role-<?php echo htmlspecialchars((string) $page_role); ?>">
<div class="container-fluid">
<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
    <div class="alert alert-<?php echo htmlspecialchars($flash['type']); ?> mt-3 app-flash" role="alert">
        <?php echo htmlspecialchars($flash['message']); ?>
    </div>
<?php endif; ?>
