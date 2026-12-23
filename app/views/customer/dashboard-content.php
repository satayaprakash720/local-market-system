<?php
// Get stats
$orderCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ?");
$orderCountStmt->execute([$_SESSION['user_id']]);
$orderCount = $orderCountStmt->fetchColumn();

$cartCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM cart WHERE customer_id = ?");
$cartCountStmt->execute([$_SESSION['user_id']]);
$cartCount = $cartCountStmt->fetchColumn();

$reviewCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM reviews WHERE customer_id = ?");
$reviewCountStmt->execute([$_SESSION['user_id']]);
$reviewCount = $reviewCountStmt->fetchColumn();
?>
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

    // Get cart count for sidebar
    $cartCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM cart WHERE customer_id = ?");
    $cartCountStmt->execute([$customerId]);
    $cartCount = $cartCountStmt->fetchColumn();

    // Load appropriate content based on page parameter
    switch($page) {
        case 'cart':
            // Get cart items
            $cartStmt = $this->pdo->prepare("
                SELECT c.*, p.name, p.price, p.image, p.quantity as stock,
                       u.unit_name, f.name as farmer_name
                FROM cart c
                JOIN products p ON c.product_id = p.id
                LEFT JOIN units u ON p.unit_id = u.unit_id
                JOIN users f ON p.farmer_id = f.id
                WHERE c.customer_id = ?
                ORDER BY c.created_at DESC
            ");
            $cartStmt->execute([$customerId]);
            $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);
            
            $subtotal = 0;
            foreach ($cartItems as $item) {
                $subtotal += $item['price'] * $item['quantity'];
            }
            $shipping = 2000;
            $total = $subtotal + $shipping;
            break;

        case 'orders':
            // Get orders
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
                SELECT o.*, u.name as farmer_name, u.phone as farmer_phone, u.address as farmer_address
                FROM orders o
                JOIN users u ON o.farmer_id = u.id
                WHERE o.id = ? AND o.customer_id = ?
            ");
            $orderStmt->execute([$orderId, $customerId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($order) {
                $itemsStmt = $this->pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
                $itemsStmt->execute([$orderId]);
                $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
            }
            break;

        case 'checkout':
            // Get cart items for checkout
            $cartStmt = $this->pdo->prepare("
                SELECT c.*, p.name, p.price, p.quantity as stock, p.farmer_id,
                       u.unit_name
                FROM cart c
                JOIN products p ON c.product_id = p.id
                LEFT JOIN units u ON p.unit_id = u.unit_id
                WHERE c.customer_id = ?
            ");
            $cartStmt->execute([$customerId]);
            $cartItems = $cartStmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($cartItems)) {
                header("Location: " . base_url('customer/dashboard?page=cart'));
                exit;
            }
            
            $subtotal = 0;
            foreach ($cartItems as $item) {
                $subtotal += $item['price'] * $item['quantity'];
            }
            $shipping = 2000;
            $total = $subtotal + $shipping;
            break;

        case 'profile':
            // Profile data already loaded in $customer
            break;
    }

    require_once __DIR__ . '/../views/customer/dashboard.php';
}

<div class="welcome-card" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 30px;">
    <h1 style="color: var(--primary-deep); margin-bottom: 10px;">Welcome back, <?= htmlspecialchars($customer['name']) ?>! 👋</h1>
    <p style="color: var(--text-gray);">Manage your orders and profile from your dashboard.</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <i class="fa-solid fa-box"></i>
        <h3>Total Orders</h3>
        <p><?= $orderCount ?></p>
    </div>
    <div class="stat-card">
        <i class="fa-solid fa-shopping-cart"></i>
        <h3>Cart Items</h3>
        <p><?= $cartCount ?></p>
    </div>
    <div class="stat-card">
        <i class="fa-solid fa-star"></i>
        <h3>Reviews</h3>
        <p><?= $reviewCount ?></p>
    </div>
</div>

<h2 style="margin-bottom: 20px;">Quick Actions</h2>
<div class="action-grid">
    <a href="<?= $base_url ?>/customer/dashboard?page=cart" class="action-card">
        <i class="fa-solid fa-shopping-cart"></i>
        <h4>View Cart</h4>
        <p><?= $cartCount ?> items in your cart</p>
    </a>
    <a href="<?= $base_url ?>/customer/dashboard?page=orders" class="action-card">
        <i class="fa-solid fa-clipboard-list"></i>
        <h4>My Orders</h4>
        <p>Track your <?= $orderCount ?> orders</p>
    </a>
    <a href="<?= $base_url ?>/customer/dashboard?page=profile" class="action-card">
        <i class="fa-solid fa-user"></i>
        <h4>Profile Settings</h4>
        <p>Update your information</p>
    </a>
</div>
