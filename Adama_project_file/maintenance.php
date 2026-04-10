<?php
$title = htmlspecialchars((string) ($maintenance['title'] ?? 'Scheduled Maintenance'));
$message = htmlspecialchars((string) ($maintenance['message'] ?? 'The system is temporarily unavailable while maintenance is in progress. Please check back shortly.'));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $title; ?> | VIP FARM</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: Georgia, "Times New Roman", serif;
            background: linear-gradient(135deg, #f4efe4 0%, #d9e6cf 100%);
            color: #21301f;
        }
        .maintenance-card {
            width: min(92vw, 720px);
            background: rgba(255, 255, 255, 0.94);
            border: 1px solid rgba(33, 48, 31, 0.12);
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 24px 60px rgba(33, 48, 31, 0.14);
        }
        .maintenance-brand {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 18px;
            font-weight: 700;
            letter-spacing: 0.08em;
        }
        .maintenance-mark {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: inline-grid;
            place-items: center;
            background: #2d5b2a;
            color: #fff;
            font-size: 1.35rem;
        }
        h1 {
            margin: 0 0 12px;
            font-size: clamp(2rem, 4vw, 3rem);
        }
        p {
            margin: 0;
            font-size: 1.05rem;
            line-height: 1.7;
        }
    </style>
</head>
<body>
    <section class="maintenance-card">
        <div class="maintenance-brand">
            <span class="maintenance-mark">V</span>
            <span>VIP FARM</span>
        </div>
        <h1><?php echo $title; ?></h1>
        <p><?php echo $message; ?></p>
    </section>
</body>
</html>
