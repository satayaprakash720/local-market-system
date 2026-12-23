<?php
require_once __DIR__ . '/../../core/helpers.php';
require_once __DIR__ . '/../../core/Database.php';

class Customer
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /* ===================== DEFAULT METHOD ===================== */
    public function index()
    {
        header("Location: " . base_url('customer/dashboard'));
        exit;
    }

    /* ===================== LOGIN METHOD ===================== */
    public function login()
    {
        if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer') {
            header("Location: " . base_url('customer/dashboard'));
            exit;
        }
        header("Location: " . base_url('auth/login'));
        exit;
    }

    /* ===================== REGISTER METHOD ===================== */
    public function register()
    {
        header("Location: " . base_url('auth/register'));
        exit;
    }

    /* ===================== DASHBOARD ===================== */
    public function dashboard()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        $customerId = $_SESSION['user_id'];
        $page = $_GET['page'] ?? 'dashboard';

        // Get customer info
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$customerId]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        // Get cart count
        $cartCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM cart WHERE customer_id = ?");
        $cartCountStmt->execute([$customerId]);
        $cartCount = $cartCountStmt->fetchColumn();

        switch ($page) {
            case 'cart':
                // Get cart items with farmer details
                $cartStmt = $this->pdo->prepare("
                    SELECT c.*, 
                           p.id as product_id,
                           p.name, 
                           p.price, 
                           p.image, 
                           p.quantity as stock,
                           p.categories_id,
                           u.unit_name,
                           f.id as farmer_id, 
                           f.name as farmer_name
                    FROM cart c
                    JOIN products p ON c.product_id = p.id
                    LEFT JOIN units u ON p.unit_id = u.unit_id
                    JOIN users f ON p.farmer_id = f.id
                    WHERE c.customer_id = ?
                    ORDER BY f.name, c.created_at DESC
                ");
                $cartStmt->execute([$customerId]);
                $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

                // Calculate shipping
                $shippingData = $this->calculateShipping($cartItems);
                $subtotal = $shippingData['subtotal'];
                $shipping = $shippingData['shipping'];
                $total = $subtotal + $shipping;
                $farmerGroups = $shippingData['farmers'];
                break;

            case 'orders':
                // Get orders with farmer details
                $ordersStmt = $this->pdo->prepare("
                    SELECT o.*, u.name as farmer_name
                    FROM orders o
                    JOIN users u ON o.farmer_id = u.id
                    WHERE o.customer_id = ?
                    ORDER BY o.created_at DESC
                ");
                $ordersStmt->execute([$customerId]);
                $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);
                break;

            case 'orderDetails':
                $orderId = $_GET['id'] ?? 0;
                
                // Get order details
                $orderStmt = $this->pdo->prepare("
                    SELECT o.*, 
                           u.name as farmer_name, 
                           u.phone as farmer_phone, 
                           u.address as farmer_address
                    FROM orders o
                    JOIN users u ON o.farmer_id = u.id
                    WHERE o.id = ? AND o.customer_id = ?
                ");
                $orderStmt->execute([$orderId, $customerId]);
                $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

                if ($order) {
                    $itemsStmt = $this->pdo->prepare("
                        SELECT * FROM order_items WHERE order_id = ?
                    ");
                    $itemsStmt->execute([$orderId]);
                    $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    header("Location: " . base_url('customer/dashboard?page=orders'));
                    exit;
                }
                break;

            case 'checkout':
                // Get cart items for checkout
                $cartStmt = $this->pdo->prepare("
                    SELECT c.*, 
                           p.id as product_id,
                           p.name, 
                           p.price, 
                           p.quantity as stock, 
                           p.farmer_id,
                           p.categories_id,
                           u.unit_name,
                           f.name as farmer_name
                    FROM cart c
                    JOIN products p ON c.product_id = p.id
                    LEFT JOIN units u ON p.unit_id = u.unit_id
                    JOIN users f ON p.farmer_id = f.id
                    WHERE c.customer_id = ?
                ");
                $cartStmt->execute([$customerId]);
                $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($cartItems)) {
                    header("Location: " . base_url('customer/dashboard?page=cart'));
                    exit;
                }

                // Calculate shipping
                $shippingData = $this->calculateShipping($cartItems);
                $subtotal = $shippingData['subtotal'];
                $shipping = $shippingData['shipping'];
                $total = $subtotal + $shipping;
                $farmerGroups = $shippingData['farmers'];
                break;

            case 'profile':
                // Profile data already loaded
                break;
        }

        require_once __DIR__ . '/../views/customer/dashboard.php';
    }
/**
 * Calculate shipping based on business rules:
 * - Base shipping: 5000 MMK per unique farmer
 * - Extra shipping based on total quantity per farmer:
 *   1-4 items: +0 MMK
 *   5-7 items: +2000 MMK
 *   8-10 items: +3000 MMK
 *   11+ items: +3000 for first 10 + 2000 per additional 5 items
 */
private function calculateShipping($cartItems)
{
    if (empty($cartItems)) {
        return [
            'subtotal' => 0,
            'shipping' => 0,
            'total' => 0,
            'farmers' => []
        ];
    }

    // Group items by farmer
    $farmers = [];
    $subtotal = 0;

    foreach ($cartItems as $item) {
        $farmerId = $item['farmer_id'];
        
        if (!isset($farmers[$farmerId])) {
            $farmers[$farmerId] = [
                'farmer_id' => $farmerId,
                'farmer_name' => $item['farmer_name'] ?? 'Unknown Farmer',
                'items' => [],
                'total_quantity' => 0,
                'items_subtotal' => 0,
                'shipping' => 0
            ];
        }

        $itemTotal = $item['price'] * $item['quantity'];
        
        $farmers[$farmerId]['items'][] = $item;
        $farmers[$farmerId]['total_quantity'] += $item['quantity'];
        $farmers[$farmerId]['items_subtotal'] += $itemTotal;
        
        $subtotal += $itemTotal;
    }

    // Calculate shipping per farmer
    $totalShipping = 0;

    foreach ($farmers as &$farmer) {
        $quantity = $farmer['total_quantity'];
        
        // Base shipping: 5000 MMK per farmer
        $shipping = 5000;
        
        // Extra shipping based on quantity
        if ($quantity >= 5 && $quantity <= 7) {
            $shipping += 2000; // +2000 for 5-7 items
        } elseif ($quantity >= 8 && $quantity <= 10) {
            $shipping += 3000; // +3000 for 8-10 items
        } elseif ($quantity > 10) {
            // For more than 10 items: base 5000 + 3000 for first 10 + 2000 per additional 5 items
            $extraItems = $quantity - 10;
            $extraTiers = ceil($extraItems / 5);
            $shipping += 3000 + ($extraTiers * 2000);
        }
        
        $farmer['shipping'] = $shipping;
        $totalShipping += $shipping;
    }

    return [
        'subtotal' => $subtotal,
        'shipping' => $totalShipping,
        'total' => $subtotal + $totalShipping,
        'farmers' => $farmers
    ];
}
    /* ===================== GET CART COUNT ===================== */
    public function getCartCount()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            echo json_encode(['count' => 0]);
            exit;
        }

        $customerId = $_SESSION['user_id'];
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM cart WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $count = $stmt->fetchColumn();

        echo json_encode(['count' => (int)$count]);
        exit;
    }

    /* ===================== ADD TO CART ===================== */
    public function addToCart()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Please login as customer']);
            exit;
        }

        $customerId = $_SESSION['user_id'];
        $productId = (int)($_POST['product_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 1);

        if ($productId <= 0 || $quantity <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
            exit;
        }

        // Check if product exists and has stock
        $productStmt = $this->pdo->prepare("SELECT * FROM products WHERE id = ?");
        $productStmt->execute([$productId]);
        $product = $productStmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }

        if ($product['quantity'] < $quantity) {
            echo json_encode(['success' => false, 'message' => 'Not enough stock available']);
            exit;
        }

        // Check if product already in cart
        $checkStmt = $this->pdo->prepare("SELECT * FROM cart WHERE customer_id = ? AND product_id = ?");
        $checkStmt->execute([$customerId, $productId]);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            // Update quantity
            $newQuantity = $existing['quantity'] + $quantity;
            if ($newQuantity > $product['quantity']) {
                echo json_encode(['success' => false, 'message' => 'Cannot add more than available stock']);
                exit;
            }

            $updateStmt = $this->pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $updateStmt->execute([$newQuantity, $existing['id']]);
        } else {
            // Insert new cart item
            $insertStmt = $this->pdo->prepare("INSERT INTO cart (customer_id, product_id, quantity) VALUES (?, ?, ?)");
            $insertStmt->execute([$customerId, $productId, $quantity]);
        }

        // Get updated cart count
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM cart WHERE customer_id = ?");
        $countStmt->execute([$customerId]);
        $cartCount = $countStmt->fetchColumn();

        echo json_encode([
            'success' => true,
            'message' => 'Product added to cart',
            'cart_count' => (int)$cartCount
        ]);
        exit;
    }

    /* ===================== VIEW CART ===================== */
    public function cart()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        header("Location: " . base_url('customer/dashboard?page=cart'));
        exit;
    }

    /* ===================== UPDATE CART QUANTITY ===================== */
    public function updateCart()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false]);
            exit;
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            echo json_encode(['success' => false]);
            exit;
        }

        $customerId = $_SESSION['user_id'];
        $cartId = (int)($_POST['cart_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 1);

        if ($cartId <= 0 || $quantity <= 0) {
            echo json_encode(['success' => false]);
            exit;
        }

        // Check stock
        $stockStmt = $this->pdo->prepare("
            SELECT p.quantity as stock
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.id = ? AND c.customer_id = ?
        ");
        $stockStmt->execute([$cartId, $customerId]);
        $stock = $stockStmt->fetchColumn();

        if ($stock === false || $quantity > $stock) {
            echo json_encode(['success' => false, 'message' => 'Not enough stock']);
            exit;
        }

        $updateStmt = $this->pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND customer_id = ?");
        $updateStmt->execute([$quantity, $cartId, $customerId]);

        echo json_encode(['success' => true]);
        exit;
    }

    /* ===================== REMOVE FROM CART ===================== */
    public function removeFromCart()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false]);
            exit;
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            echo json_encode(['success' => false]);
            exit;
        }

        $customerId = $_SESSION['user_id'];
        $cartId = (int)($_POST['cart_id'] ?? 0);

        if ($cartId <= 0) {
            echo json_encode(['success' => false]);
            exit;
        }

        $deleteStmt = $this->pdo->prepare("DELETE FROM cart WHERE id = ? AND customer_id = ?");
        $deleteStmt->execute([$cartId, $customerId]);

        echo json_encode(['success' => true]);
        exit;
    }

    /* ===================== CHECKOUT PAGE ===================== */
    public function checkout()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        header("Location: " . base_url('customer/dashboard?page=checkout'));
        exit;
    }

    /* ===================== PLACE ORDER ===================== */
   public function placeOrder()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: " . base_url('customer/cart'));
        exit;
    }

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
        header("Location: " . base_url('auth/login'));
        exit;
    }

    $customerId = $_SESSION['user_id'];
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $paymentMethod = $_POST['payment_method'] ?? 'cod';
    if (!in_array($paymentMethod, ['kbz', 'wave', 'cod'], true)) {
        $paymentMethod = 'cod';
    }
    $notes = trim($_POST['notes'] ?? '');

    if (empty($address) || empty($phone)) {
        $_SESSION['error'] = "Address and phone are required";
        header("Location: " . base_url('customer/checkout'));
        exit;
    }

    // Get cart items
    $cartStmt = $this->pdo->prepare("
        SELECT c.*, 
               p.id as product_id,
               p.name, 
               p.price, 
               p.farmer_id, 
               p.quantity as stock, 
               p.categories_id,
               u.unit_name,
               f.name as farmer_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        LEFT JOIN units u ON p.unit_id = u.unit_id
        JOIN users f ON p.farmer_id = f.id
        WHERE c.customer_id = ?
    ");
    $cartStmt->execute([$customerId]);
    $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cartItems)) {
        header("Location: " . base_url('customer/cart'));
        exit;
    }

    // Validate stock
    foreach ($cartItems as $item) {
        if ($item['quantity'] > $item['stock']) {
            $_SESSION['error'] = "Not enough stock for {$item['name']}. Available: {$item['stock']}";
            header("Location: " . base_url('customer/checkout'));
            exit;
        }
    }

    // Group by farmer
    $farmerOrders = [];
    foreach ($cartItems as $item) {
        $farmerId = $item['farmer_id'];
        if (!isset($farmerOrders[$farmerId])) {
            $farmerOrders[$farmerId] = [
                'farmer_id' => $farmerId,
                'farmer_name' => $item['farmer_name'],
                'items' => [],
                'total_quantity' => 0,
                'subtotal' => 0
            ];
        }
        $farmerOrders[$farmerId]['items'][] = $item;
        $farmerOrders[$farmerId]['total_quantity'] += $item['quantity'];
        $farmerOrders[$farmerId]['subtotal'] += $item['price'] * $item['quantity'];
    }

    $this->pdo->beginTransaction();

    try {
        foreach ($farmerOrders as $farmer) {
            // Calculate shipping for this farmer - MATCH calculateShipping() EXACTLY
            $quantity = $farmer['total_quantity'];
            
            // Base shipping: 5000 MMK per farmer
            $shipping = 5000;
            
            // Extra shipping based on quantity
            if ($quantity >= 5 && $quantity <= 7) {
                $shipping += 2000; // +2000 for 5-7 items
            } elseif ($quantity >= 8 && $quantity <= 10) {
                $shipping += 3000; // +3000 for 8-10 items
            } elseif ($quantity > 10) {
                // For more than 10 items: base 5000 + 3000 for first 10 + 2000 per additional 5 items
                $extraItems = $quantity - 10;
                $extraTiers = ceil($extraItems / 5);
                $shipping += 3000 + ($extraTiers * 2000);
            }

            $totalWithShipping = $farmer['subtotal'] + $shipping;
            // Cryptographically random suffix: avoids order_number collisions on the unique index.
            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));

            // Insert order
            $orderStmt = $this->pdo->prepare("
                INSERT INTO orders 
                (order_number, customer_id, farmer_id, total_amount, shipping_address, 
                 phone, payment_method, notes, shipping_amount, order_status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $orderStmt->execute([
                $orderNumber,
                $customerId,
                $farmer['farmer_id'],
                $totalWithShipping,
                $address,
                $phone,
                $paymentMethod,
                $notes,
                $shipping
            ]);

            $orderId = $this->pdo->lastInsertId();

            // Insert order items
            foreach ($farmer['items'] as $item) {
                $itemStmt = $this->pdo->prepare("
                    INSERT INTO order_items 
                    (order_id, product_id, product_name, quantity, price, unit, subtotal)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $itemStmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['name'],
                    $item['quantity'],
                    $item['price'],
                    $item['unit_name'] ?? 'unit',
                    $item['price'] * $item['quantity']
                ]);

                // Update stock (conditional update guards against overselling under concurrency)
                $updateStmt = $this->pdo->prepare("
                    UPDATE products SET quantity = quantity - ? WHERE id = ? AND quantity >= ?
                ");
                $updateStmt->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
                if ($updateStmt->rowCount() !== 1) {
                    throw new RuntimeException("Not enough stock for {$item['name']}");
                }
            }
        }

        // Clear cart
        $clearStmt = $this->pdo->prepare("DELETE FROM cart WHERE customer_id = ?");
        $clearStmt->execute([$customerId]);

        $this->pdo->commit();

        $_SESSION['success'] = "Order placed successfully!";
        header("Location: " . base_url('customer/dashboard?page=orders'));
        exit;
        
    } catch (Exception $e) {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        error_log("Order failed: " . $e->getMessage());
        $_SESSION['error'] = ($e instanceof RuntimeException)
            ? $e->getMessage() . ". Please review your cart and try again."
            : "Failed to place order. Please try again.";
        header("Location: " . base_url('customer/checkout'));
        exit;
    }
}
    /* ===================== ORDERS LIST ===================== */
    public function orders()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        header("Location: " . base_url('customer/dashboard?page=orders'));
        exit;
    }

    /* ===================== ORDER DETAILS ===================== */
    public function orderDetails($orderId)
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            header("Location: " . base_url('auth/login'));
            exit;
        }

        header("Location: " . base_url('customer/dashboard?page=orderDetails&id=' . $orderId));
        exit;
    }

    /* ===================== SUBMIT REVIEW ===================== */
    public function submitReview()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Please login as customer']);
            exit;
        }

        $customerId = $_SESSION['user_id'];
        $productId = (int)($_POST['product_id'] ?? 0);
        $farmerId = (int)($_POST['farmer_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');

        if ($productId <= 0 || $farmerId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid product or farmer ID']);
            exit;
        }

        if ($rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'message' => 'Please select a rating between 1 and 5 stars']);
            exit;
        }

        if (empty($comment)) {
            echo json_encode(['success' => false, 'message' => 'Please write a comment']);
            exit;
        }

        // Check if product exists
        $productCheck = $this->pdo->prepare("SELECT id, farmer_id FROM products WHERE id = ?");
        $productCheck->execute([$productId]);
        $product = $productCheck->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }

        // Verify farmer ID matches
        if ($product['farmer_id'] != $farmerId) {
            echo json_encode(['success' => false, 'message' => 'Farmer ID mismatch']);
            exit;
        }

        // Check if already reviewed
        $reviewStmt = $this->pdo->prepare("SELECT id FROM reviews WHERE product_id = ? AND customer_id = ?");
        $reviewStmt->execute([$productId, $customerId]);

        if ($reviewStmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'You have already reviewed this product']);
            exit;
        }

        try {
            $insertStmt = $this->pdo->prepare("
                INSERT INTO reviews (product_id, customer_id, farmer_id, rating, comment, status, created_at)
                VALUES (?, ?, ?, ?, ?, 'approved', NOW())
            ");
            $insertStmt->execute([$productId, $customerId, $farmerId, $rating, $comment]);

            // Update farmer's average rating
            $avgStmt = $this->pdo->prepare("
                UPDATE users SET rating = (
                    SELECT AVG(rating) FROM reviews WHERE farmer_id = ? AND status = 'approved'
                ) WHERE id = ?
            ");
            $avgStmt->execute([$farmerId, $farmerId]);

            echo json_encode(['success' => true, 'message' => 'Thank you for your review!']);
            exit;
        } catch (PDOException $e) {
            error_log("Review error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Database error occurred']);
            exit;
        }
    }

    /* ===================== UPDATE PROFILE ===================== */
    public function updateProfile()
    {
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
            exit;
        }

        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'customer') {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            exit;
        }

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Name is required']);
            exit;
        }

        try {
            $stmt = $this->pdo->prepare("
                UPDATE users 
                SET name = ?, phone = ?, address = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $name,
                $phone,
                $address,
                $_SESSION['user_id']
            ]);

            echo json_encode(['success' => true]);
            exit;
        } catch (Exception $e) {
            error_log("Customer profile update failed: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Unable to update profile. Please try again.']);
            exit;
        }
    }

    /* ===================== LOGOUT ===================== */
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
        header("Location: " . base_url('marketplace'));
        exit;
    }
}