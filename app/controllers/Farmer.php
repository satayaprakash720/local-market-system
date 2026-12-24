<?php

require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/fpdf186/fpdf.php';
require_once __DIR__ . '/../models/Order.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
//  var_dump($farmerId);
// exit;
// if (isset($_SESSION['user_id'])) {
//     echo "Your current ID is: " . $_SESSION['user_id'];
// } else {
//     echo "No user is logged in.";


// }

class Farmer
{

    private $pdo;
    private $orderModel;
    private $monthlyViews = 0;
    public function __construct()
    {
        $db = Database::getInstance()->getConnection();
        // $this->orderModel = new Order($db);
        $this->pdo = Database::getInstance()->getConnection();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /* ===================== PAYMENT PAGE ===================== */
    public function payment()
    
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Must come from registration
        if (!isset($_SESSION['temp_user'])) {
            header("Location: " . base_url('auth/register'));
            exit;
        }

        $farmer = $_SESSION['temp_user'];

        // Make sure these variables are defined
        $subscriptionMonths = max(1, (int)($farmer['months'] ?? 1));
        $monthlyPrice = (int)($farmer['monthly_price'] ?? subscription_monthly_price());
        $subscriptionPrice = (int)($farmer['subscription_price'] ?? ($subscriptionMonths * $monthlyPrice));
        $totalAmount = $subscriptionPrice; // For consistency

        require_once __DIR__ . '/../views/farmer/payment.php';
    }

    /* ===================== CONFIRM PAYMENT ===================== */
    public function confirmPayment()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . base_url('auth/register'));
            exit;
        }

        if (!isset($_SESSION['temp_user'])) {
            $_SESSION['error'] = "Invalid session. Please register first.";
            header("Location: " . base_url('auth/register'));
            exit;
        }

        $tempUser = $_SESSION['temp_user'];
        $method   = $_POST['payment_method'] ?? '';

        if (!in_array($method, ['kbz', 'wave'])) {
            $_SESSION['error'] = "Invalid payment method";
            header("Location: " . base_url('farmer/payment'));
            exit;
        }

        /* ================== UPLOAD SCREENSHOT ================== */
        if (!isset($_FILES['screenshot']) || ($_FILES['screenshot']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $_SESSION['error'] = "Transaction screenshot is required";
            header("Location: " . base_url('farmer/payment'));
            exit;
        }

        $uploadDir = __DIR__ . '/../../public/uploads/payments';
        $upload = store_uploaded_image($_FILES['screenshot'], $uploadDir, 'pay_', ['jpg', 'jpeg', 'png', 'gif', 'webp'], 10 * 1024 * 1024);
        if (!$upload['ok']) {
            $_SESSION['error'] = $upload['error'] ?: "Failed to upload screenshot";
            header("Location: " . base_url('farmer/payment'));
            exit;
        }
        $fileName = $upload['filename'];
        $filePath = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $fileName;

        $subscriptionMonths = max(1, (int)($tempUser['months'] ?? 1));
        $monthlyPrice = (int)($tempUser['monthly_price'] ?? subscription_monthly_price());
        $subscriptionPrice = (int)($tempUser['subscription_price'] ?? ($subscriptionMonths * $monthlyPrice));
        $passwordHash = $tempUser['password_hash'] ?? ($tempUser['password'] ?? '');

        /* ================== INSERT Farmer AND PAYMENT ================== */
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO users
                (role, name, email, password, phone, address, subscription_months, subscription_price, profile_image, is_active,is_approve)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1,0)
            ");
            $stmt->execute([
                'farmer',
                $tempUser['name'],
                $tempUser['email'],
                $passwordHash,
                $tempUser['phone'],
                $tempUser['address'],
                $subscriptionMonths,
                $subscriptionPrice,
                $tempUser['profile'] ?? null
            ]);

            $userId = $this->pdo->lastInsertId();

            // Insert payment record
            $stmt = $this->pdo->prepare("
                INSERT INTO payments (user_id, method, amount, screenshot)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId,
                $method,
                $subscriptionPrice,
                $fileName
            ]);

            $this->pdo->commit();

            // Farmer accounts must be approved by an admin before they can log in.
            unset($_SESSION['temp_user']);
            $_SESSION['success'] = "Registration successful! Your account is pending admin approval.";

            header("Location: " . base_url('auth/login'));
            exit;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if (is_file($filePath)) {
                @unlink($filePath);
            }
            error_log("Payment transaction failed: " . $e->getMessage());
            $_SESSION['error'] = "Registration failed. Please try again.";
            header("Location: " . base_url('farmer/payment'));
            exit;
        }
    }

    /* ===================== DASHBOARD ===================== */
    public function dashboard()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            $_SESSION['error'] = "Please login to access dashboard";
            header("Location: " . base_url('auth/login'));
            exit;
        }

        $farmerId = $_SESSION['user_id'] ?? null;
        if (!$farmerId) die("Farmer not logged in!");

        // Orders for this farmer (includes customer name, products and total quantity)
        $orders = $this->getOrders();

        $stmt = $this->pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE farmer_id = ? AND is_read = 0");
        $stmt->execute([$farmerId]);
        $unreadOrders = (int)$stmt->fetchColumn();
        if (isset($_GET['section']) && $_GET['section'] === 'orders') {
            $stmt = $this->pdo->prepare("UPDATE orders SET is_read = 1 WHERE farmer_id = ?");
            $stmt->execute([$farmerId]);
            $unreadOrders = 0;
        }

        // Farmer info
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$farmerId]);
        $farmer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$farmer) {
            $_SESSION = [];
            session_destroy();
            header("Location: " . base_url('auth/login'));
            exit;
        }

        if (isset($farmer['is_approve']) && $farmer['is_approve'] != 1) {
            $_SESSION = [];
            session_destroy();
            session_start();
            $_SESSION['error'] = "Your account is waiting for admin approval.";
            header("Location: " . base_url('auth/login'));
            exit;
        }

        if ($farmer['is_active'] != 1) {
            $_SESSION = [];
            session_destroy();
            session_start();
            $_SESSION['error'] = "Your account has been deactivated. Please contact support.";
            header("Location: " . base_url('auth/login'));
            exit;
        }

        // Active Products Count
        $productCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE farmer_id = ?");
        $productCountStmt->execute([$farmerId]);
        $activeProducts = $productCountStmt->fetchColumn();

        // For now, set other stats to 0 until orders table is created
        $monthlySales = 0;
        $monthlyOrders = 0;
        $monthlyVisitors = 0;

        // Empty arrays for charts (will show zeros)
        $dailySales = [];
        $dailyOrders = [];
        $bestSelling = [];

        // Get all categories
        $catStmt = $this->pdo->query("SELECT * FROM categories ORDER BY categories_name");
        $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch products for this farmer with categories and units
        $stmt = $this->pdo->prepare("
            SELECT p.*, c.categories_name, u.unit_name
            FROM products p
            LEFT JOIN categories c ON p.categories_id = c.categories_id
            LEFT JOIN units u ON p.unit_id = u.unit_id
            WHERE p.farmer_id = ?
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$farmerId]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch all units for dropdown
        $unitsStmt = $this->pdo->query("SELECT unit_name FROM units ORDER BY unit_name");
        $units = $unitsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Get password error/success messages from session
        $passwordErrors = $_SESSION['password_errors'] ?? [];
        $passwordSuccess = $_SESSION['password_success'] ?? '';
        unset($_SESSION['password_errors'], $_SESSION['password_success']);

        require __DIR__ . '/../views/farmer/dashboard.php';
    }
public function logout()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Clear all session data
    $_SESSION = array();
    
    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page
    header("Location: " . base_url('auth/login'));
    exit;
}
    // ➕ ADD PRODUCT METHOD
    public function addProduct()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . base_url('farmer/dashboard'));
            exit;
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        $farmerId = $_SESSION['user_id'];

        // Validate inputs
        $errors = [];

        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            $errors[] = "Product name is required";
        }

        $categoryName = trim($_POST['category_name'] ?? '');
        if (empty($categoryName)) {
            $errors[] = "Category is required";
        }

        $price = isset($_POST['price']) ? (int)$_POST['price'] : 0;
        if ($price <= 0) {
            $errors[] = "Price must be greater than 0";
        }

        $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
        if ($quantity < 0) {
            $errors[] = "Quantity cannot be negative";
        }

        $unit = trim($_POST['unit'] ?? '');
        if (empty($unit)) {
            $errors[] = "Unit is required";
        }

        if (!empty($errors)) {
            $_SESSION['product_errors'] = $errors;
            header("Location: " . base_url('farmer/dashboard#add-product-section'));
            exit;
        }

        // Handle image upload first so an invalid upload never creates orphan categories/units
        if (empty($_FILES['image']['name']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $_SESSION['product_errors'] = ["Product image is required"];
            header("Location: " . base_url('farmer/dashboard#add-product-section'));
            exit;
        }

        $dir = __DIR__ . '/../../public/uploads/products';
        $upload = store_uploaded_image($_FILES['image'], $dir, 'product_', ['jpg', 'jpeg', 'png', 'gif']);
        if (!$upload['ok']) {
            $_SESSION['product_errors'] = [$upload['error'] ?: "Failed to upload image"];
            header("Location: " . base_url('farmer/dashboard#add-product-section'));
            exit;
        }
        $imageName = $upload['filename'];
        $uploadedPath = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $imageName;

        // Handle category
        $stmt = $this->pdo->prepare("SELECT categories_id FROM categories WHERE categories_name = ?");
        $stmt->execute([$categoryName]);
        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($category) {
            $categories_id = $category['categories_id'];
        } else {
            // create new category
            $stmt = $this->pdo->prepare("INSERT INTO categories (categories_name) VALUES (?)");
            $stmt->execute([$categoryName]);
            $categories_id = $this->pdo->lastInsertId();
        }

        // Handle unit - get or create
        $unit_id = null;
        if (!empty($unit)) {
            $unitStmt = $this->pdo->prepare("SELECT unit_id FROM units WHERE unit_name = ?");
            $unitStmt->execute([$unit]);
            $unitRow = $unitStmt->fetch(PDO::FETCH_ASSOC);

            if ($unitRow) {
                $unit_id = $unitRow['unit_id'];
            } else {
                // create new unit
                $insertUnit = $this->pdo->prepare("INSERT INTO units (unit_name) VALUES (?)");
                $insertUnit->execute([$unit]);
                $unit_id = $this->pdo->lastInsertId();
            }
        }

        // Insert product with unit_id and unit name
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO products 
                (farmer_id, name, price, quantity, unit_id, unit, categories_id, image) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $farmerId,
                $name,
                $price,
                $quantity,
                $unit_id,
                $unit,
                $categories_id,
                $imageName
            ]);
        } catch (PDOException $e) {
            if (is_file($uploadedPath)) {
                @unlink($uploadedPath);
            }
            error_log("addProduct failed: " . $e->getMessage());
            $_SESSION['product_errors'] = ["Unable to save the product. Please try again."];
            header("Location: " . base_url('farmer/dashboard#add-product-section'));
            exit;
        }

        $_SESSION['success'] = "Product added successfully!";
        header("Location: " . base_url('farmer/dashboard#my-products-section'));
        exit;
    }

    // ➕ Show PRODUCT METHOD
    public function myProducts()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        $farmerId = $_SESSION['user_id'];

        // Fetch all products with their categories and units
        $stmt = $this->pdo->prepare("
            SELECT p.*, c.categories_name, u.unit_name
            FROM products p
            LEFT JOIN categories c ON p.categories_id = c.categories_id
            LEFT JOIN units u ON p.unit_id = u.unit_id
            WHERE p.farmer_id = ?
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$farmerId]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $products;
    }

    // ➕ Edit PRODUCT METHOD
    public function editProduct($productId)
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        $farmerId = $_SESSION['user_id'];
        $conn = $this->pdo;

        // GET PRODUCT
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id AND farmer_id = :farmer_id");
        $stmt->execute([
            ':id' => $productId,
            ':farmer_id' => $farmerId
        ]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $_SESSION['error'] = "Product not found or access denied.";
            header("Location: " . base_url('farmer/dashboard'));
            exit;
        }

        // HANDLE POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            // Store old IDs before updating
            $oldCategoryId = $product['categories_id'];
            $oldUnitId = $product['unit_id'];

            $name         = trim($_POST['name'] ?? '');
            $categoryName = trim($_POST['category_name'] ?? '');
            $price        = isset($_POST['price']) ? (int)$_POST['price'] : 0;
            $quantity     = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
            $unit         = trim($_POST['unit'] ?? '');

            // Validate inputs
            if (empty($name) || empty($categoryName) || $price <= 0 || $quantity < 0 || empty($unit)) {
                $_SESSION['error'] = "All fields are required and must be valid";
                header("Location: " . base_url('farmer/dashboard#my-products-section'));
                exit;
            }

            // Validate/store any new image before creating category or unit rows
            $imageName = $product['image'];
            $newImageFile = null;

            if (!empty($_FILES['image']['name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $dir = __DIR__ . '/../../public/uploads/products';
                $upload = store_uploaded_image($_FILES['image'], $dir, 'product_', ['jpg', 'jpeg', 'png', 'gif']);
                if (!$upload['ok']) {
                    $_SESSION['error'] = $upload['error'] ?: "Failed to upload image";
                    header("Location: " . base_url('farmer/dashboard#my-products-section'));
                    exit;
                }
                $imageName = $upload['filename'];
                $newImageFile = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $imageName;
            }

            // CATEGORY CHECK
            $catStmt = $conn->prepare("SELECT categories_id FROM categories WHERE categories_name = :name");
            $catStmt->execute([':name' => $categoryName]);
            $catRow = $catStmt->fetch(PDO::FETCH_ASSOC);

            if ($catRow) {
                $categoryId = $catRow['categories_id'];
            } else {
                $insertCat = $conn->prepare("INSERT INTO categories (categories_name) VALUES (:name)");
                $insertCat->execute([':name' => $categoryName]);
                $categoryId = $conn->lastInsertId();
            }

            // UNIT CHECK - get or create
            $unitId = null;
            if (!empty($unit)) {
                $unitStmt = $conn->prepare("SELECT unit_id FROM units WHERE unit_name = :name");
                $unitStmt->execute([':name' => $unit]);
                $unitRow = $unitStmt->fetch(PDO::FETCH_ASSOC);

                if ($unitRow) {
                    $unitId = $unitRow['unit_id'];
                } else {
                    $insertUnit = $conn->prepare("INSERT INTO units (unit_name) VALUES (:name)");
                    $insertUnit->execute([':name' => $unit]);
                    $unitId = $conn->lastInsertId();
                }
            }

            try {
                $update = $this->pdo->prepare("
                    UPDATE products 
                    SET name = :name,
                        categories_id = :categories_id,
                        price = :price,
                        quantity = :quantity,
                        unit_id = :unit_id,
                        unit = :unit,
                        image = :image
                    WHERE id = :id AND farmer_id = :farmer_id
                ");

                $update->execute([
                    ':name' => $name,
                    ':categories_id' => $categoryId,
                    ':price' => $price,
                    ':quantity' => $quantity,
                    ':unit_id' => $unitId,
                    ':unit' => $unit,
                    ':image' => $imageName,
                    ':id' => $productId,
                    ':farmer_id' => $farmerId
                ]);
            } catch (PDOException $e) {
                if ($newImageFile !== null && is_file($newImageFile)) {
                    @unlink($newImageFile);
                }
                error_log("editProduct failed: " . $e->getMessage());
                $_SESSION['error'] = "Unable to update the product. Please try again.";
                header("Location: " . base_url('farmer/dashboard#my-products-section'));
                exit;
            }

            // Only delete the previous image after the update has been saved.
            if ($newImageFile !== null && !empty($product['image']) && $product['image'] !== $imageName) {
                $oldPath = __DIR__ . '/../../public/uploads/products/' . basename($product['image']);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            // Check if old category is now orphaned and should be deleted
            if ($oldCategoryId && $oldCategoryId != $categoryId) {
                $checkCatStmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE categories_id = ?");
                $checkCatStmt->execute([$oldCategoryId]);
                $productCount = $checkCatStmt->fetchColumn();

                // If no products use the old category, delete it
                if ($productCount == 0) {
                    $deleteOldCat = $this->pdo->prepare("DELETE FROM categories WHERE categories_id = ?");
                    $deleteOldCat->execute([$oldCategoryId]);
                }
            }

            // Check if old unit is now orphaned and should be deleted
            if ($oldUnitId && $oldUnitId != $unitId) {
                $checkUnitStmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE unit_id = ?");
                $checkUnitStmt->execute([$oldUnitId]);
                $productCount = $checkUnitStmt->fetchColumn();

                // If no products use the old unit, delete it
                if ($productCount == 0) {
                    $deleteOldUnit = $this->pdo->prepare("DELETE FROM units WHERE unit_id = ?");
                    $deleteOldUnit->execute([$oldUnitId]);
                }
            }

            $_SESSION['success'] = "Product updated successfully!";
            header("Location: " . base_url('farmer/dashboard#my-products-section'));
            exit;
        }

        // For GET request, fetch unit_name along with product
        if ($product['unit_id']) {
            $unitStmt = $this->pdo->prepare("SELECT unit_name FROM units WHERE unit_id = ?");
            $unitStmt->execute([$product['unit_id']]);
            $unitRow = $unitStmt->fetch(PDO::FETCH_ASSOC);
            $product['unit_name'] = $unitRow ? $unitRow['unit_name'] : '';
        } else {
            $product['unit_name'] = '';
        }

        return $product;
    }

    // ➕ Delete PRODUCT METHOD
    public function deleteProduct($productId)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo "Invalid request method";
            exit;
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            http_response_code(401);
            echo "Unauthorized";
            exit;
        }

        $farmerId = $_SESSION['user_id'];

        // First, get the product details including category_id and unit_id
        $stmt = $this->pdo->prepare("SELECT image, categories_id, unit_id FROM products WHERE id = :id AND farmer_id = :farmer_id");
        $stmt->execute([':id' => $productId, ':farmer_id' => $farmerId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            http_response_code(404);
            echo "Product not found";
            exit;
        }

        // Store IDs before deleting product
        $categoryId = $product['categories_id'];
        $unitId = $product['unit_id'];

        // Delete product image if exists
        if (!empty($product['image'])) {
            $path = __DIR__ . '/../../public/uploads/products/' . $product['image'];
            if (file_exists($path)) {
                unlink($path);
            }
        }

        // Delete the product
        $delete = $this->pdo->prepare("DELETE FROM products WHERE id=:id AND farmer_id=:farmer_id");
        $delete->execute([':id' => $productId, ':farmer_id' => $farmerId]);

        // Check if this category is now orphaned (no other products using it)
        if ($categoryId) {
            $checkCatStmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE categories_id = ?");
            $checkCatStmt->execute([$categoryId]);
            $productCount = $checkCatStmt->fetchColumn();

            // If no products use this category, delete it
            if ($productCount == 0) {
                $deleteCat = $this->pdo->prepare("DELETE FROM categories WHERE categories_id = ?");
                $deleteCat->execute([$categoryId]);
            }
        }

        // Check if this unit is now orphaned (no other products using it)
        if ($unitId) {
            $checkUnitStmt = $this->pdo->prepare("SELECT COUNT(*) FROM products WHERE unit_id = ?");
            $checkUnitStmt->execute([$unitId]);
            $productCount = $checkUnitStmt->fetchColumn();

            // If no products use this unit, delete it
            if ($productCount == 0) {
                $deleteUnit = $this->pdo->prepare("DELETE FROM units WHERE unit_id = ?");
                $deleteUnit->execute([$unitId]);
            }
        }

        echo "success";
    }

    // ➕ UPDATE PROFILE METHOD
    public function updateProfile()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . base_url('farmer/dashboard#profile-section'));
            exit;
        }

        $userId = $_SESSION['user_id'];

        /* =====================  Get current data FIRST ===================== */
        $stmt = $this->pdo->prepare("SELECT profile_image, phone FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            die("User not found");
        }

        $profilePath = $user['profile_image'];
        $phone = !empty($_POST['phone']) ? trim($_POST['phone']) : $user['phone'];

        /* ===== IMAGE UPLOAD ===== */
        if (isset($_FILES['profile_image']) && ($_FILES['profile_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadDir = __DIR__ . '/../../public/uploads/profiles';
            $upload = store_uploaded_image($_FILES['profile_image'], $uploadDir, 'profile_', ['jpg', 'jpeg', 'png', 'gif']);
            if (!$upload['ok']) {
                $_SESSION['error'] = $upload['error'] ?: "Only JPG and PNG images are allowed";
                header("Location: " . base_url('farmer/dashboard#profile-section'));
                exit;
            }

            $newProfilePath = 'uploads/profiles/' . $upload['filename'];
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET profile_image = ?, phone = ?
                WHERE id = ?
            ");
            $stmt->execute([$newProfilePath, $phone, $userId]);

            // Remove the previous image (if it was an uploaded file, not the placeholder)
            $oldRelative = (string)$user['profile_image'];
            if ($oldRelative !== '' && $oldRelative !== $newProfilePath
                && strpos(basename($oldRelative), 'placeholder') === false
                && strpos(basename($oldRelative), 'default') === false) {
                $oldPath = __DIR__ . '/../../public/uploads/profiles/' . basename($oldRelative);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $profilePath = $newProfilePath;
        } else {
            /* ===== UPDATE DATABASE ===== */
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET profile_image = ?, phone = ?
                WHERE id = ?
            ");
            $stmt->execute([$profilePath, $phone, $userId]);
        }

        $_SESSION['success'] = "Profile updated successfully!";
        header("Location: " . base_url('farmer/dashboard#profile-section'));
        exit;
    }

    // ➕ UPDATE PASSWORD METHOD
    public function updatePassword()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . base_url('farmer/dashboard#profile-section'));
            exit;
        }

        $userId = $_SESSION['user_id'];
        $errors = [];

        $oldPassword     = $_POST['old_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Get current password from DB
        $stmt = $this->pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Validate old password
        if (!$user || !password_verify($oldPassword, $user['password'])) {
            $errors['old_password'] = "Old password is incorrect.";
        }

        // Validate new password length
        if (strlen($newPassword) < 6) {
            $errors['new_password'] = "Password must be at least 6 characters.";
        }

        // Validate confirm password
        if ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = "Passwords do not match.";
        }

        if (!empty($errors)) {
            $_SESSION['password_errors'] = $errors;
            $_SESSION['show_password_section'] = true;
            header("Location: " . base_url('farmer/dashboard#profile-section'));
            exit;
        }

        // Update password
        $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$newHashedPassword, $userId]);

        // On success
        $_SESSION['password_success'] = "Password updated successfully.";
        $_SESSION['show_password_section'] = true;
        header("Location: " . base_url('farmer/dashboard#profile-section'));
        exit;
    }

    // ➕ Helper method to manually clean up all orphaned categories
    public function cleanupAllOrphanedCategories()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            return 0;
        }

        // Find and delete categories that have no products
        $stmt = $this->pdo->prepare("
            DELETE FROM categories 
            WHERE categories_id NOT IN (
                SELECT DISTINCT categories_id 
                FROM products 
                WHERE categories_id IS NOT NULL
            )
        ");
        $stmt->execute();

        return $stmt->rowCount();
    }

    // ➕ Helper method to manually clean up all orphaned units
    public function cleanupAllOrphanedUnits()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            return 0;
        }

        // Find and delete units that have no products
        $stmt = $this->pdo->prepare("
            DELETE FROM units 
            WHERE unit_id NOT IN (
                SELECT DISTINCT unit_id 
                FROM products 
                WHERE unit_id IS NOT NULL
            )
        ");
        $stmt->execute();

        return $stmt->rowCount();
    }

    // Get or create unit (private helper)
    private function getOrCreateUnit($unitName)
    {
        if (empty($unitName)) return null;

        // Check if unit exists
        $stmt = $this->pdo->prepare("SELECT unit_id FROM units WHERE unit_name = ?");
        $stmt->execute([$unitName]);
        $unit = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($unit) {
            return $unit['unit_id'];
        } else {
            // Create new unit
            $stmt = $this->pdo->prepare("INSERT INTO units (unit_name) VALUES (?)");
            $stmt->execute([$unitName]);
            return $this->pdo->lastInsertId();
        }
    }

    // Clean up orphaned units (private helper)
    private function cleanupOrphanedUnits()
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM units 
            WHERE unit_id NOT IN (
                SELECT DISTINCT unit_id 
                FROM products 
                WHERE unit_id IS NOT NULL
            )
        ");
        $stmt->execute();
        return $stmt->rowCount();
    }

    public function getOrders()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            return [];
        }

        $farmerId = $_SESSION['user_id'];

        $sql = "
      SELECT 
    o.id,
    o.order_number,
    o.total_amount,
    o.order_status,
    o.payment_status,
    o.created_at,
    u.name AS customer_name,
    u.address AS customer_address,
    u.phone AS customer_phone,
    GROUP_CONCAT(CONCAT(oi.product_name, ' (', oi.quantity, ')') SEPARATOR ', ') AS products,
    SUM(oi.quantity) AS total_qty
FROM orders o
JOIN users u ON o.customer_id = u.id
JOIN order_items oi ON o.id = oi.order_id
WHERE o.farmer_id = ?
GROUP BY o.id
ORDER BY o.created_at DESC;
    ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$farmerId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderDetail()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $orderId = $_GET['id'] ?? null;
        if (!$orderId) {
            echo json_encode(['success' => false, 'message' => 'No order ID']);
            return;
        }

        $stmt = $this->pdo->prepare("
        SELECT 
            o.id,
            o.order_number,
            o.total_amount,
            o.order_status,
            u.name AS customer_name,
            u.address AS customer_address,
            u.phone AS customer_phone,
            GROUP_CONCAT(CONCAT(oi.product_name, ' (', oi.quantity, ')') SEPARATOR ', ') AS products,
            SUM(oi.quantity) AS total_qty
        FROM orders o
        JOIN users u ON o.customer_id = u.id
        JOIN order_items oi ON o.id = oi.order_id
        WHERE o.id = ? AND o.farmer_id = ?
        GROUP BY o.id
    ");
        $stmt->execute([$orderId, $_SESSION['user_id']]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            return;
        }
        echo json_encode($order);
    }

    public function updateOrderStatus()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $orderId = $_POST['order_id'] ?? null;
        $status = $_POST['status'] ?? null;

        if (!$orderId || !$status) {
            echo json_encode(['success' => false, 'message' => 'Invalid input']);
            return;
        }

        $orderId = (int)$orderId;
        $status = strtolower(trim($status)); // lowercase to match DB enum

        $allowedStatuses = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
        if (!in_array($status, $allowedStatuses)) {
            echo json_encode(['success' => false, 'message' => 'Invalid status value']);
            return;
        }

        try {
            // Make sure the order belongs to this farmer before changing it
            $check = $this->pdo->prepare("SELECT id FROM orders WHERE id = ? AND farmer_id = ?");
            $check->execute([$orderId, $_SESSION['user_id']]);
            if (!$check->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Order not found']);
                return;
            }

            $stmt = $this->pdo->prepare("UPDATE orders SET order_status = :status WHERE id = :orderId AND farmer_id = :farmerId");
            $stmt->execute([':status' => $status, ':orderId' => $orderId, ':farmerId' => $_SESSION['user_id']]);

            echo json_encode(['success' => true, 'message' => 'Order status updated.']);
        } catch (PDOException $e) {
            error_log('Order status update failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Unable to update order status']);
        }
    }

    // Lightweight endpoint used by the farmer dashboard badge poller
    public function getUnreadOrderCount()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
            echo json_encode(['total' => 0]);
            return;
        }
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders WHERE farmer_id = ? AND is_read = 0");
        $stmt->execute([$_SESSION['user_id']]);
        echo json_encode(['total' => (int)$stmt->fetchColumn()]);
    }
    //GET MONTHLY SUMMARY
    public function getMonthlySummary()
    {
        if (!isset($_SESSION['user_id'])) {
            return 0;
        }

        $farmerId = $_SESSION['user_id'];
        $currentMonth = date('Y-m');

        // Monthly Sales
        $stmt = $this->pdo->prepare("
        SELECT SUM(o.total_amount) AS total_sales
FROM orders o
JOIN users u ON o.farmer_id = u.id
       WHERE DATE_FORMAT(o.created_at, '%Y-%m') = ?
       AND o.order_status = 'delivered' AND u.id = ?;
    ");
        $stmt->execute([$currentMonth, $farmerId]);
        $sales = $stmt->fetch(PDO::FETCH_ASSOC);

        // Monthly Orders
        $stmt = $this->pdo->prepare("
        SELECT COUNT(*) AS total_orders
        FROM orders o
        JOIN users u ON o.farmer_id = u.id
        WHERE DATE_FORMAT(o.created_at, '%Y-%m') = ?
          AND u.id = ?
    ");
        $stmt->execute([$currentMonth, $farmerId]);
        $orders = $stmt->fetch(PDO::FETCH_ASSOC);

        // Total Products 
        $stmt = $this->pdo->prepare("
        SELECT COUNT(*) as total_products
        FROM products p
        JOIN users u ON p.farmer_id = u.id
        WHERE u.id = ?
    ");
        $stmt->execute([$farmerId]);
        $products = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'monthlySales'    => $sales['total_sales'] ?? 0,
            'monthlyOrders'   => $orders['total_orders'] ?? 0,
            'activeProducts'  => $products['total_products'] ?? 0,
            'monthlyVisitors' => 0 // since you don't have visitors table
        ];
    }
    //get daily sales and orders for current month
    public function getMonthlySalesData()
    {
        $pdo = $this->pdo;
        if (!isset($_SESSION['user_id'])) {
            return 0;
        }

        $farmerId = $_SESSION['user_id'];
        $currentYear = date('Y');
        $currentMonth = date('m');


        $daysInMonthCount = date('t');
        $sales = array_fill(0, $daysInMonthCount, 0);
        $orders = array_fill(0, $daysInMonthCount, 0);

        $labels = [];
        for ($i = 1; $i <= $daysInMonthCount; $i++) {
            $labels[] = "Day $i";
        }

        $stmt = $pdo->prepare("
        SELECT DAY(o.created_at) as day, COUNT(*) as order_count, SUM(total_amount) as daily_sales
        FROM orders o
        JOIN users u ON o.farmer_id = u.id
        WHERE farmer_id = ?
        AND YEAR(o.created_at) = ? AND MONTH(o.created_at) = ? AND order_status = 'delivered'
        GROUP BY DAY(o.created_at) 
    ");
        $stmt->execute([$farmerId, $currentYear, $currentMonth]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as $row) {
            $index = $row['day'] - 1; // array index starts from 0
            $sales[$index] = (int)$row['daily_sales'];
            $orders[$index] = (int)$row['order_count'];
        }

        $stmt = $pdo->prepare("
        SELECT DAY(o.created_at) as day, COUNT(*) as order_count, SUM(total_amount) as daily_sales
        FROM orders o
        JOIN users u ON o.farmer_id = u.id
        WHERE farmer_id = ?
        AND YEAR(o.created_at) = ? AND MONTH(o.created_at) = ?
        GROUP BY DAY(o.created_at) 
    ");
        $stmt->execute([$farmerId, $currentYear, $currentMonth]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($results as $row) {
            $index = $row['day'] - 1;
            $orders[$index] = (int)$row['order_count'];
        }
        return [
            'sales' => $sales,
            'orders' => $orders,
            'labels' => $labels
        ];
    }
    //BEST SELLING PRODUCTS
    public function getBestSellingProducts()
    {
        if (!isset($_SESSION['user_id'])) {
            return 0;
        }

        $farmerId = $_SESSION['user_id'];
        $stmt = $this->pdo->prepare("
            SELECT 
            p.name,
            SUM(oi.quantity) AS total_orders,
            SUM(oi.quantity * oi.price) AS total_revenue
        FROM order_items oi
        JOIN products p ON p.id = oi.product_id
        JOIN orders o ON o.id = oi.order_id
        JOIN users u ON u.id = o.farmer_id
        WHERE u.id = ?
        GROUP BY oi.product_id
        ORDER BY total_orders DESC
        LIMIT 5
        ");
        $stmt->execute([$farmerId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    //sales report and inventory report
    public function inventoryReports()
{
    require __DIR__ . '/../../vendor/autoload.php';
    
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
        header("Location: " . base_url('auth/login'));
        exit;
    }

    $farmerId = $_SESSION['user_id'];
    $pdo = Database::getInstance()->getConnection();

    // Fixed query to include unit names
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.price, p.quantity, u.unit_name
        FROM products p
        LEFT JOIN units u ON p.unit_id = u.unit_id
        WHERE p.farmer_id = ?
        ORDER BY p.id ASC
    ");
    $stmt->execute([$farmerId]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Set headers
    $sheet->setCellValue('A1', 'ID')
          ->setCellValue('B1', 'Product Name')
          ->setCellValue('C1', 'Price (MMK)')
          ->setCellValue('D1', 'Quantity')
          ->setCellValue('E1', 'Unit')
          ->setCellValue('F1', 'Status');

    // Freeze header row
    $sheet->freezePane('A2');

    // Style headers
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '0B2920'] // Your primary-deep color
        ]
    ];
    $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);

    $rowNum = 2;
    foreach ($products as $row) {
        $sheet->setCellValue('A' . $rowNum, $row['id'])
              ->setCellValue('B' . $rowNum, $row['name'])
              ->setCellValue('C' . $rowNum, number_format($row['price']) . ' MMK')
              ->setCellValue('D' . $rowNum, $row['quantity'])
              ->setCellValue('E' . $rowNum, $row['unit_name'] ?? 'N/A');

        // Determine stock status
        $status = '';
        if ($row['quantity'] == 0) {
            $status = 'OUT OF STOCK';
            $sheet->getStyle("A$rowNum:F$rowNum")->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setARGB('FFFF4D4D'); // Red
        } elseif ($row['quantity'] <= 10) {
            $status = 'LOW STOCK';
            $sheet->getStyle("A$rowNum:F$rowNum")->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setARGB('FFD9C39B'); // Light gold
        } else {
            $status = 'IN STOCK';
            $sheet->getStyle("A$rowNum:F$rowNum")->getFill()
                  ->setFillType(Fill::FILL_SOLID)
                  ->getStartColor()->setARGB('FFC6EFCE'); // Light green
        }

        $sheet->setCellValue('F' . $rowNum, $status);
        $rowNum++;
    }

    // Auto-size columns
    foreach (range('A', 'F') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Add summary at the bottom
    $totalProducts = count($products);
    $totalValue = 0;
    foreach ($products as $product) {
        $totalValue += $product['price'] * $product['quantity'];
    }
    
    $summaryRow = $rowNum + 2;
    $sheet->setCellValue('D' . $summaryRow, 'Total Products:');
    $sheet->setCellValue('E' . $summaryRow, $totalProducts);
    $sheet->setCellValue('D' . ($summaryRow + 1), 'Total Inventory Value:');
    $sheet->setCellValue('E' . ($summaryRow + 1), number_format($totalValue) . ' MMK');
    
    // Style summary
    $sheet->getStyle('D' . $summaryRow . ':E' . ($summaryRow + 1))->getFont()->setBold(true);

    // Set headers for download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="Inventory_Report_' . date('Y-m-d') . '.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}

public function salesReports()
{
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
        header("Location: " . base_url('auth/login'));
        exit;
    }

    $farmerId = $_SESSION['user_id'];
    $pdo = Database::getInstance()->getConnection();

    // Get current month and year
    $currentMonth = date('Y-m'); // This will be '2026-03' for March 2026
    $monthName = date('F Y'); // This will be 'March 2026'

    // Fixed query - now using current month
    $stmt = $pdo->prepare("
        SELECT o.id, o.order_number, o.customer_id, o.total_amount, o.created_at,
               u.name AS customer_name
        FROM orders o
        JOIN users u ON o.customer_id = u.id
        WHERE o.farmer_id = ? 
        AND DATE_FORMAT(o.created_at, '%Y-%m') = ? 
        AND o.order_status = 'delivered'
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$farmerId, $currentMonth]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    require_once __DIR__ . '/../../core/fpdf186/fpdf.php';
    $pdf = new FPDF();
    $pdf->AddPage();
    
    // Title with dynamic month
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, 'Sales Report - ' . $monthName, 0, 1, 'C');
    $pdf->Ln(5);

    // Headers
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(20, 10, 'ID', 1);
    $pdf->Cell(70, 10, 'Order Number', 1);
    $pdf->Cell(30, 10, 'Customer', 1);
    $pdf->Cell(30, 10, 'Amount', 1);
    $pdf->Cell(40, 10, 'Date', 1);
    $pdf->Ln();

    // Data
    $pdf->SetFont('Arial', '', 12);
    
    if (empty($orders)) {
        // Show message if no orders found
        $pdf->Cell(190, 10, 'No sales data found for ' . $monthName, 1, 1, 'C');
    } else {
        foreach ($orders as $order) {
            $pdf->Cell(20, 10, $order['id'], 1);
            $pdf->Cell(70, 10, $order['order_number'], 1);
            $pdf->Cell(30, 10, $order['customer_name'], 1);
            $pdf->Cell(30, 10, number_format($order['total_amount']) . ' MMK', 1);
            $pdf->Cell(40, 10, date('d-m-Y', strtotime($order['created_at'])), 1);
            $pdf->Ln();
        }
        
        // Add total at the bottom
        $totalAmount = array_sum(array_column($orders, 'total_amount'));
        $pdf->Ln(5);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->Cell(150, 10, 'Total Sales:', 0, 0, 'R');
        $pdf->Cell(40, 10, number_format($totalAmount) . ' MMK', 0, 1);
    }

    // Force browser to download with dynamic filename
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="Sales_Report_' . date('M_Y') . '.pdf"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    $pdf->Output('D', 'Sales_Report_' . date('M_Y') . '.pdf');
    exit();
}

    }


