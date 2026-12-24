<?php
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../core/Database.php';


class Admin
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /** Redirect non-admin visitors to the login page. */
    private function requireAdmin(): void
    {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
            header("Location: " . base_url('auth/login'));
            exit;
        }
    }

    /** Reject non-admin AJAX/JSON requests with HTTP 401. */
    private function requireAdminJson(): void
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
    }

    /** Reject state-changing JSON endpoints unless called with POST. */
    private function requirePostJson(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            echo json_encode(['success' => false, 'message' => 'Method not allowed', 'error' => 'Method not allowed']);
            exit;
        }
    }

    public function dashboard()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header("Location: " . base_url('auth/login'));
            exit;
        }
        $adminId = $_SESSION['user_id'];
        // echo "<script>console.log('Admin ID: $adminId');</script>";


        // Get total counts
        $totalFarmers = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role='farmer'")->fetchColumn();
        $totalCustomers = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
        $totalRevenue = $this->pdo->query("SELECT SUM(amount) FROM payments")->fetchColumn();
        $totalProducts = $this->pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        $totalAdmins = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
        $growthData = $this->getUserGrowth();
        $farmers = $this->getFarmers();
        $newFarmersCount = count(array_filter($farmers, fn($f) => $f['new']));
        $customers = $this->getCustomer();
        $newCustomersCount = count(array_filter($customers, fn($c) => $c['new']));
        $contacts = $this->getContacts();
        try {
            $newContactCount = (int)$this->pdo->query("SELECT COUNT(*) FROM contact_us WHERE status = 0")->fetchColumn();
        } catch (Exception $e) {
            $newContactCount = 0;
        }
        $transactions = $this->getPayments();
        $newTransactionsCount = count(array_filter($transactions, fn($p) => $p['new'] == 1));
        $totalNotifications = $newFarmersCount + $newCustomersCount + $newTransactionsCount + $newContactCount;
        $adminUsers = $this->getAdmin();
        $superAdmin = $this->pdo->query("SELECT id FROM users WHERE role='admin' AND is_super_admin=1 ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);

        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ? AND role='admin'");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        $adminImage = !empty($admin['profile_image'])
            ? base_url($admin['profile_image'])
            : base_url('uploads/profiles/placeholder.png');
        $monthlyPrice = subscription_monthly_price();

        require_once __DIR__ . '/../views/admin/dashboard.php';
    }

    public function getUserGrowth()
    {
        $this->requireAdmin();
        $stmt = $this->pdo->query("
        SELECT 
            MONTH(created_at) AS month_num,
            SUM(CASE WHEN role='farmer' THEN 1 ELSE 0 END) AS farmers,
            SUM(CASE WHEN role='customer' THEN 1 ELSE 0 END) AS customers
        FROM users
        WHERE YEAR(created_at) = YEAR(CURDATE())
        GROUP BY MONTH(created_at)
        ORDER BY MONTH(created_at)
    ");

        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

        $farmers = array_fill(0, 12, 0);
        $customers = array_fill(0, 12, 0);

        $totalFarmers = 0;
        $totalCustomers = 0;

        foreach ($results as $row) {
            $index = $row['month_num'] - 1;

            $totalFarmers += (int)$row['farmers'];
            $totalCustomers += (int)$row['customers'];

            $farmers[$index] = $totalFarmers;
            $customers[$index] = $totalCustomers;
        }

        return [
            'labels' => $labels,
            'farmers' => $farmers,
            'customers' => $customers
        ];
    }

    public function getFarmers()
    {
        $this->requireAdmin();
        $stmt = $this->pdo->prepare("
        SELECT *
        FROM users
        WHERE role='farmer' AND is_active=1
        ORDER BY is_new_seen ASC, id DESC
    ");
        $stmt->execute();
        $farmers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($farmers as &$f) {
            $stmt2 = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE farmer_id=?");
            $stmt2->execute([$f['id']]);
            $f['total_products'] = $stmt2->fetchColumn() . " Items";

            // Mark new for frontend
            $f['new'] = $f['is_new_seen'] == 0;
        }
        return $farmers;
    }

    public function markfarmersSeen()
    {
        $this->requireAdminJson();
        $this->requirePostJson();
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET is_new_seen = 1 WHERE role='farmer' AND is_active=1");
            $stmt->execute();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function deleteFarmer()
    {
        $this->requireAdminJson();
        $this->requirePostJson();
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ? AND role='farmer'");
            $stmt->execute([$id]);
            echo json_encode(['success' => (bool)$stmt->rowCount(), 'error' => $stmt->rowCount() ? null : 'Farmer not found']);
        } catch (Exception $e) {
            error_log('deleteFarmer failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Unable to delete farmer']);
        }
        exit;
    }

    public function getCustomer()
    {
        $this->requireAdmin();
        $stmt = $this->pdo->prepare("
        SELECT *
        FROM users
        WHERE role='customer' AND is_active=1
        ORDER BY is_new_seen ASC, id DESC
    ");
        $stmt->execute();
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($customers as &$f) {
            // Mark new for frontend
            $f['new'] = $f['is_new_seen'] == 0;
        }
        return $customers;
    }

    public function markcustomerSeen()
    {
        $this->requireAdminJson();
        $this->requirePostJson();
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET is_new_seen = 1 WHERE role='customer' AND is_active=1");
            $stmt->execute();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function deleteCustomer()
    {
        $this->requireAdminJson();
        $this->requirePostJson();
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ? AND role='customer'");
            $stmt->execute([$id]);
            echo json_encode(['success' => (bool)$stmt->rowCount(), 'error' => $stmt->rowCount() ? null : 'Customer not found']);
        } catch (Exception $e) {
            error_log('deleteCustomer failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Unable to delete customer']);
        }
        exit;
    }

    public function getContacts()
    {
        $this->requireAdmin();
        $stmt = $this->pdo->prepare("
        SELECT c.*, u.name, u.email
        FROM contact_us c
        JOIN users u ON c.user_id = u.id
        ORDER BY c.created_at DESC
    ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPayments()
    {
        $this->requireAdmin();
        try {
            $stmt = $this->pdo->prepare("
            SELECT 
                p.id AS txn_id,
                u.name AS user,
                p.method,
                p.amount,
                p.new,
                p.created_at AS date,
                u.subscription_months AS months,
                p.screenshot
            FROM payments p
            JOIN users u ON p.user_id = u.id
            ORDER BY p.new DESC, p.created_at DESC
        ");

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
    public function markPaymentsSeen()
    {
        $this->requireAdminJson();
        $this->requirePostJson();
        try {
            $stmt = $this->pdo->prepare("UPDATE payments SET `new` = 0 WHERE `new` = 1");
            $stmt->execute();

            echo json_encode([
                'success' => true,
                'rows_affected' => $stmt->rowCount()
            ]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }

    public function getNotificationCount()
    {
        $this->requireAdminJson();
        try {

            $newFarmersCount = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role='farmer' AND is_new_seen = 0")->fetchColumn();

            $newCustomersCount = $this->pdo->query("SELECT COUNT(*) FROM users WHERE role='customer' AND is_new_seen = 0")->fetchColumn();

            $newTransactionsCount = $this->pdo->query("SELECT COUNT(*) FROM payments WHERE `new` = 1")->fetchColumn();

            try {
                $newContactsCount = (int)$this->pdo->query("SELECT COUNT(*) FROM contact_us WHERE status = 0")->fetchColumn();
            } catch (Exception $e) {
                $newContactsCount = 0;
            }

            $total = $newFarmersCount + $newCustomersCount + $newTransactionsCount + $newContactsCount;

            echo json_encode([
                'success' => true,
                'count' => $total
            ]);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false]);
            exit;
        }
    }

    public function approveFarmer()
    {
        $this->requireAdminJson();
        $this->requirePostJson();
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $this->pdo->prepare("UPDATE users SET is_approve = 1 WHERE id = ? AND role='farmer'");
            $stmt->execute([$id]);
            echo json_encode(['success' => (bool)$stmt->rowCount(), 'error' => $stmt->rowCount() ? null : 'Farmer not found']);
        } catch (Exception $e) {
            error_log('approveFarmer failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Unable to approve farmer']);
        }
        exit;
    }

    /** Create the settings table on demand so the feature works on existing installs. */
    private function ensureSettingsTable(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `settings` (
                `setting_key` varchar(100) NOT NULL,
                `setting_value` varchar(255) NOT NULL,
                `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`setting_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    /** Save the farmer subscription monthly price (MMK). */
    public function saveSubscriptionSettings()
    {
        $this->requireAdminJson();
        $this->requirePostJson();

        $raw = str_replace(',', '', trim((string)($_POST['monthly_price'] ?? '')));
        if ($raw === '' || !ctype_digit($raw) || (int)$raw < 1 || (int)$raw > 100000000) {
            echo json_encode(['success' => false, 'message' => 'Enter a valid monthly price greater than zero.']);
            exit;
        }
        $price = (int)$raw;

        try {
            $this->ensureSettingsTable();
            $stmt = $this->pdo->prepare("
                INSERT INTO settings (setting_key, setting_value)
                VALUES ('farmer_monthly_price', ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            $stmt->execute([(string)$price]);
            echo json_encode([
                'success' => true,
                'monthly_price' => $price,
                'formatted' => number_format($price),
            ]);
        } catch (Throwable $e) {
            error_log('saveSubscriptionSettings failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Unable to save the subscription price.']);
        }
        exit;
    }

    /** Update a farmer's subscription period (months) and recalculate the total. */
    public function updateFarmerSubscription()
    {
        $this->requireAdminJson();
        $this->requirePostJson();

        $id = (int)($_POST['id'] ?? 0);
        $months = (int)($_POST['months'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Farmer not found.']);
            exit;
        }
        if ($months < 1 || $months > 120) {
            echo json_encode(['success' => false, 'message' => 'Months must be between 1 and 120.']);
            exit;
        }

        try {
            $monthlyPrice = subscription_monthly_price();
            $total = $months * $monthlyPrice;

            $check = $this->pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'farmer' AND is_active = 1");
            $check->execute([$id]);
            if (!$check->fetchColumn()) {
                echo json_encode(['success' => false, 'message' => 'Farmer not found.']);
                exit;
            }

            $stmt = $this->pdo->prepare("
                UPDATE users
                SET subscription_months = ?, subscription_price = ?
                WHERE id = ? AND role = 'farmer' AND is_active = 1
            ");
            $stmt->execute([$months, $total, $id]);

            echo json_encode([
                'success' => true,
                'months' => $months,
                'subscription_price' => $total,
                'formatted_total' => number_format($total),
                'formatted_monthly' => number_format($monthlyPrice),
            ]);
        } catch (Throwable $e) {
            error_log('updateFarmerSubscription failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Unable to update the farmer subscription.']);
        }
        exit;
    }

    public function updateProfile()
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . base_url('admin/dashboard') . "#view-admin-profile");
            exit;
        }

        $id = (int)$_SESSION['user_id'];
        $redirect = base_url('admin/dashboard');

        $oldPassword = trim($_POST['old_password'] ?? '');
        $newPassword = trim($_POST['new_password'] ?? '');
        $confirmPassword = trim($_POST['confirm_password'] ?? '');

        // Only change the password when the admin actually filled in the password fields
        if ($oldPassword !== '' || $newPassword !== '' || $confirmPassword !== '') {
            $passwordErrors = [];

            $stmt = $this->pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($oldPassword, $user['password'])) {
                $passwordErrors['old_password'] = "Old password is incorrect";
            }
            if (strlen($newPassword) < 6) {
                $passwordErrors['new_password'] = "New password must be at least 6 characters";
            }
            if ($newPassword !== $confirmPassword) {
                $passwordErrors['confirm_password'] = "Passwords do not match";
            }

            if (!empty($passwordErrors)) {
                $_SESSION['password_errors'] = $passwordErrors;
                header("Location: " . $redirect . "#view-admin-profile");
                exit;
            }

            $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $id]);
            $_SESSION['password_success'] = "Password updated successfully.";
        }

        if (!empty($_FILES['profile_image']['name']) && ($_FILES['profile_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../public/uploads/profiles';
            $upload = store_uploaded_image($_FILES['profile_image'], $uploadDir, 'admin_', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
            if (!$upload['ok']) {
                $_SESSION['profile_error'] = $upload['error'] ?: "Failed to upload the profile image.";
                header("Location: " . $redirect . "#view-admin-profile");
                exit;
            }
            $fileName = $upload['filename'];

            // Remove the previous image (if it was an uploaded file, not the placeholder)
            $oldStmt = $this->pdo->prepare("SELECT profile_image FROM users WHERE id = ?");
            $oldStmt->execute([$id]);
            $oldImage = $oldStmt->fetchColumn();

            $relativePath = 'uploads/profiles/' . $fileName;
            $stmt = $this->pdo->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
            $stmt->execute([$relativePath, $id]);

            if (!empty($oldImage) && basename($oldImage) !== 'placeholder.png' && $oldImage !== $relativePath) {
                $oldFile = __DIR__ . '/../../public/' . ltrim($oldImage, '/');
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
        }

        if (empty($_SESSION['password_success'])) {
            $_SESSION['profile_success'] = "Profile Updated Successfully";
        }
        header("Location: " . $redirect . "#view-admin-profile");
        exit;
    }

    public function createAdmin()
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . base_url('admin/dashboard') . "#view-admin-profile");
            exit;
        }

        $stmt = $this->pdo->prepare("SELECT is_super_admin FROM users WHERE id=?");
        $stmt->execute([$_SESSION['user_id']]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin || $admin['is_super_admin'] != 1) {
            $_SESSION['profile_error'] = "Only the Super Admin can create new admins.";
            header("Location: " . base_url('admin/dashboard') . "#view-admin-profile");
            exit;
        }

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $errors = [];
        if ($name === '') {
            $errors[] = "Name is required.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "A valid email address is required.";
        }
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters.";
        }
        if ($password !== $confirm) {
            $errors[] = "Passwords do not match.";
        }

        if (empty($errors)) {
            $check = $this->pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $errors[] = "Email already exists.";
            }
        }

        if (!empty($errors)) {
            $_SESSION['profile_error'] = implode(' ', $errors);
            header("Location: " . base_url('admin/dashboard') . "#view-admin-profile");
            exit;
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare("
            INSERT INTO users (role, name, email, password, is_active, is_approve, is_super_admin)
            VALUES ('admin', ?, ?, ?, 1, 1, 0)
        ");
        $stmt->execute([$name, $email, $hashed]);

        $_SESSION['profile_success'] = "New administrator created successfully.";
        header("Location: " . base_url('admin/dashboard') . "#view-admin-profile");
        exit;
    }

    public function getAdmin()
    {
        $this->requireAdmin();
        $stmt = $this->pdo->prepare("
        SELECT *
        FROM users
        WHERE role='admin' AND is_active=1
        ORDER BY is_new_seen ASC, id DESC
    ");
        $stmt->execute();
        $admin = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($admin as &$a) {
            $a['new'] = $a['is_new_seen'] == 0;
        }
        return $admin;
    }

    public function deleteAdmin()
    {
        $this->requireAdminJson();
        $this->requirePostJson();

        if (empty($_SESSION['is_super_admin']) || $_SESSION['is_super_admin'] != 1) {
            echo json_encode(['success' => false, 'message' => 'Only the Super Admin can remove admins']);
            return;
        }

        if (!isset($_POST['id'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            return;
        }

        $id = (int)$_POST['id'];

        if ($id === (int)$_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'You cannot delete your own account']);
            return;
        }

        try {
            $check = $this->pdo->prepare("SELECT is_super_admin FROM users WHERE id = ? AND role='admin' AND is_active = 1");
            $check->execute([$id]);
            $target = $check->fetch(PDO::FETCH_ASSOC);

            if (!$target) {
                echo json_encode(['success' => false, 'message' => 'Admin not found']);
                return;
            }
            if ($target['is_super_admin'] == 1) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete a Super Admin']);
                return;
            }

            $stmt = $this->pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ? AND role='admin'");
            $stmt->execute([$id]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Admin not found']);
            }
        } catch (Exception $e) {
            error_log('deleteAdmin failed: ' . $e->getMessage());
            echo json_encode([
                'success' => false,
                'message' => 'Server error'
            ]);
        }
    }

    public function MakeSuperAdmin()
    {
        $this->requireAdminJson();
        $this->requirePostJson();

        if (empty($_SESSION['is_super_admin']) || $_SESSION['is_super_admin'] != 1) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized action']);
            return;
        }

        if (!isset($_POST['id'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            return;
        }

        $id = (int)$_POST['id'];

        if ($id == $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'You are already Super Admin']);
            return;
        }

        try {

            $stmt = $this->pdo->prepare("
            UPDATE users 
            SET is_super_admin = 1 
            WHERE id = ? 
            AND role = 'admin'
        ");
            $stmt->execute([$id]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Admin not found']);
            }
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Server error'
            ]);
        }
    }

    public function logout()
    {
        $_SESSION = array();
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

        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['success'] = "You have been logged out successfully.";
        header("Location: " . base_url('auth/login'));
        exit;
    }
}
