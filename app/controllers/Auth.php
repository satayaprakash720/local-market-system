<?php

require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../core/Database.php';

class Auth
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /* ===================== LOGIN ===================== */
    public function login()
{
    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if ($user['is_active'] == 0) {
                // User is inactive
                $error = "Your account is inactive. Please contact support.";
            } else if (isset($user['is_approve']) && $user['is_approve'] == 0) {
                $error = "Your account is pending approval. Please wait for admin approval.";
            } else if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['is_super_admin'] = $user['is_super_admin'] ?? 0;

                // Redirect based on role
                if ($user['role'] === 'farmer') {
                    header("Location: " . base_url('farmer/dashboard'));
                } else if ($user['role'] === 'customer') {
                    header("Location: " . base_url('customer/dashboard'));
                } else if ($user['role'] === 'admin') {
                    header("Location: " . base_url('admin/dashboard'));
                } else {
                    header("Location: " . base_url(''));
                }
                exit;
            } else {
                $error = "Invalid email or password";
            }
        } else {
            $error = "Invalid email or password";
        }
    }

    require_once __DIR__ . '/../views/auth/login.php';
}

    /* ===================== REGISTER ===================== */
    public function register()
    {
        $errors = [];
        $monthlyPrice = subscription_monthly_price();

        // When the visitor comes back from the payment page, re-fill only the
        // safe form fields. Never copy secrets (e.g. the password hash) into $_POST.
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_SESSION['temp_user'])) {
            $temp = $_SESSION['temp_user'];
            $_POST = [
                'role'    => $temp['role'] ?? 'farmer',
                'name'    => $temp['name'] ?? '',
                'email'   => $temp['email'] ?? '',
                'phone'   => $temp['phone'] ?? '',
                'address' => $temp['address'] ?? '',
                'months'  => $temp['months'] ?? 1,
            ];
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $role    = $_POST['role'] ?? 'farmer';
            $name    = trim($_POST['name'] ?? '');
            $email   = trim($_POST['email'] ?? '');
            $phone   = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $months  = (int)($_POST['months'] ?? 1);

            $passwordRaw    = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            /* ---------- BASIC VALIDATION ---------- */
            if (!in_array($role, ['farmer', 'customer'])) {
                $errors['role'] = "Invalid role selected.";
            }

            if ($name === '') {
                $errors['name'] = "Name is required.";
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = "Invalid email address.";
            }

            if ($phone === '') {
                $errors['phone'] = "Phone number is required.";
            }

            if (strlen($passwordRaw) < 6) {
                $errors['password'] = "Password must be at least 6 characters.";
            }

            if ($passwordRaw !== $confirmPassword) {
                $errors['confirm_password'] = "Passwords do not match.";
            }

            /* ---------- FARMER ONLY ---------- */
            if ($role === 'farmer') {
                if ($address === '') {
                    $errors['address'] = "Farm address is required.";
                }

                if ($months < 1) {
                    $errors['months'] = "Subscription months required.";
                }
            }

            /* ---------- PROFILE UPLOAD ---------- */
            $profilePath = null;
            $newProfileFile = null;

            if (isset($_FILES['profile']) && ($_FILES['profile']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $uploadDir = __DIR__ . '/../../public/uploads/profiles';
                $upload = store_uploaded_image($_FILES['profile'], $uploadDir, 'profile_', ['jpg', 'jpeg', 'png', 'gif']);
                if ($upload['ok']) {
                    $profilePath = 'uploads/profiles/' . $upload['filename'];
                    $newProfileFile = $uploadDir . '/' . $upload['filename'];
                } else {
                    $errors['profile'] = $upload['error'];
                }
            } else {
                if (isset($_SESSION['temp_user']['profile'])) {
                    $profilePath = $_SESSION['temp_user']['profile'];
                } else {
                    $errors['profile'] = "Profile picture is required.";
                }
            }

            /* ---------- UNIQUE CHECK ---------- */
            if (empty($errors)) {
                // Check email uniqueness
                $stmt = $this->pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?)");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors['email'] = "Email already registered.";
                }

                // Check phone uniqueness
                $stmt = $this->pdo->prepare("SELECT id FROM users WHERE phone = ?");
                $stmt->execute([$phone]);
                if ($stmt->fetch()) {
                    $errors['phone'] = "Phone number already registered.";
                }
            }

            /* ---------- RETURN IF ERROR ---------- */
            if (!empty($errors)) {
                // Do not leave an orphaned upload behind when validation fails.
                if ($newProfileFile !== null && is_file($newProfileFile)) {
                    @unlink($newProfileFile);
                }
                require_once __DIR__ . '/../views/auth/register.php';
                return;
            }

            /* ---------- PROCESS REGISTRATION ---------- */
            if ($role === 'farmer') {
                // Store in session for payment
                $_SESSION['temp_user'] = [
                    'role' => $role,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'months' => $months,
                    'monthly_price' => $monthlyPrice,
                    'subscription_price' => $monthlyPrice * max(1, $months),
                    'password_hash' => password_hash($passwordRaw, PASSWORD_DEFAULT),
                    'profile' => $profilePath
                ];

                header("Location: " . base_url('farmer/payment'));
                exit;
            } else {
                // Customer registration saves immediately
                $stmt = $this->pdo->prepare("
                    INSERT INTO users (role, name, email, password, phone, profile_image, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, 1)
                ");
                $stmt->execute([
                    $role,
                    $name,
                    $email,
                    password_hash($passwordRaw, PASSWORD_DEFAULT),
                    $phone,
                    $profilePath
                ]);

                $_SESSION['success'] = "Registration successful! Please login.";
                header("Location: " . base_url('auth/login'));
                exit;
            }
        }

        require_once __DIR__ . '/../views/auth/register.php';
    }

    /* ===================== LOGOUT ===================== */
    public function logout()
    {
        // Clear all session data
        $_SESSION = array();

        // Destroy the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        // Destroy the old session, then start a fresh one for the flash message
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['success'] = "You have been logged out successfully.";
        header("Location: " . base_url('auth/login'));
        exit();
    }

    /* ===================== FORGOT PASSWORD (optional) ===================== */
    public function forgotPassword()
    {
        // Password recovery by e-mail is not configured on this server yet.
        require_once __DIR__ . '/../views/auth/forgot_password.php';
    }

    /* ===================== RESET PASSWORD (optional) ===================== */
    public function resetPassword($token = null)
    {
        // Password recovery by e-mail is not configured on this server yet.
        require_once __DIR__ . '/../views/auth/reset_password.php';
    }
}