<?php
require_once __DIR__ . '/../../../core/helpers.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | AgriLink</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #0B2920, #1B4332);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .box {
            background: #fff;
            border-radius: 22px;
            padding: 40px;
            max-width: 460px;
            width: 100%;
            box-shadow: 0 25px 60px rgba(0, 0, 0, .3);
            text-align: center;
        }
        .box i {
            font-size: 2.5rem;
            color: #D4A373;
            margin-bottom: 15px;
        }
        .box h2 { color: #0B2920; margin-bottom: 10px; }
        .box p { color: #5E6D68; line-height: 1.6; }
        .btn {
            display: inline-block;
            margin-top: 22px;
            padding: 13px 26px;
            border-radius: 12px;
            background: #0B2920;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="box">
        <i class="fa-solid fa-key"></i>
        <h2>Reset Password</h2>
        <p>
            This password reset link is not valid or the e-mail recovery service is not configured yet.
            Please contact the system administrator for help.
        </p>
        <a class="btn" href="<?= base_url('auth/login') ?>">Back to Login</a>
    </div>
</body>

</html>
