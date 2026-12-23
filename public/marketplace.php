<?php
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Database.php';

// Start session if not started
harden_session_cookie();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// ADD THIS BLOCK - Restrict admin access to marketplace
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header('Location: ' . base_url('admin/dashboard'));
    exit();
}
$pdo = Database::getInstance()->getConnection();

$user = null;

if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT name, email, phone FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}


// Define base URL for consistent linking (works on any domain / sub-folder)
$base_url = BASE_URL;

// Get filter parameters
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

// Build the query
$query = "
    SELECT 
        p.*,
        c.categories_name,
        u.unit_name,
        us.name as farmer_name,
        us.id as farmer_id,
        us.profile_image as farmer_image,
        us.rating as farmer_rating,
        us.address as farmer_address,
        (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND status = 'approved') as avg_rating,
        (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND status = 'approved') as review_count
    FROM products p
    LEFT JOIN categories c ON p.categories_id = c.categories_id
    LEFT JOIN units u ON p.unit_id = u.unit_id
    LEFT JOIN users us ON p.farmer_id = us.id
    WHERE us.id IS NOT NULL AND us.role = 'farmer' AND us.is_active = 1 AND us.is_approve = 1
";

$params = [];

// Add category filter
if ($categoryId) {
    $query .= " AND p.categories_id = ?";
    $params[] = $categoryId;
}

// Add search filter
if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR c.categories_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Add sorting
switch ($sort) {
    case 'price_low':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'oldest':
        $query .= " ORDER BY p.created_at ASC";
        break;
    case 'newest':
    default:
        $query .= " ORDER BY p.created_at DESC";
        break;
}

// Get all products
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all categories for filter
$catStmt = $pdo->query("SELECT * FROM categories ORDER BY categories_name");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// Get featured farmers (top rated)
$farmerStmt = $pdo->prepare("
    SELECT id, name, profile_image, rating, address,
           (SELECT COUNT(*) FROM products WHERE farmer_id = users.id) as product_count
    FROM users 
    WHERE role = 'farmer' AND is_active = 1 AND is_approve = 1
    ORDER BY rating DESC 
    LIMIT 4
");
$farmerStmt->execute();
$featuredFarmers = $farmerStmt->fetchAll(PDO::FETCH_ASSOC);

// Get single farmer details if ID is provided
$farmerProfile = null;
$farmerProducts = [];
$farmerReviews = [];
if (isset($_GET['farmer_id'])) {
    $farmerId = (int)$_GET['farmer_id'];

    // Get farmer details (only active, approved farmers are shown publicly)
    $farmerStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'farmer' AND is_active = 1 AND is_approve = 1");
    $farmerStmt->execute([$farmerId]);
    $farmerProfile = $farmerStmt->fetch(PDO::FETCH_ASSOC);

    if ($farmerProfile) {
        // Get farmer's products with reviews
        $productStmt = $pdo->prepare("
            SELECT p.*, c.categories_name, u.unit_name,
                   (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND status = 'approved') as avg_rating,
                   (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND status = 'approved') as review_count
            FROM products p
            LEFT JOIN categories c ON p.categories_id = c.categories_id
            LEFT JOIN units u ON p.unit_id = u.unit_id
            WHERE p.farmer_id = ?
            ORDER BY p.created_at DESC
        ");
        $productStmt->execute([$farmerId]);
        $farmerProducts = $productStmt->fetchAll(PDO::FETCH_ASSOC);

        // Get farmer's reviews
        $reviewStmt = $pdo->prepare("
            SELECT r.*, u.name as customer_name, u.profile_image 
            FROM reviews r
            JOIN users u ON r.customer_id = u.id
            WHERE r.farmer_id = ? AND r.status = 'approved'
            ORDER BY r.created_at DESC
        ");
        $reviewStmt->execute([$farmerId]);
        $farmerReviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Get cart count for logged in customer
$cartCount = 0;
if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer') {
    $cartStmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE customer_id = ?");
    $cartStmt->execute([$_SESSION['user_id']]);
    $cartCount = $cartStmt->fetchColumn();
}

// Page title
$pageTitle = "AgriLink | Myanmar Agriculture";

// Get current user info if logged in
$currentUser = null;
if (isset($_SESSION['user_id'])) {
    $userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $userStmt->execute([$_SESSION['user_id']]);
    $currentUser = $userStmt->fetch(PDO::FETCH_ASSOC);
}
$messageSent = false;
$errorMsg = '';
$userId = $_SESSION['user_id'] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);

    if (!$userId) {
        $errorMsg = "Please login to send a message.";
    } elseif (!$message) {
        $errorMsg = "Message cannot be empty.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO contact_us (user_id, message, created_at) VALUES (?, ?, NOW())");
        $saved = $stmt->execute([$userId, $message]);

        if ($saved) {
            $messageSent = true;
            $_POST['message'] = '';
        } else {
            $errorMsg = "Failed to save message. Try again.";
            error_log(print_r($stmt->errorInfo(), true));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= $pageTitle ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;1,400;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* Add this to your existing CSS */
html {
    scroll-behavior: auto !important; /* Override smooth scroll for marketplace */
}

.marketplace-view {
    scroll-margin-top: 0;
}

/* Prevent any automatic focus scrolling */
:focus {
    outline: none;
}
        :root {
            --primary-deep: #0B2920;
            --gold-harvest: #D4A373;
            --soft-white: #FCFDFB;
            --text-gray: #5E6D68;
            --star-color: #FFB800;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--soft-white);
            color: var(--primary-deep);
            overflow-x: hidden;
        }

        /* --- NAVIGATION --- */
        .navbar {
            height: 90px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 6%;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 2000;
            border-bottom: 1px solid rgba(0, 0, 0, 0.03);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .brand {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            color: var(--primary-deep);
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            display: flex;
            align-items: center;
           
        }

      .brand i {
    display: flex;
    color: var(--gold-harvest);
    font-size: 1.8rem;
    margin-right: 10px; /* Adjust this value to increase the gap */
}

        .brand span {
            color: var(--gold-harvest);
        }

        .nav-menu {
            display: flex;
            gap: 30px;
            align-items: center;
        }

        .nav-menu a {
            text-decoration: none;
            color: var(--primary-deep);
            font-weight: 500;
            font-size: 0.95rem;
            cursor: pointer;
            transition: 0.3s;
            padding: 8px 0;
            position: relative;
        }

        .nav-menu a:hover {
            color: var(--gold-harvest);
        }

        .nav-menu a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gold-harvest);
            transition: 0.3s;
        }

        .nav-menu a:hover::after {
            width: 100%;
        }

        .user-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--primary-deep);
            color: white;
            padding: 8px 20px;
            border-radius: 50px;
            text-decoration: none;
            transition: 0.3s;
            position: relative;
        }

        .user-pill:hover {
            background: var(--gold-harvest);
            transform: scale(1.05);
        }

        .user-pill img {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }

        .cart-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--gold-harvest);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Mobile Menu */
        .mobile-menu-toggle {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--primary-deep);
        }
        /* --- PREMIUM CINEMATIC HERO - CLEAN VERSION --- */
.hero {
    height: 80vh;
    margin-top: 90px;
    position: relative;
    display: flex;
    align-items: center;
    padding: 0 6%;
    color: white;
    background: url('<?= $base_url ?>/image/hero4.png') center/cover;
    background-attachment: fixed; /* Subtle parallax */
}

/* Single, clean gradient overlay - this is key for premium look */
.hero::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(
        to right,
        rgba(11, 41, 32, 0.9) 0%,
        rgba(11, 41, 32, 0.4) 50%,
        rgba(11, 41, 32, 0.2) 100%
    );
    z-index: 1;
}

/* Content stays above overlay */
.hero .hero-text {
    position: relative;
    z-index: 2;
    max-width: 650px;
}

/* Clean typography */
.hero-text span {
    font-size: 1rem;
    letter-spacing: 6px;
    text-transform: uppercase;
    display: block;
    margin-bottom: 15px;
    color: var(--gold-harvest);
    font-weight: 300;
}

.hero-text h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(3rem, 5vw, 4.5rem);
    line-height: 1.1;
    margin-bottom: 20px;
    font-weight: 700;
}

.hero-text h1 i {
    color: var(--gold-harvest);
    font-style: italic;
}

.hero-text p {
    font-size: 1.1rem;
    max-width: 550px;
    line-height: 1.6;
    opacity: 0.9;
    font-weight: 300;
}

/* Remove all animations, extra layers, and effects */
/* No zoom, no light sweep, no grain, no vignette */
/* Just clean, minimal, premium */

/* Mobile */
@media (max-width: 768px) {
    .hero {
        height: 60vh;
        background-attachment: scroll;
    }
    
    .hero::before {
        background: linear-gradient(to right, rgba(11, 41, 32, 0.9), rgba(11, 41, 32, 0.7));
    }
    
    .hero-text h1 {
        font-size: 2.5rem;
    }
}

@media (max-width: 480px) {
    .hero {
        height: 50vh;
    }
    
    .hero-text h1 {
        font-size: 2rem;
    }
    
    .hero-text span {
        letter-spacing: 3px;
    }
}


        /* --- HERO HEADER --- */
   .hero {
    height: 65vh;
    margin-top: 90px;
    position: relative;
    display: flex;
    align-items: center;
    padding: 0 6%;
    background: linear-gradient(to right, rgba(11, 41, 32, 0.85), rgba(11, 41, 32, 0.4)),
        url('<?= $base_url ?>/image/hero4.png') center/cover;
    color: white;
}

        .hero-text h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.5rem, 6vw, 4rem);
            line-height: 1.1;
            margin-bottom: 20px;
        }

        .hero-text i {
            color: var(--gold-harvest);
            font-style: italic;
        }

        /* --- SEARCH & FILTERS --- */
        .search-filter-section {
            padding: 40px 6%;
            background: white;
            border-bottom: 1px solid #eee;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
        }

        .search-box {
            position: relative;
            max-width: 600px;
            margin-bottom: 25px;
        }

        .search-box i {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-gray);
            font-size: 1.1rem;
        }

        .search-box input {
            width: 100%;
            padding: 18px 18px 18px 55px;
            border-radius: 50px;
            border: 1px solid #eee;
            font-size: 1rem;
            outline: none;
            transition: 0.3s;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        }

        .search-box input:focus {
            border-color: var(--gold-harvest);
            box-shadow: 0 5px 20px rgba(212, 163, 115, 0.1);
        }

        .filter-scroll {
            display: flex;
            gap: 12px;
            overflow-x: auto;
            padding-bottom: 8px;
            scrollbar-width: thin;
            scrollbar-color: var(--gold-harvest) #f0f0f0;
        }

        .filter-scroll::-webkit-scrollbar {
            height: 5px;
        }

        .filter-scroll::-webkit-scrollbar-thumb {
            background: var(--gold-harvest);
            border-radius: 10px;
        }

        .cat-btn {
            padding: 12px 28px;
            border-radius: 50px;
            border: 1px solid #eee;
            background: white;
            cursor: pointer;
            white-space: nowrap;
            transition: 0.3s;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--text-gray);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.02);
            text-decoration: none;
            display: inline-block;
        }

        .cat-btn.active,
        .cat-btn:hover {
            background: var(--primary-deep);
            color: white;
            border-color: var(--primary-deep);
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(11, 41, 32, 0.1);
        }

        /* --- VIEW CONTAINERS --- */
        .view-container {
            display: none;
            padding: 40px 6%;
            animation: fadeIn 0.4s ease;
            margin-top: 90px;
            min-height: 60vh;
        }

        .active-view {
            display: block;
        }

        /* Special spacing for marketplace because it has the hero above it */
        #marketplace-view {
            margin-top: 0;
        }

        /* --- PRODUCT GRID & CARDS --- */
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            margin-bottom: 30px;
            position: relative;
            display: inline-block;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--gold-harvest);
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            border: 1px solid #f0f0f0;
            transition: 0.3s;
            position: relative;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
        }

        .card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
            border-color: var(--gold-harvest);
        }

        .card-img {
            width: 100%;
            height: 220px;
            border-radius: 15px;
            object-fit: cover;
            transition: 0.5s;
        }

        .card:hover .card-img {
            transform: scale(1.02);
        }

        .farmer-link {
            color: var(--gold-harvest);
            font-weight: 600;
            text-decoration: underline;
            cursor: pointer;
            font-size: 0.85rem;
            display: inline-block;
            margin-bottom: 12px;
            transition: 0.3s;
        }

        .farmer-link:hover {
            color: var(--primary-deep);
        }

        .stock-badge {
            position: absolute;
            top: 30px;
            right: 30px;
            background: var(--primary-deep);
            color: white;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 1;
        }

        .stock-badge.low {
            background: #e67e22;
        }

        .stock-badge.out {
            background: #e74c3c;
        }

        .product-rating {
            margin-top: 10px;
            font-size: 0.8rem;
            color: var(--star-color);
        }

        .product-rating span {
            color: var(--text-gray);
            margin-left: 5px;
        }

        /* --- FARMER PROFILE COMPONENTS --- */
        .profile-header {
            background: white;
            padding: 40px;
            border-radius: 20px;
            border: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
        }

        .avatar-lg {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 3px solid var(--gold-harvest);
            object-fit: cover;
        }

        .review-box {
            background: #f9f9f9;
            padding: 25px;
            border-radius: 15px;
            margin-top: 20px;
            border: 1px solid #f0f0f0;
        }

        /* --- INTERACTIVE STAR RATING --- */
        .star-input-wrapper {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
        }

        .star-input-wrapper i {
            font-size: 1.8rem;
            color: #ddd;
            cursor: pointer;
            transition: 0.2s;
        }

        .star-input-wrapper i.active-star {
            color: var(--star-color);
            transform: scale(1.1);
        }

        .star-input-wrapper i:hover {
            transform: scale(1.2);
        }

        .rating-display {
            color: var(--star-color);
            margin: 5px 0;
        }

        .rating-display i {
            margin-right: 2px;
        }

        /* --- BUTTONS --- */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: white;
            border: 1px solid #ddd;
            padding: 12px 25px;
            border-radius: 50px;
            color: var(--primary-deep);
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.3s;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02);
        }

        .btn-back:hover {
            background: #f5f5f5;
            border-color: var(--primary-deep);
            transform: translateX(-5px);
        }

        .btn-submit {
            background: var(--gold-harvest);
            color: white;
            border: none;
            padding: 14px 35px;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            font-size: 1rem;
            box-shadow: 0 5px 15px rgba(212, 163, 115, 0.3);
        }

        .btn-submit:hover {
            background: #c29263;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(212, 163, 115, 0.4);
        }

        .btn-add {
            background: var(--primary-deep);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-add:hover {
            background: var(--gold-harvest);
            transform: scale(1.05);
        }

        .btn-add:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .btn-cart {
            background: var(--gold-harvest);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            text-decoration: none;
        }

        .btn-cart:hover {
            background: var(--primary-deep);
            transform: translateY(-2px);
        }

        /* --- FOOTER --- */
        footer {
            background: var(--primary-deep);
            color: white;
            padding: 80px 6% 40px;
            border-radius: 60px 60px 0 0;
            margin-top: 50px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 50px;
            margin-bottom: 50px;
        }

        .footer-section h3 {
            font-family: 'Playfair Display', serif;
            margin-bottom: 25px;
            color: var(--gold-harvest);
        }

        .footer-section p,
        .footer-section a {
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.8;
            text-decoration: none;
            transition: 0.3s;
            display: block;
            margin-bottom: 10px;
        }

        .footer-section a:hover {
            color: var(--gold-harvest);
            transform: translateX(5px);
        }

        .social-links {
            display: flex;
            gap: 20px;
            margin-top: 20px;
        }

        .social-links a {
            color: white;
            font-size: 1.5rem;
            opacity: 0.7;
            transition: 0.3s;
        }

        .social-links a:hover {
            opacity: 1;
            color: var(--gold-harvest);
            transform: translateY(-3px);
        }

        /* --- NO PRODUCTS --- */
        .no-products {
            text-align: center;
            padding: 60px;
            color: var(--text-gray);
            background: white;
            border-radius: 20px;
            border: 1px dashed #ddd;
        }

        .no-products i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* --- RESPONSIVE DESIGN --- */
        @media (max-width: 1024px) {
            .navbar {
                padding: 0 4%;
            }

            .nav-menu {
                gap: 20px;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
            }
        }

        @media (max-width: 768px) {
            .navbar {
                height: auto;
                padding: 15px 4%;
                flex-wrap: wrap;
            }

            .mobile-menu-toggle {
                display: block;
                order: 1;
            }

            .brand {
                order: 2;
            }

            .user-pill {
                order: 3;
            }

            .nav-menu {
                display: none;
                width: 100%;
                order: 4;
                flex-direction: column;
                padding: 20px 0;
                gap: 15px;
                background: white;
                border-radius: 10px;
                margin-top: 10px;
            }

            .nav-menu.show {
                display: flex;
            }

            .nav-menu a {
                width: 100%;
                text-align: center;
                padding: 10px;
            }

            .nav-menu a::after {
                display: none;
            }

            .hero {
                height: 50vh;
            }

            .hero-text h1 {
                font-size: 2rem;
            }

            .grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }

            .profile-header {
                padding: 25px;
            }

            .avatar-lg {
                width: 80px;
                height: 80px;
            }
        }

        @media (max-width: 480px) {
            .navbar {
                padding: 10px 4%;
            }

            .brand {
                font-size: 1.3rem;
            }

            .brand i {
                font-size: 1.5rem;
            }

            .user-pill span {
                display: none;
            }

            .user-pill {
                padding: 8px;
            }

            .hero {
                height: 40vh;
            }

            .hero-text h1 {
                font-size: 1.6rem;
            }

            .hero-text p {
                font-size: 0.9rem;
            }

            .search-box input {
                padding: 15px 15px 15px 45px;
            }

            .cat-btn {
                padding: 8px 18px;
                font-size: 0.8rem;
            }

            .grid {
                grid-template-columns: 1fr;
            }

            .card-img {
                height: 180px;
            }

            .footer-grid {
                gap: 30px;
            }
        }
        /* Add to your existing CSS */
.search-box input {
    /* Keep existing styles */
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
}

/* Ensure input doesn't lose focus styling */
.search-box input:focus {
    border-color: var(--gold-harvest);
    box-shadow: 0 5px 20px rgba(212, 163, 115, 0.1);
    outline: none;
}
/* Fix SweetAlert2 positioning */
.swal2-container {
    z-index: 9999 !important;
}

.swal2-popup {
    margin-top: 60px; /* Adjust based on your navbar height */
    z-index: 10000 !important;
}

/* For toast notifications */
.swal2-toast {
    margin-top: 90px !important; /* Push toast below navbar */
    z-index: 10001 !important;
}

/* Position toast at top center instead of top-end */
.swal2-toast.swal2-top-end {
    top: 90px !important;
    right: 20px !important;
    transform: none !important;
}

/* Ensure the backdrop covers properly */
.swal2-container.swal2-backdrop-show,
.swal2-container.swal2-noanimation {
   
    z-index: 9998 !important;
}
/* Add to your existing CSS - replace the card-related styles */

/* Product Grid */
.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
    margin-top: 30px;
}

/* Product Card */
.card {
    background: white;
    border-radius: 20px;
    padding: 20px;
    border: 1px solid #f0f0f0;
    transition: all 0.3s ease;
    position: relative;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
    display: flex;
    flex-direction: column;
    height: 100%;
}

.card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
    border-color: var(--gold-harvest);
}

/* Farmer Link */
.farmer-link {
    color: var(--gold-harvest);
    font-weight: 600;
    text-decoration: underline;
    cursor: pointer;
    font-size: 0.85rem;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-bottom: 12px;
    transition: 0.3s;
    background: transparent;
    padding: 4px 0;
}

.farmer-link i {
    font-size: 0.8rem;
}

.farmer-link:hover {
    color: var(--primary-deep);
}

/* Image Container */
.image-container {
    position: relative;
    width: 100%;
    height: 200px;
    border-radius: 15px;
    overflow: hidden;
    margin-bottom: 15px;
    background: #f5f5f5;
}

.card-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.card:hover .card-img {
    transform: scale(1.05);
}

/* Stock Badge */
.stock-badge {
    position: absolute;
    top: 30px;
    right: 30px;
    padding: 6px 15px;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
    z-index: 10;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: white;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}

.stock-badge i {
    font-size: 0.8rem;
}

.stock-badge:not(.out):not(.low) {
    background: #27ae60;
}

.stock-badge.low {
    background: #e67e22;
}

.stock-badge.out {
    background: #e74c3c;
}

/* Product Title */
.card h3 {
    margin: 10px 0 5px;
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem;
    color: var(--primary-deep);
    line-height: 1.3;
}

/* Category Text */
.card p {
    color: var(--text-gray);
    font-size: 0.85rem;
    margin-bottom: 10px;
}

/* Rating */
.product-rating {
    margin: 10px 0;
    font-size: 0.8rem;
    color: var(--star-color);
    display: flex;
    align-items: center;
    gap: 5px;
}

.product-rating i {
    margin-right: 2px;
}

.product-rating span {
    color: var(--text-gray);
    margin-left: 5px;
}

/* Price Section */
.price-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 15px 0 10px;
}

.price {
    font-weight: 700;
    font-size: 1.3rem;
    color: var(--gold-harvest);
}

.unit {
    font-size: 0.8rem;
    color: var(--text-gray);
}

/* Add to Cart Button */
.btn-add {
    background: var(--primary-deep);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.btn-add:hover:not(:disabled) {
    background: var(--gold-harvest);
    transform: scale(1.05);
}

.btn-add:disabled {
    background: #ccc;
    cursor: not-allowed;
    opacity: 0.7;
}

.btn-add i {
    font-size: 1rem;
}

/* Units Available */
.units-available {
    margin-top: 8px;
    font-size: 0.75rem;
    color: var(--text-gray);
    display: flex;
    align-items: center;
    gap: 5px;
}

.units-available i {
    color: var(--gold-harvest);
}

/* Farmer Rating */
.farmer-rating {
    margin-top: 10px;
    font-size: 0.8rem;
    color: var(--star-color);
    display: flex;
    align-items: center;
    gap: 5px;
    padding-top: 10px;
    border-top: 1px dashed #eee;
}

/* Out of Stock Styles */
.card.out-of-stock {
    opacity: 0.9;
    background: #fafafa;
}

.out-of-stock-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 1rem;
    backdrop-filter: blur(3px);
}

.out-of-stock-overlay i {
    font-size: 2.5rem;
    margin-bottom: 10px;
    color: #ff6b6b;
}

/* Responsive Design */
@media (max-width: 768px) {
    .grid {
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 15px;
    }
    
    .card {
        padding: 15px;
    }
    
    .image-container {
        height: 160px;
    }
    
    .stock-badge {
        top: 20px;
        right: 20px;
        padding: 4px 12px;
        font-size: 0.7rem;
    }
    
    .price {
        font-size: 1.1rem;
    }
    
    .btn-add {
        padding: 8px 15px;
        font-size: 0.8rem;
    }
}

@media (max-width: 480px) {
    .grid {
        grid-template-columns: 1fr;
    }
    
    .image-container {
        height: 180px;
    }
}


/* --- PRODUCT CARDS - UNIFIED STYLES --- */

/* Product Grid */
.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
    margin-top: 30px;
}

/* Product Card */
.card {
    background: white;
    border-radius: 20px;
    padding: 20px;
    border: 1px solid #f0f0f0;
    transition: all 0.3s ease;
    position: relative;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.02);
    display: flex;
    flex-direction: column;
    height: 100%;
}

.card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
    border-color: var(--gold-harvest);
}

/* Farmer Link */
.farmer-link {
    color: var(--gold-harvest);
    font-weight: 600;
    text-decoration: underline;
    cursor: pointer;
    font-size: 0.85rem;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-bottom: 12px;
    transition: 0.3s;
    background: transparent;
    padding: 4px 0;
    border: none;
}

.farmer-link i {
    font-size: 0.8rem;
}

.farmer-link:hover {
    color: var(--primary-deep);
}

/* Image Container */
.image-container {
    position: relative;
    width: 100%;
    height: 200px;
    border-radius: 15px;
    overflow: hidden;
    margin-bottom: 15px;
    background: #f5f5f5;
}

.card-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.card:hover .card-img {
    transform: scale(1.05);
}

/* Out of Stock Image */
.card-img.out-of-stock-img {
    filter: grayscale(100%);
    opacity: 0.7;
}

.out-of-stock-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 1rem;
    backdrop-filter: blur(3px);
    z-index: 5;
}

.out-of-stock-overlay i {
    font-size: 2.5rem;
    margin-bottom: 10px;
    color: #ff6b6b;
}

/* Stock Badge */
.stock-badge {
    position: absolute;
    top: 30px;
    right: 30px;
    padding: 6px 15px;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
    z-index: 10;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: white;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}

.stock-badge i {
    font-size: 0.8rem;
}

.stock-badge:not(.out):not(.low) {
    background: #27ae60;
}

.stock-badge.low {
    background: #e67e22;
}

.stock-badge.out {
    background: #e74c3c;
}

/* Product Title */
.card h3 {
    margin: 10px 0 5px;
    font-family: 'Playfair Display', serif;
    font-size: 1.2rem;
    color: var(--primary-deep);
    line-height: 1.3;
}

.card h4 {
    margin-top: 15px;
    font-size: 1.1rem;
    color: var(--primary-deep);
    font-family: 'Playfair Display', serif;
}

/* Category Text */
.card p {
    color: var(--text-gray);
    font-size: 0.85rem;
    margin-bottom: 10px;
}

/* Rating */
.product-rating {
    margin: 10px 0;
    font-size: 0.8rem;
    color: var(--star-color);
    display: flex;
    align-items: center;
    gap: 5px;
}

.product-rating i {
    margin-right: 2px;
}

.product-rating span {
    color: var(--text-gray);
    margin-left: 5px;
}

/* Price Section */
.price-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 15px 0 10px;
}

.price {
    font-weight: 700;
    font-size: 1.3rem;
    color: var(--gold-harvest);
}

.unit {
    font-size: 0.8rem;
    color: var(--text-gray);
}

/* Add to Cart Button */
.btn-add {
    background: var(--primary-deep);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.btn-add:hover:not(:disabled) {
    background: var(--gold-harvest);
    transform: scale(1.05);
}

.btn-add:disabled {
    background: #ccc;
    cursor: not-allowed;
    opacity: 0.7;
}

.btn-add i {
    font-size: 1rem;
}

/* Units Available */
.units-available {
    margin-top: 8px;
    font-size: 0.75rem;
    color: var(--text-gray);
    display: flex;
    align-items: center;
    gap: 5px;
}

.units-available i {
    color: var(--gold-harvest);
}

/* Farmer Rating */
.farmer-rating {
    margin-top: 10px;
    font-size: 0.8rem;
    color: var(--star-color);
    display: flex;
    align-items: center;
    gap: 5px;
    padding-top: 10px;
    border-top: 1px dashed #eee;
}

/* Out of Stock Card */
.card.out-of-stock-card {
    opacity: 0.9;
    background: #fafafa;
}

/* No Products */
.no-products {
    text-align: center;
    padding: 60px;
    color: var(--text-gray);
    background: white;
    border-radius: 20px;
    border: 1px dashed #ddd;
    grid-column: 1/-1;
}

.no-products i {
    font-size: 4rem;
    color: #ddd;
    margin-bottom: 20px;
}

.no-products h3 {
    font-family: 'Playfair Display', serif;
    margin-bottom: 10px;
    color: var(--primary-deep);
}

.no-products a {
    color: var(--gold-harvest);
    text-decoration: underline;
    font-weight: 600;
    margin-top: 15px;
    display: inline-block;
}

/* Responsive Design */
@media (max-width: 768px) {
    .grid {
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 15px;
    }
    
    .card {
        padding: 15px;
    }
    
    .image-container {
        height: 160px;
    }
    
    .stock-badge {
        top: 20px;
        right: 20px;
        padding: 4px 12px;
        font-size: 0.7rem;
    }
    
    .price {
        font-size: 1.1rem;
    }
    
    .btn-add {
        padding: 8px 15px;
        font-size: 0.8rem;
    }
}

@media (max-width: 480px) {
    .grid {
        grid-template-columns: 1fr;
    }
    
    .image-container {
        height: 180px;
    }
    
    .card h3 {
        font-size: 1rem;
    }
    
    .price {
        font-size: 1rem;
    }
}
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="mobile-menu-toggle" onclick="toggleMobileMenu()">
            <i class="fa-solid fa-bars"></i>
        </div>

        <a href="<?= $base_url ?>/marketplace" class="brand">
            <i class="fa-solid fa-leaf" style="gap: 3px;"></i> Agri<span>Link</span>
        </a>

        <div class="nav-menu" id="navMenu">
            <a href="<?= $base_url ?>/marketplace">Marketplace</a>
            <a href="<?= $base_url ?>/marketplace#contact" onclick="showSection('contact-view')">Contact Us</a>
            <a href="<?= $base_url ?>/marketplace#about" onclick="showSection('about-view')">About</a>
            <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                <a href="<?= $base_url ?>/customer/cart" class="btn-cart">
                    <i class="fa-solid fa-shopping-cart"></i> Cart
                    <?php if ($cartCount > 0): ?>
                        <span style="background: white; color: var(--primary-deep); padding: 2px 6px; border-radius: 50%; font-size: 0.7rem;"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="<?= $base_url ?>/<?php
                                        if ($_SESSION['role'] == 'farmer') echo 'farmer/dashboard';
                                        elseif ($_SESSION['role'] == 'customer') echo 'customer/dashboard';
                                        elseif ($_SESSION['role'] == 'admin') echo 'admin/dashboard';
                                        ?>" class="user-pill">
                <img src="<?= $base_url ?>/<?= htmlspecialchars($currentUser['profile_image'] ?? 'uploads/profiles/placeholder.png') ?>"
                    onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($currentUser['name'] ?? 'User') ?>&background=D4A373&color=fff'">
                <span><?= htmlspecialchars($currentUser['name'] ?? 'User') ?></span>
                <?php if ($_SESSION['role'] == 'customer' && $cartCount > 0): ?>
                    <span class="cart-count"><?= $cartCount ?></span>
                    <?php if ($_SESSION['role'] == 'customer' && isset($unreadOrders) && $unreadOrders > 0): ?>
                        <span class="cart-count"><?= $unreadOrders ?></span>
                    <?php endif; ?>
                <?php endif; ?>
            </a>
        <?php else: ?>
            <a href="<?= $base_url ?>/auth/login" class="user-pill">
                <img src="https://ui-avatars.com/api/?name=Login&background=D4A373&color=fff">
                <span>Login</span>
            </a>
        <?php endif; ?>
    </nav>

    <div id="header-wrapper">
        <section class="hero">
            <div class="hero-text">
                <span style="font-size: 1.1rem; letter-spacing: 2px;">Direct From Source</span>
                <h1>Fresh <i>Produce</i>. <br>Verified Farmers.</h1>
                <p style="font-size: 1.1rem; max-width: 500px;">Myanmar's most trusted marketplace for natural and organic harvests.</p>
            </div>
        </section>

       <section class="search-filter-section">
    <form method="GET" action="<?= $base_url ?>/marketplace" class="search-box" id="searchForm">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" 
               name="search" 
               id="searchInput"
               placeholder="Search for rice, beans, fruits..." 
               value="<?= htmlspecialchars($search) ?>"
               autocomplete="off">
        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>" id="sortInput">
        <?php if ($categoryId): ?>
            <input type="hidden" name="category" value="<?= $categoryId ?>" id="categoryInput">
        <?php endif; ?>
    </form>

    <div class="filter-scroll">
        <a href="<?= $base_url ?>/marketplace?<?= http_build_query(array_merge($_GET, ['category' => '', 'page' => 1])) ?>" 
           class="cat-btn <?= !$categoryId ? 'active' : '' ?>">
           All Items
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="<?= $base_url ?>/marketplace?<?= http_build_query(array_merge($_GET, ['category' => $cat['categories_id'], 'page' => 1])) ?>" 
               class="cat-btn <?= $categoryId == $cat['categories_id'] ? 'active' : '' ?>">
                <?= htmlspecialchars($cat['categories_name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>
    </div>

    <!-- MARKETPLACE VIEW -->
    <div id="marketplace-view" class="view-container <?= !isset($_GET['farmer_id']) ? 'active-view' : '' ?>">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 20px;">
            <h2 class="section-title"> Marketplace Place</h2>

           
        </div>

        <div class="grid">
            <?php if (empty($products)): ?>
                <div class="no-products" style="grid-column: 1/-1;">
                    <i class="fa-solid fa-seedling"></i>
                    <h3>No Products Found</h3>
                    <p>Try adjusting your search or filter to find what you're looking for.</p>
                    <a href="<?= $base_url ?>/marketplace" style="color: var(--gold-harvest); margin-top: 15px; display: inline-block;">Clear Filters</a>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
<div class="card <?= $product['quantity'] <= 0 ? 'out-of-stock-card' : '' ?>">
    <?php
    $stockClass = '';
    $stockText = 'In Stock';
    if ($product['quantity'] <= 0) {
        $stockClass = 'out';
        $stockText = 'Out of Stock';
    } elseif ($product['quantity'] < 10) {
        $stockClass = 'low';
        $stockText = 'Low Stock';
    }
    ?>
    <div class="stock-badge <?= $stockClass ?>">
        <i class="fa-<?= $product['quantity'] <= 0 ? 'solid fa-circle-exclamation' : ($product['quantity'] < 10 ? 'solid fa-exclamation-triangle' : 'regular fa-circle-check') ?>"></i>
        <?= $stockText ?>
    </div>

    <span class="farmer-link" onclick="showFarmerProfile(<?= $product['farmer_id'] ?>)">
        <i class="fa-regular fa-user"></i> <?= htmlspecialchars($product['farmer_name'] ?? 'Unknown Farmer') ?>
    </span>

    <div class="image-container">
        <img src="<?= $base_url ?>/uploads/products/<?= htmlspecialchars($product['image'] ?? 'default-product.jpg') ?>"
            class="card-img <?= $product['quantity'] <= 0 ? 'out-of-stock-img' : '' ?>"
            onerror="this.src='https://images.unsplash.com/photo-1586201375761-83865001e31c?q=80&w=800'">
        <?php if ($product['quantity'] <= 0): ?>
            <div class="out-of-stock-overlay">
                <i class="fa-solid fa-ban"></i>
                <span>Currently Unavailable</span>
            </div>
        <?php endif; ?>
    </div>

    <h3 style="margin: 15px 0 5px; font-family: 'Playfair Display', serif; font-size: 1.2rem;">
        <?= htmlspecialchars($product['name']) ?>
    </h3>

    <p style="color: var(--text-gray); font-size: 0.85rem; margin-bottom: 10px;">
        <?= htmlspecialchars($product['categories_name'] ?? 'Uncategorized') ?>
    </p>

    <?php if ($product['avg_rating'] > 0): ?>
        <div class="product-rating">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <i class="fa-<?= $i <= round($product['avg_rating']) ? 'solid' : 'regular' ?> fa-star"></i>
            <?php endfor; ?>
            <span>(<?= $product['review_count'] ?> reviews)</span>
        </div>
    <?php endif; ?>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px;">
        <div>
            <span style="font-weight: 700; font-size: 1.3rem; color: var(--gold-harvest);">
                <?= number_format($product['price']) ?> MMK
            </span>
            <span style="font-size: 0.8rem; color: var(--text-gray);">/ <?= htmlspecialchars($product['unit_name'] ?? 'unit') ?></span>
        </div>

        <button class="btn-add" 
        <?= $product['quantity'] <= 0 ? 'disabled' : '' ?>
        onclick="addToCart(<?= $product['id'] ?>, this)"
        title="<?= $product['quantity'] > 0 ? 'Add to Cart' : 'Out of Stock' ?>">
    <i class="fa-solid fa-<?= $product['quantity'] > 0 ? 'cart-plus' : 'ban' ?>"></i>
</button>
    </div>

    <?php if ($product['quantity'] > 0): ?>
        <div style="margin-top: 10px; font-size: 0.75rem; color: var(--text-gray);">
            <i class="fa-solid fa-box"></i> 
            <?= $product['quantity'] ?> units available
        </div>
    <?php endif; ?>

    <?php if ($product['farmer_rating']): ?>
        <div style="margin-top: 10px; font-size: 0.8rem; color: var(--star-color);">
            <i class="fa-solid fa-star"></i> <?= number_format($product['farmer_rating'], 1) ?> (Farmer rating)
        </div>
    <?php endif; ?>
</div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- FARMER PROFILE VIEW -->
    <div id="farmer-account-view" class="view-container">
        <?php if ($farmerProfile): ?>
            <button onclick="window.location.href='<?= $base_url ?>/marketplace'" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i> Back to Marketplace
            </button>

            <div class="profile-header">
                <img src="<?= $base_url ?>/<?= htmlspecialchars($farmerProfile['profile_image'] ?? 'uploads/profiles/placeholder.png') ?>"
                    class="avatar-lg"
                    onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($farmerProfile['name']) ?>&background=0B2920&color=fff'">
                <div>
                    <h2 style="font-family: 'Playfair Display', serif; font-size: 2rem; margin-bottom: 10px;">
                        <?= htmlspecialchars($farmerProfile['name']) ?>'s Farm
                    </h2>
                    <p style="color: var(--text-gray); margin-bottom: 10px;">
                        <i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($farmerProfile['address'] ?? 'Myanmar') ?>
                    </p>
                    <?php if ($farmerProfile['rating']): ?>
                        <p style="color: var(--star-color); margin-top: 5px; font-size: 1.1rem;">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fa-<?= $i <= round($farmerProfile['rating']) ? 'solid' : 'regular' ?> fa-star"></i>
                            <?php endfor; ?>
                            <span style="color: var(--text-gray); margin-left: 10px;">(<?= number_format($farmerProfile['rating'], 1) ?> rating)</span>
                        </p>
                    <?php endif; ?>
                    <p style="margin-top: 10px;">
                        <i class="fa-solid fa-box"></i> <?= count($farmerProducts) ?> products
                    </p>
                </div>
            </div>

            <h3 style="font-family: 'Playfair Display', serif; margin-bottom: 30px; font-size: 1.5rem;">
                Products from this Farmer
            </h3>

            <div class="grid">
                <?php if (empty($farmerProducts)): ?>
                    <div class="no-products" style="grid-column: 1/-1;">
                        <i class="fa-solid fa-box-open"></i>
                        <h3>No Products Yet</h3>
                        <p>This farmer hasn't added any products.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($farmerProducts as $product): ?>
                        <div class="card">
                            <?php if ($product['quantity'] <= 0): ?>
                                <div class="stock-badge out">Out of Stock</div>
                            <?php elseif ($product['quantity'] < 10): ?>
                                <div class="stock-badge low">Low Stock</div>
                            <?php endif; ?>

                            <img src="<?= $base_url ?>/uploads/products/<?= htmlspecialchars($product['image'] ?? 'default-product.jpg') ?>"
                                class="card-img"
                                onerror="this.src='https://images.unsplash.com/photo-1586201375761-83865001e31c?q=80&w=800'">

                            <h4 style="margin-top:15px; font-size: 1.1rem;"><?= htmlspecialchars($product['name']) ?></h4>
                            <p style="color: var(--text-gray); font-size: 0.85rem;"><?= htmlspecialchars($product['categories_name'] ?? '') ?></p>

                            <?php if ($product['avg_rating'] > 0): ?>
                                <div class="product-rating" style="margin: 10px 0;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fa-<?= $i <= round($product['avg_rating']) ? 'solid' : 'regular' ?> fa-star"></i>
                                    <?php endfor; ?>
                                    <span>(<?= $product['review_count'] ?>)</span>
                                </div>
                            <?php endif; ?>

                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                                <span style="font-weight: 700; color: var(--gold-harvest);">
                                    <?= number_format($product['price']) ?> MMK
                                </span>
                                <button class="btn-add" style="padding: 8px 15px;"
                                    <?= $product['quantity'] <= 0 ? 'disabled' : '' ?>
                                    onclick="addToCart(<?= $product['id'] ?>, this)">
                                    <i class="fa-solid fa-cart-plus"></i> Add
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div style="margin-top: 60px; border-top: 1px solid #eee; padding-top: 40px;">
                <h3 style="font-family: 'Playfair Display', serif; margin-bottom: 30px;">Customer Reviews</h3>

                <?php if (empty($farmerReviews)): ?>
                    <div class="review-box" style="text-align: center;">
                        <i class="fa-regular fa-star" style="font-size: 3rem; color: #ddd; margin-bottom: 15px;"></i>
                        <p>No reviews yet. Be the first to review!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($farmerReviews as $review): ?>
                        <div class="review-box">
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                                <img src="<?= $base_url ?>/<?= htmlspecialchars($review['profile_image'] ?? 'uploads/profiles/placeholder.png') ?>"
                                    style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;"
                                    onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($review['customer_name']) ?>&background=D4A373&color=fff'">
                                <div>
                                    <strong><?= htmlspecialchars($review['customer_name']) ?></strong>
                                    <div class="rating-display" style="font-size: 0.8rem;">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fa-<?= $i <= $review['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <span style="margin-left: auto; font-size: 0.75rem; color: var(--text-gray);">
                                    <?= date('M d, Y', strtotime($review['created_at'])) ?>
                                </span>
                            </div>
                            <p style="font-size: 0.95rem; color: var(--text-gray); line-height: 1.6;">
                                <?= htmlspecialchars($review['comment']) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'customer'): ?>
                    <div style="margin-top: 40px; background: white; padding: 35px; border-radius: 20px; border: 1px solid #eee; box-shadow: 0 10px 30px rgba(0,0,0,0.03);">
                        <h4 style="margin-bottom: 20px; font-size: 1.2rem;">Leave a Review</h4>

                        <?php if (empty($farmerProducts)): ?>
                            <p style="color: var(--text-gray);">This farmer has no products to review yet.</p>
                        <?php else: ?>
                        <p style="font-size: 0.95rem; margin-bottom: 10px; color: var(--text-gray);">Which product are you reviewing?</p>
                        <select id="reviewProduct" style="width: 100%; padding: 12px; border-radius: 12px; border: 1px solid #ddd; margin-bottom: 20px; font-family: 'Outfit', sans-serif;">
                            <?php foreach ($farmerProducts as $fp): ?>
                                <option value="<?= (int)$fp['id'] ?>"><?= htmlspecialchars($fp['name']) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <p style="font-size: 0.95rem; margin-bottom: 15px; color: var(--text-gray);">Rate your experience:</p>
                        <div class="star-input-wrapper" id="reviewStarContainer">
                            <i class="fa-regular fa-star" onclick="rateStar(this, 1)"></i>
                            <i class="fa-regular fa-star" onclick="rateStar(this, 2)"></i>
                            <i class="fa-regular fa-star" onclick="rateStar(this, 3)"></i>
                            <i class="fa-regular fa-star" onclick="rateStar(this, 4)"></i>
                            <i class="fa-regular fa-star" onclick="rateStar(this, 5)"></i>
                        </div>

                        <textarea id="reviewComment" style="width: 100%; padding: 15px; border-radius: 12px; border: 1px solid #ddd; margin: 5px 0 20px; font-family: 'Outfit', sans-serif;" rows="4" placeholder="Tell us about your purchase..."></textarea>
                        <button class="btn-submit" onclick="submitReview(parseInt(document.getElementById('reviewProduct').value, 10) || 0, <?= (int)$farmerProfile['id'] ?>)">Post Review</button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="no-products">
                <i class="fa-solid fa-user-slash"></i>
                <h3>Farmer Not Found</h3>
                <a href="<?= $base_url ?>/marketplace" class="btn-back" style="margin-top: 20px; display: inline-block;">Back to Marketplace</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- CONTACT VIEW -->
    <div id="contact-view" class="view-container">
        <h2 class="section-title" style="display: block; text-align: center;">Contact Support</h2>
        <form method="POST" action="">
            <div style="max-width: 600px; margin: 0 auto; background: white; padding: 50px; border-radius: 30px; border: 1px solid #eee; box-shadow: 0 20px 40px rgba(0,0,0,0.03);">
                <div style="margin-bottom: 30px; text-align: center;">
                    <i class="fa-solid fa-headset" style="font-size: 3rem; color: var(--gold-harvest); margin-bottom: 15px;"></i>
                    <p style="color: var(--text-gray);">
                    Our team will respond to your message within 48 hours.  
                    <br>
                    ကျွန်ုပ်တို့၏ အဖွဲ့သည် သင်ပေးပို့သော စာကို ၄၈ နာရီအတွင်း တုံ့ပြန်ပေးပါမည်။
                </p>
                </div>

                <input type="text" placeholder="Your Name" value="<?= htmlspecialchars($user['name'] ?? '') ?>"
                    <?= $user ? 'readonly' : '' ?> style="width:100%; padding:15px; margin-bottom:15px; border-radius:12px; border:1px solid #eee; font-family: 'Outfit', sans-serif;">
                <input type="email" placeholder="Your Email" value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                    <?= $user ? 'readonly' : '' ?> style="width:100%; padding:15px; margin-bottom:15px; border-radius:12px; border:1px solid #eee; font-family: 'Outfit', sans-serif;">
                <input type="text" placeholder="Phone Number" value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                    <?= $user ? 'readonly' : '' ?> style="width:100%; padding:15px; margin-bottom:15px; border-radius:12px; border:1px solid #eee; font-family: 'Outfit', sans-serif;">
                <textarea placeholder="How can we help?" name="message" style="width:100%; padding:15px; height:150px; margin-bottom:20px; border-radius:12px; border:1px solid #eee; font-family: 'Outfit', sans-serif;" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                <button class="btn-submit" type="submit" <?= !$user ? 'disabled style="opacity:0.6; cursor:not-allowed; width:100%;"' : '' ?> style="width:100%;">Send Message</button>
                <?php if (!$user): ?>
                    <p style="text-align:center; margin-top:15px; color: var(--text-gray);">
                        Please <a href="<?= $base_url ?>/auth/login" style="color: var(--gold-harvest); font-weight:600;">login</a> to send a message.
                    </p>
                <?php endif; ?>
            </div>
        </form>
        <?php if ($messageSent): ?>
            <script>
                Swal.fire({
                    icon: 'success',
                    title: 'Message Sent!',
                    text: 'Your message has been sent to the admin.',
                    confirmButtonColor: '#D4A373'
                });
            </script>
        <?php elseif ($errorMsg): ?>
            <script>
                Swal.fire({
                    icon: 'error',
                    title: 'Oops!',
                    text: '<?= htmlspecialchars($errorMsg) ?>',
                    confirmButtonColor: '#D4A373'
                });
            </script>
        <?php endif; ?>
    </div>











    <!-- ABOUT VIEW -->
    <div id="about-view" class="view-container">
    <h2 class="section-title" style="display: block; text-align: center;">
        AgriLink အကြောင်း
    </h2>

    <div style="max-width: 800px; margin: 0 auto;">
        <div style="background: white; padding: 50px; border-radius: 30px; border: 1px solid #eee; box-shadow: 0 20px 40px rgba(0,0,0,0.03);">
            
            <div style="text-align: center; margin-bottom: 30px;">
                <i class="fa-solid fa-leaf" style="font-size: 4rem; color: var(--gold-harvest);"></i>
            </div>

            <p style="margin-bottom: 20px; line-height: 1.9; color: var(--text-gray); font-size: 1rem;">
                <strong>AgriLink</strong> is Myanmar’s modern digital marketplace connecting 
                local farmers directly with consumers.  
                <br><br>
                <strong>AgriLink</strong> သည် ဒေသခံလယ်သမားများနှင့် ဝယ်ယူသူများကို 
                တိုက်ရိုက်ချိတ်ဆက်ပေးသော ခေတ်မီ ဒစ်ဂျစ်တယ် စျေးကွက်တစ်ခုဖြစ်ပါသည်။
            </p>

            <p style="margin-bottom: 20px; line-height: 1.9; color: var(--text-gray);">
                Founded in 2026, our mission is to ensure fair pricing for farmers 
                and deliver the freshest produce to customers.
                <br><br>
                2026 ခုနှစ်တွင် တည်ထောင်ခဲ့ပြီး လယ်သမားများအတွက် တရားမျှတသော စျေးနှုန်းရရှိစေရန်နှင့် 
                သုံးစွဲသူများအတွက် အလတ်ဆတ်ဆုံး ထုတ်ကုန်များပေးဆောင်ရန် ရည်ရွယ်ပါသည်။
            </p>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 30px; margin: 40px 0;">
                
                <div style="text-align: center;">
                    <i class="fa-solid fa-truck" style="font-size: 2rem; color: var(--gold-harvest); margin-bottom: 10px;"></i>
                    <h4>Direct Delivery <br><small>တိုက်ရိုက် ပို့ဆောင်ခြင်း</small></h4>
                    <p style="font-size: 0.9rem;">
                        Farm to table within 3–5 days  
                        <br>
                        လယ်ယာမှ အိမ်တိုင်အရောက် ၃–၅ ရက်အတွင်း
                    </p>
                </div>

                <div style="text-align: center;">
                    <i class="fa-solid fa-star" style="font-size: 2rem; color: var(--gold-harvest); margin-bottom: 10px;"></i>
                    <h4>Verified Farmers <br><small>အတည်ပြု လယ်သမားများ</small></h4>
                    <p style="font-size: 0.9rem;">
                        Certified and trusted suppliers  
                        <br>
                        အတည်ပြုထားသော ယုံကြည်စိတ်ချရသည့် လယ်သမားများ
                    </p>
                </div>

                <div style="text-align: center;">
                    <i class="fa-solid fa-hand-holding-heart" style="font-size: 2rem; color: var(--gold-harvest); margin-bottom: 10px;"></i>
                    <h4>Support Local <br><small>ဒေသခံများကို ထောက်ပံ့ခြင်း</small></h4>
                    <p style="font-size: 0.9rem;">
                        Empowering Myanmar farmers  
                        <br>
                        မြန်မာလယ်သမားများ၏ ဖွံ့ဖြိုးတိုးတက်မှုကို အားပေးထောက်ပံ့ခြင်း
                    </p>
                </div>

            </div>

        </div>
    </div>
</div>

    <footer>
        <div class="footer-grid">
            <div class="footer-section">
                <h3><i class="fa-solid fa-leaf"></i> AGRI<span style="color: var(--gold-harvest);">LINK</span></h3>
                <p style="line-height: 1.8;">Connecting Myanmar's local passion with global sustainable standards. Fresh from farm to your table since 2026.</p>
                <div class="social-links">
                    <a href="https://www.facebook.com/"><i class="fa-brands fa-facebook"></i></a>
                    <a href="http://instagram.com/"><i class="fa-brands fa-instagram"></i></a>
                    <a href="https://web.telegram.org/"><i class="fa-brands fa-telegram"></i></a>
                    <a href="https://account.viber.com/en/login"><i class="fa-brands fa-viber"></i></a>
                </div>
            </div>

            <div class="footer-section">
                <h3>Explore</h3>
                <a href="<?= $base_url ?>/marketplace">Marketplace</a>
                <a href="<?= $base_url ?>/marketplace#about" onclick="showSection('about-view')">About Us</a>
                <!-- <a href="#">Our Farmers</a>
                <a href="#">How It Works</a> -->
            </div>

            <div class="footer-section">
                <h3>Support</h3>
                <a href="<?= $base_url ?>/marketplace#contact" onclick="showSection('contact-view')">Contact Us</a>
                <a href="<?= $base_url ?>/marketplace#about" onclick="showSection('about-view')">Shipping Policy</a>
                <a href="<?= $base_url ?>/marketplace#about" onclick="showSection('about-view')">Privacy Policy</a>

            
               
            </div>

            <div class="footer-section">
                <h3>Contact</h3>
                <p><i class="fa-solid fa-phone"></i> +95 9 123 456 789</p>
                <p><i class="fa-solid fa-envelope"></i> info@agrilink.mm</p>
                <p><i class="fa-solid fa-location-dot"></i> Yangon, Myanmar</p>
                <p><i class="fa-regular fa-clock"></i> Mon-Fri: 8:00 AM - 6:00 PM</p>
            </div>
        </div>

        <div style="text-align: center; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 30px; font-size: 0.85rem; opacity: 0.7;">
            &copy; 2026 AGRI-LINK Myanmar. Purely Natural. All rights reserved.
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // ADD TO CART FUNCTION
        function addToCart(productId, button) {
            <?php if (!isset($_SESSION['user_id'])): ?>
                Swal.fire({
                    title: 'Please Login',
                    text: 'You need to login as a customer to add items to cart',
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonColor: 'var(--gold-harvest)',
                    cancelButtonColor: 'var(--primary-deep)',
                    confirmButtonText: 'Login Now',
                    cancelButtonText: 'Browse More'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '<?= $base_url ?>/auth/login';
                    }
                });
            <?php elseif ($_SESSION['role'] != 'customer'): ?>
                Swal.fire({
                    title: 'Customer Account Required',
                    text: 'Please login with a customer account to add items to cart',
                    icon: 'warning',
                    confirmButtonColor: 'var(--gold-harvest)',
                    confirmButtonText: 'Switch Account',
                    cancelButtonColor: 'var(--primary-deep)',
                    cancelButtonText: 'Continue Browsing',
                    showCancelButton: true,
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '<?= $base_url ?>/auth/login';
                    } else {
                        window.location.href = '';
                    }
                });
            <?php else: ?>
                const originalText = button.innerHTML;
                button.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Adding...';
                button.disabled = true;

                fetch('<?= $base_url ?>/customer/addToCart', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'product_id=' + productId + '&quantity=1'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Added to Cart!',
                                text: data.message,
                                timer: 1500,
                                showConfirmButton: false,
                                position: 'top-end',
                                toast: true
                            });

                            // Update cart count in navbar
                            const cartCounts = document.querySelectorAll('.cart-count, .btn-cart span');
                            cartCounts.forEach(el => {
                                if (el.classList.contains('cart-count')) {
                                    el.textContent = data.cart_count;
                                    el.style.display = data.cart_count > 0 ? 'flex' : 'none';
                                } else {
                                    if (data.cart_count > 0) {
                                        el.textContent = data.cart_count;
                                    }
                                }
                            });

                            button.innerHTML = '<i class="fa-solid fa-check"></i> Added!';
                            setTimeout(() => {
                                button.innerHTML = originalText;
                                button.disabled = false;
                            }, 2000);
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message,
                                confirmButtonColor: 'var(--gold-harvest)'
                            });
                            button.innerHTML = originalText;
                            button.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Something went wrong. Please try again.',
                            confirmButtonColor: 'var(--gold-harvest)'
                        });
                        button.innerHTML = originalText;
                        button.disabled = false;
                    });
            <?php endif; ?>
        }

        // SUBMIT REVIEW FUNCTION
        // SUBMIT REVIEW FUNCTION
        function submitReview(productId, farmerId) {
            <?php if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'customer'): ?>
                Swal.fire({
                    title: 'Login Required',
                    text: 'Please login as a customer to leave a review',
                    icon: 'info',
                    confirmButtonColor: 'var(--gold-harvest)'
                });
                return;
            <?php endif; ?>

            console.log("Submitting review - Product:", productId, "Farmer:", farmerId); // Debug log

            const stars = document.querySelectorAll('#reviewStarContainer i');
            let rating = 0;
            stars.forEach((star, index) => {
                if (star.classList.contains('active-star')) {
                    rating = index + 1;
                }
            });

            if (rating === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Rating Required',
                    text: 'Please select a rating',
                    confirmButtonColor: 'var(--gold-harvest)'
                });
                return;
            }

            const comment = document.getElementById('reviewComment').value;
            if (!comment.trim()) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Comment Required',
                    text: 'Please write your review comment',
                    confirmButtonColor: 'var(--gold-harvest)'
                });
                return;
            }

            Swal.fire({
                title: 'Submitting Review...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const formData = new URLSearchParams();
            formData.append('product_id', productId);
            formData.append('farmer_id', farmerId);
            formData.append('rating', rating);
            formData.append('comment', comment);

            fetch('<?= $base_url ?>/customer/submitReview', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: formData.toString()
                })
                .then(response => response.json())
                .then(data => {
                    console.log("Review response:", data); // Debug log
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Thank You!',
                            text: data.message,
                            confirmButtonColor: 'var(--gold-harvest)'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message,
                            confirmButtonColor: 'var(--gold-harvest)'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to submit review: ' + error.message,
                        confirmButtonColor: 'var(--gold-harvest)'
                    });
                });
        }

        // NAVIGATION LOGIC
        function showSection(id) {
            document.querySelectorAll('.view-container').forEach(v => v.classList.remove('active-view'));
            document.getElementById(id).classList.add('active-view');

            const header = document.getElementById('header-wrapper');
            if (id === 'marketplace-view') {
                header.style.display = 'block';
                const url = new URL(window.location.href);
                url.searchParams.delete('farmer_id');
                window.history.pushState({}, '', url.toString());
            } else {
                header.style.display = 'none';
            }

            document.getElementById('navMenu').classList.remove('show');
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // STAR RATING LOGIC
        function rateStar(element, n) {
            const container = element.parentNode;
            const stars = container.querySelectorAll('i');
            for (let i = 0; i < stars.length; i++) {
                if (i < n) {
                    stars[i].className = 'fa-solid fa-star active-star';
                } else {
                    stars[i].className = 'fa-regular fa-star';
                }
            }
        }

        // MOBILE MENU TOGGLE
        function toggleMobileMenu() {
            document.getElementById('navMenu').classList.toggle('show');
        }

        // Check URL parameters on load
        window.addEventListener('load', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const farmerId = urlParams.get('farmer_id');
            const hash = window.location.hash;

            if (farmerId) {
                showSection('farmer-account-view');
            } else if (hash === '#contact') {
                showSection('contact-view');
            } else if (hash === '#about') {
                showSection('about-view');
            } else {
                showSection('marketplace-view');
            }
        });
    </script>
<script>
    // SCROLL POSITION PRESERVATION - FIXED VERSION
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const searchForm = document.getElementById('searchForm');
        let searchTimeout;
        
        // ============== SCROLL POSITION HANDLING ==============
        
        // Function to save scroll position
        function saveScrollPosition() {
            const scrollPos = window.scrollY;
            sessionStorage.setItem('marketplaceScrollPos', scrollPos);
        }

        // Function to restore scroll position and focus
        function restoreScrollPositionAndFocus() {
            const savedPos = sessionStorage.getItem('marketplaceScrollPos');
            const shouldFocus = sessionStorage.getItem('shouldFocusSearch') === 'true';
            
            if (savedPos) {
                // Use multiple attempts to ensure scroll happens after DOM is ready
                setTimeout(() => {
                    window.scrollTo({
                        top: parseInt(savedPos),
                        behavior: 'auto'
                    });
                    
                    // Restore focus to search input if needed
                    if (shouldFocus && searchInput) {
                        setTimeout(() => {
                            searchInput.focus();
                            // Move cursor to end of text
                            const length = searchInput.value.length;
                            searchInput.setSelectionRange(length, length);
                        }, 100);
                    }
                    
                    // Clear after restoring
                    sessionStorage.removeItem('marketplaceScrollPos');
                    sessionStorage.removeItem('shouldFocusSearch');
                }, 10);
            }
        }

        // Save scroll position before any navigation
        function navigateWithScrollPreservation(url, shouldFocus = false) {
            saveScrollPosition();
            if (shouldFocus) {
                sessionStorage.setItem('shouldFocusSearch', 'true');
            }
            window.location.href = url;
        }

        // ============== SEARCH FUNCTIONALITY ==============
        
        if (searchInput && searchForm) {
            // Auto-search as you type - with cursor preservation
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                
                // Save current cursor position
                const cursorPos = searchInput.selectionStart;
                sessionStorage.setItem('cursorPosition', cursorPos);
                
                searchTimeout = setTimeout(function() {
                    // Save current scroll position
                    saveScrollPosition();
                    
                    // Mark that we should restore focus after reload
                    sessionStorage.setItem('shouldFocusSearch', 'true');
                    
                    // Build URL with parameters
                    const url = new URL(window.location.href);
                    
                    // Update search parameter
                    if (searchInput.value.trim() !== '') {
                        url.searchParams.set('search', searchInput.value.trim());
                    } else {
                        url.searchParams.delete('search');
                    }
                    
                    // Keep existing category and sort
                    const categoryInput = document.getElementById('categoryInput');
                    const sortInput = document.getElementById('sortInput');
                    
                    if (categoryInput && categoryInput.value) {
                        url.searchParams.set('category', categoryInput.value);
                    }
                    
                    if (sortInput && sortInput.value) {
                        url.searchParams.set('sort', sortInput.value);
                    }
                    
                    // Remove farmer_id if present
                    url.searchParams.delete('farmer_id');
                    
                    // Navigate to new URL
                    window.location.href = url.toString();
                    
                }, 800); // 800ms delay
            });

            // Handle Enter key - with cursor preservation
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    clearTimeout(searchTimeout);
                    
                    // Save cursor position
                    const cursorPos = searchInput.selectionStart;
                    sessionStorage.setItem('cursorPosition', cursorPos);
                    
                    // Save scroll and focus state
                    saveScrollPosition();
                    sessionStorage.setItem('shouldFocusSearch', 'true');
                    
                    searchForm.submit();
                }
            });

            // Restore cursor position after page load
            const savedCursorPos = sessionStorage.getItem('cursorPosition');
            if (savedCursorPos && searchInput) {
                setTimeout(() => {
                    searchInput.focus();
                    searchInput.setSelectionRange(parseInt(savedCursorPos), parseInt(savedCursorPos));
                    sessionStorage.removeItem('cursorPosition');
                }, 200);
            }
        }

        // ============== CATEGORY FILTER HANDLING ==============
        
        // Override all category links
        document.querySelectorAll('.cat-btn').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Save current scroll position
                saveScrollPosition();
                
                // Don't focus search for category clicks
                sessionStorage.removeItem('shouldFocusSearch');
                
                // Get the href and add current search term
                const href = new URL(this.href);
                const currentSearch = searchInput ? searchInput.value : '';
                
                if (currentSearch) {
                    href.searchParams.set('search', currentSearch);
                }
                
                // Navigate to new URL
                window.location.href = href.toString();
            });
        });

        // ============== SORT SELECT HANDLING ==============
        
        // Only bind the sort dropdown; never grab unrelated <select> elements (e.g. the review product picker).
        const sortSelect = document.getElementById('sortSelect') || document.querySelector('select[name="sort"]');
        if (sortSelect) {
            // Remove the inline onchange attribute to prevent conflicts
            sortSelect.removeAttribute('onchange');
            
            sortSelect.addEventListener('change', function() {
                // Save current scroll position
                saveScrollPosition();
                
                // Don't focus search for sort changes
                sessionStorage.removeItem('shouldFocusSearch');
                
                // Build URL with parameters
                const url = new URL(this.value);
                const currentSearch = searchInput ? searchInput.value : '';
                
                if (currentSearch) {
                    url.searchParams.set('search', currentSearch);
                }
                
                window.location.href = url.toString();
            });
        }

        // ============== BACK BUTTON HANDLING ==============
        
        // Handle browser back/forward buttons
        window.addEventListener('popstate', function() {
            // Small delay to ensure DOM is ready
            setTimeout(restoreScrollPositionAndFocus, 50);
        });

        // Restore scroll position and focus on page load
        restoreScrollPositionAndFocus();

        // Also try to restore after all images load
        window.addEventListener('load', function() {
            restoreScrollPositionAndFocus();
        });

        // For browsers that don't support sessionStorage well, use a fallback
        if (window.performance && window.performance.navigation.type === 1) {
            // Page was reloaded, try to restore
            setTimeout(restoreScrollPositionAndFocus, 50);
        }
    });

    // ============== OVERRIDE FORM SUBMISSION ==============
    
    // Override the search form submission to save scroll position and focus
    const originalSearchForm = document.getElementById('searchForm');
    if (originalSearchForm) {
        originalSearchForm.addEventListener('submit', function(e) {
            const searchInput = document.getElementById('searchInput');
            
            // Save cursor position
            if (searchInput) {
                const cursorPos = searchInput.selectionStart;
                sessionStorage.setItem('cursorPosition', cursorPos);
            }
            
            // Save scroll position
            const scrollPos = window.scrollY;
            sessionStorage.setItem('marketplaceScrollPos', scrollPos);
            sessionStorage.setItem('shouldFocusSearch', 'true');
        });
    }

    // ============== FARMER PROFILE FUNCTION ==============
    
    function showFarmerProfile(farmerId) {
        // Clear any saved scroll position when going to farmer profile
        sessionStorage.removeItem('marketplaceScrollPos');
        sessionStorage.removeItem('shouldFocusSearch');
        sessionStorage.removeItem('cursorPosition');
        window.location.href = '<?= $base_url ?>/marketplace?farmer_id=' + farmerId;
    }

    // Keep all your other functions (addToCart, submitReview, etc.) here...
    // [Your existing addToCart, submitReview, showSection, rateStar, toggleMobileMenu functions]
</script>
</body>

</html>