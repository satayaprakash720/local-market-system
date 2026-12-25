<?php require_once __DIR__ . '/../../../core/helpers.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Login | AgriLink</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Fonts & Icons (SAME AS HOME PAGE) -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary-deep: #0B2920;
            --primary-light: #1B4332;
            --gold-harvest: #D4A373;
            --earth-white: #FCFDFB;
            --glass: rgba(255, 255, 255, 0.85);
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg,
                    rgba(11, 41, 32, 0.9),
                    rgba(27, 67, 50, 0.8)),
                url('https://images.unsplash.com/photo-1464226184884-fa280b87c399?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 14px;
        }

        .login-box {
            background: var(--glass);
            backdrop-filter: blur(15px);
            padding: 40px;
            box-sizing: border-box;
            width: min(500px, 100%);
            border-radius: 18px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
        }

        @media (max-width: 480px) {
            .login-box {
                padding: 30px 22px;
            }

            .brand {
                font-size: 1.75rem;
            }
        }

        .brand {
            text-align: center;
            margin-bottom: 25px;
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            color: var(--primary-light);
        }

        .brand i {
            color: var(--gold-harvest);
            margin-right: 8px;
        }

        h3 {
            text-align: center;
            margin-bottom: 25px;
            color: var(--primary-deep);
        }

        input {
            width: 100%;
            padding: 14px;
            margin-top: 14px;
            border-radius: 10px;
            border: 1px solid #ccc;
            font-size: 0.95rem;
        }

        .remember {
            margin-top: 12px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border-radius: 12px;
            background: var(--primary-light);
            color: white;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        button:hover {
            background: var(--primary-deep);
        }

        .link {
            text-align: center;
            margin-top: 18px;
            font-size: 0.9rem;
        }

        .link a {
            color: var(--gold-harvest);
            font-weight: 600;
            text-decoration: none;
        }

        .error {
            color: red;
            font-size: 0.85rem;
            text-align: center;
            margin-bottom: 10px;
        }

        .remember-box {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            color: #444;
        }

        .remember-box input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary-light);
            cursor: pointer;
        }
    </style>
</head>

<body>

    <div class="login-box">

        <div class="brand">
            <i class="fa-solid fa-leaf" style="color:#D4A373;"></i>
            <span style="color:#1B4332;">Agri</span><span style="color:#D4A373;">Link</span>
        </div>

        <h3>Welcome Back</h3>

        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['success'])): ?>
            <div style="background:#e8f5e9;color:#1b5e20;padding:12px 15px;border-radius:10px;margin-bottom:15px;font-size:0.9rem;">
                <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['error'])): ?>
            <div class="error"><?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="email" name="email" placeholder="Email address" required>
            <input type="password" name="password" placeholder="Password" required>

            <div class="remember-box">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember">Remember me for 7 days</label>
            </div>

            <button type="submit">Login</button>
        </form>

        <div class="link">
            Don’t have an account?
            <a href="<?= base_url('auth/register') ?>">
                Create Account
            </a>
        </div>

    </div>

</body>

</html>