<?php
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/Database.php';

// Start session if not started
harden_session_cookie();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Restrict admin access to marketplace
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header('Location: ' . base_url('admin/dashboard'));
    exit();
}

$pdo = Database::getInstance()->getConnection();
$base_url = BASE_URL;

// Logged-in user (name, email, phone, avatar, ...)
$currentUser = null;
$user = null;
if (isset($_SESSION['user_id'])) {
    $userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $userStmt->execute([$_SESSION['user_id']]);
    $row = $userStmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $currentUser = $row;
        $user = $row;
    }
}

// Get filter parameters
$categoryId = isset($_GET['category']) && ctype_digit((string)$_GET['category']) && (int)$_GET['category'] > 0
    ? (int)$_GET['category']
    : null;
$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';

$allowedSorts = [
    'newest'     => 'Newest first',
    'price_low'  => 'Price: Low to High',
    'price_high' => 'Price: High to Low',
    'oldest'     => 'Oldest first',
];
$sort = isset($_GET['sort']) && is_string($_GET['sort']) && isset($allowedSorts[$_GET['sort']])
    ? $_GET['sort']
    : 'newest';

// Build the product query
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

if ($categoryId) {
    $query .= " AND p.categories_id = ?";
    $params[] = $categoryId;
}

if ($search !== '') {
    $query .= " AND (p.name LIKE ? OR c.categories_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

switch ($sort) {
    case 'price_low':
        $query .= " ORDER BY p.price ASC, p.id DESC";
        break;
    case 'price_high':
        $query .= " ORDER BY p.price DESC, p.id DESC";
        break;
    case 'oldest':
        $query .= " ORDER BY p.created_at ASC, p.id ASC";
        break;
    case 'newest':
    default:
        $query .= " ORDER BY p.created_at DESC, p.id DESC";
        break;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Categories for the filter bar
$catStmt = $pdo->query("SELECT * FROM categories ORDER BY categories_name");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// Single farmer profile (only active, approved farmers are shown publicly)
$farmerProfile = null;
$farmerProducts = [];
$farmerReviews = [];
if (isset($_GET['farmer_id'])) {
    $farmerId = (int)$_GET['farmer_id'];

    $farmerStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'farmer' AND is_active = 1 AND is_approve = 1");
    $farmerStmt->execute([$farmerId]);
    $farmerProfile = $farmerStmt->fetch(PDO::FETCH_ASSOC);

    if ($farmerProfile) {
        $productStmt = $pdo->prepare("
            SELECT p.*, c.categories_name, u.unit_name,
                   (SELECT AVG(rating) FROM reviews WHERE product_id = p.id AND status = 'approved') as avg_rating,
                   (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND status = 'approved') as review_count
            FROM products p
            LEFT JOIN categories c ON p.categories_id = c.categories_id
            LEFT JOIN units u ON p.unit_id = u.unit_id
            WHERE p.farmer_id = ?
            ORDER BY p.created_at DESC, p.id DESC
        ");
        $productStmt->execute([$farmerId]);
        $farmerProducts = $productStmt->fetchAll(PDO::FETCH_ASSOC);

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

// Active view is decided on the server so no view depends on window "load".
$view = 'marketplace';
if (isset($_GET['farmer_id'])) {
    $view = 'farmer';
} elseif (isset($_GET['view']) && $_GET['view'] === 'contact') {
    $view = 'contact';
} elseif (isset($_GET['view']) && $_GET['view'] === 'about') {
    $view = 'about';
}

// Cart count for logged in customer
$cartCount = 0;
if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'customer') {
    $cartStmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE customer_id = ?");
    $cartStmt->execute([$_SESSION['user_id']]);
    $cartCount = (int)$cartStmt->fetchColumn();
}

$pageTitle = "AgriLink | Myanmar Agriculture";

// Contact form (saves to contact_us for logged in users)
$messageSent = false;
$errorMsg = '';
$userId = $_SESSION['user_id'] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = is_string($_POST['message']) ? trim($_POST['message']) : '';

    if (!$userId) {
        $errorMsg = "Please login to send a message.";
    } elseif ($message === '') {
        $errorMsg = "Message cannot be empty.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO contact_us (user_id, message, created_at) VALUES (?, ?, NOW())");
        $saved = $stmt->execute([$userId, $message]);

        if ($saved) {
            $messageSent = true;
            $_POST['message'] = '';
        } else {
            $errorMsg = "Failed to save message. Please try again.";
        }
    }
}

// Helpers for safe image URLs
$imageUrl = static function ($file) use ($base_url): string {
    $name = $file ? basename((string)$file) : 'default-product.jpg';
    return $base_url . '/uploads/products/' . rawurlencode($name);
};
$profileUrl = static function ($file) use ($base_url): string {
    $path = $file ? ltrim((string)$file, '/') : 'uploads/profiles/placeholder.png';
    return $base_url . '/' . $path;
};

$placeholderProfile = htmlspecialchars($base_url . '/uploads/profiles/placeholder.png', ENT_QUOTES, 'UTF-8');
$defaultProductImage = htmlspecialchars($base_url . '/uploads/products/default-product.jpg', ENT_QUOTES, 'UTF-8');

$activeClass = static function (string $name) use ($view): string {
    return $view === $name ? ' active-view' : '';
};

// Reusable product card (marketplace + farmer profile)
$renderProductCard = static function (array $product, string $mode = 'marketplace') use ($base_url, $imageUrl, $defaultProductImage): void {
    $qty = (int)($product['quantity'] ?? 0);
    $stockClass = 'in';
    $stockText = 'In Stock';
    $stockIcon = 'fa-circle-check';
    if ($qty <= 0) {
        $stockClass = 'out';
        $stockText = 'Out of Stock';
        $stockIcon = 'fa-circle-xmark';
    } elseif ($qty < 10) {
        $stockClass = 'low';
        $stockText = 'Low Stock';
        $stockIcon = 'fa-triangle-exclamation';
    }

    $safeName = htmlspecialchars((string)($product['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $img = htmlspecialchars($imageUrl($product['image'] ?? null), ENT_QUOTES, 'UTF-8');
    $avgRating = (float)($product['avg_rating'] ?? 0);
    $reviewCount = (int)($product['review_count'] ?? 0);
    $farmerRating = (float)($product['farmer_rating'] ?? 0);
    $unitName = (string)($product['unit_name'] ?? ($product['unit'] ?? 'unit'));
    ?>
    <article class="card<?= $qty <= 0 ? ' is-out' : '' ?>">
        <div class="card-media">
            <img src="<?= $img ?>" alt="<?= $safeName ?>" class="card-img<?= $qty <= 0 ? ' is-out' : '' ?>"
                 width="560" height="420" loading="lazy" decoding="async"
                 onerror="this.onerror=null;this.src='<?= $defaultProductImage ?>'">
            <span class="stock-badge <?= $stockClass ?>"><i class="fa-solid <?= $stockIcon ?>" aria-hidden="true"></i><?= $stockText ?></span>
            <?php if ($qty <= 0): ?>
                <span class="out-overlay"><i class="fa-solid fa-ban" aria-hidden="true"></i>Sold Out</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if ($mode === 'marketplace'): ?>
                <button type="button" class="farmer-link" onclick="showFarmerProfile(<?= (int)($product['farmer_id'] ?? 0) ?>)" title="View farm profile">
                    <i class="fa-regular fa-user" aria-hidden="true"></i><span><?= htmlspecialchars((string)($product['farmer_name'] ?? 'Unknown Farmer')) ?></span>
                </button>
            <?php endif; ?>
            <h3 class="card-title"><?= $safeName ?></h3>
            <p class="card-cat"><?= htmlspecialchars((string)($product['categories_name'] ?? 'Uncategorized')) ?></p>
            <?php if ($avgRating > 0): ?>
                <div class="product-rating" aria-label="Rated <?= number_format($avgRating, 1) ?> out of 5 from <?= $reviewCount ?> reviews">
                    <?php for ($i = 1; $i <= 5; $i++): ?><i class="fa-<?= $i <= round($avgRating) ? 'solid' : 'regular' ?> fa-star" aria-hidden="true"></i><?php endfor; ?>
                    <span>(<?= $reviewCount ?>)</span>
                </div>
            <?php endif; ?>
            <div class="card-meta">
                <span class="meta-line"><i class="fa-solid fa-box" aria-hidden="true"></i><?= $qty > 0 ? $qty . ' available' : 'Unavailable' ?></span>
                <?php if ($mode === 'marketplace' && $farmerRating > 0): ?>
                    <span class="meta-line"><i class="fa-solid fa-star" aria-hidden="true"></i><?= number_format($farmerRating, 1) ?> farm</span>
                <?php endif; ?>
            </div>
            <div class="card-foot">
                <div class="price-wrap">
                    <span class="price"><?= number_format((float)($product['price'] ?? 0)) ?> <small>MMK</small></span>
                    <span class="unit">/ <?= htmlspecialchars($unitName) ?></span>
                </div>
                <button type="button" class="btn-add"
                    <?= $qty <= 0 ? 'disabled' : '' ?>
                    onclick="addToCart(<?= (int)($product['id'] ?? 0) ?>, this)"
                    aria-label="<?= $qty > 0 ? 'Add ' . $safeName . ' to cart' : $safeName . ' is out of stock' ?>"
                    title="<?= $qty > 0 ? 'Add to cart' : 'Out of stock' ?>">
                    <i class="fa-solid fa-<?= $qty > 0 ? 'cart-plus' : 'ban' ?>" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </article>
    <?php
};

// Category chip URLs keep the current search and sort
$baseParams = [];
if ($search !== '') {
    $baseParams['search'] = $search;
}
if ($sort !== 'newest') {
    $baseParams['sort'] = $sort;
}
$allItemsHref = $base_url . '/marketplace' . ($baseParams ? '?' . http_build_query($baseParams) : '');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="AgriLink is Myanmar's local marketplace connecting farmers directly with customers. Fresh produce, dairy, seeds and more.">
    <meta name="theme-color" content="#0B2920">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230B2920'/%3E%3Cpath d='M24 7c-9 0-15 4-15 13 0 2 .4 3.6 1.2 5C11.5 20 15 15.6 20 13.4c-4 3.2-7.2 7.6-8.8 12.6 9.5.6 15.3-4.4 15.3-12.6 0-3.1-.8-5.2-2.5-6.4z' fill='%23D4A373'/%3E%3C/svg%3E">
    <?php if ($view === 'marketplace'): ?>
        <link rel="preload" as="image" href="<?= $base_url ?>/image/hero4.jpg" fetchpriority="high">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --green: #0B2920;
            --green-soft: #123A2D;
            --gold: #D4A373;
            --gold-deep: #A96B34;
            --gold-soft: #E8C7A2;
            --ink: #10231C;
            --muted: #5E6D68;
            --line: #E7EDE8;
            --bg: #FBFCFA;
            --nav-h: 62px;
            --container: 1320px;
            --radius: 18px;
            --shadow-sm: 0 1px 2px rgba(11, 41, 32, .04), 0 8px 24px rgba(11, 41, 32, .05);
            --shadow-lg: 0 18px 40px rgba(11, 41, 32, .12);
        }

        *, *::before, *::after { box-sizing: border-box; }

        html {
            -webkit-text-size-adjust: 100%;
            scroll-behavior: smooth;
            scroll-padding-top: calc(var(--nav-h) + 14px);
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding-top: var(--nav-h);
            font-family: 'Outfit', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--ink);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        img { display: block; max-width: 100%; }
        a { color: inherit; }
        button, input, select, textarea { font: inherit; color: inherit; }
        button { cursor: pointer; }
        :focus-visible { outline: 2px solid var(--gold); outline-offset: 2px; }
        ::selection { background: rgba(212, 163, 115, .3); }
        .sr-only {
            position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
            overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
        }

        /* ---------- Header / Navbar ---------- */
        .site-header {
            position: fixed;
            inset: 0 0 auto 0;
            height: var(--nav-h);
            z-index: 1000;
            background: rgba(255, 255, 255, .88);
            backdrop-filter: blur(14px) saturate(160%);
            -webkit-backdrop-filter: blur(14px) saturate(160%);
            border-bottom: 1px solid rgba(11, 41, 32, .07);
        }

        .navbar {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 16px;
            max-width: var(--container);
            height: 100%;
            margin: 0 auto;
            padding: 0 clamp(16px, 4vw, 32px);
        }

        .brand {
            justify-self: start;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.32rem;
            line-height: 1;
            letter-spacing: .1px;
            color: var(--green);
            text-decoration: none;
        }

        .brand i {
            color: var(--gold);
            font-size: 1.14rem;
            transform: rotate(-12deg);
        }

        .brand .brand-accent { color: var(--gold); }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 2px;
        }

        .nav-links a {
            position: relative;
            padding: 8px 14px;
            border-radius: 999px;
            color: #364B42;
            font-size: .92rem;
            font-weight: 500;
            text-decoration: none;
            transition: color .2s ease, background .2s ease;
        }

        .nav-links a:hover { color: var(--green); background: rgba(11, 41, 32, .05); }
        .nav-links a.is-active { color: var(--green); font-weight: 600; }
        .nav-links a.is-active::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 1px;
            width: 16px;
            height: 2px;
            border-radius: 2px;
            background: var(--gold);
            transform: translateX(-50%);
        }

        .nav-actions {
            justify-self: end;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .icon-btn {
            position: relative;
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            border: 1px solid transparent;
            color: var(--green);
            text-decoration: none;
            transition: background .2s ease, border-color .2s ease;
        }
        .icon-btn:hover { background: rgba(11, 41, 32, .05); border-color: var(--line); }

        .cart-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 999px;
            background: var(--gold);
            border: 2px solid #fff;
            color: #fff;
            font-size: .66rem;
            font-weight: 700;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .cart-badge[hidden] { display: none; }

        .btn-login {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 38px;
            padding: 0 16px;
            border-radius: 999px;
            background: var(--green);
            color: #fff;
            font-size: .88rem;
            font-weight: 600;
            text-decoration: none;
            transition: background .2s ease, transform .2s ease;
        }
        .btn-login:hover { background: var(--gold-deep); transform: translateY(-1px); }

        .user-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 38px;
            max-width: 190px;
            padding: 3px 12px 3px 4px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--green);
            font-size: .86rem;
            font-weight: 600;
            text-decoration: none;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        .user-chip:hover { border-color: var(--gold); box-shadow: 0 4px 14px rgba(11, 41, 32, .08); }
        .user-chip img { width: 30px; height: 30px; border-radius: 50%; object-fit: cover; flex: none; background: #EFF3EF; }
        .user-chip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .menu-toggle {
            display: none;
            width: 38px;
            height: 38px;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--green);
            font-size: .98rem;
            transition: background .2s ease, border-color .2s ease;
        }
        .menu-toggle:hover { background: rgba(11, 41, 32, .05); }

        /* ---------- Layout ---------- */
        main { flex: 1 0 auto; }
        .container {
            width: 100%;
            max-width: var(--container);
            margin: 0 auto;
            padding-inline: clamp(16px, 4vw, 32px);
        }

        .view-container {
            display: none;
            width: 100%;
            max-width: var(--container);
            margin: 0 auto;
            padding: clamp(26px, 4vw, 40px) clamp(16px, 4vw, 32px) clamp(48px, 6vw, 72px);
        }
        .view-container.active-view { display: block; animation: fadeUp .28s ease both; }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: none; }
        }

        /* ---------- Hero ---------- */
        .hero {
            position: relative;
            color: #fff;
            padding: clamp(38px, 6.5vh, 74px) 0;
            background:
                linear-gradient(100deg, rgba(8, 31, 24, .95) 0%, rgba(11, 41, 32, .84) 42%, rgba(11, 41, 32, .32) 100%),
                url('<?= $base_url ?>/image/hero4.jpg') center 58% / cover no-repeat;
            background-color: var(--green);
        }

        .hero-inner { max-width: 560px; }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-bottom: 13px;
            color: var(--gold-soft);
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .2em;
            text-transform: uppercase;
        }
        .hero-eyebrow::before { content: ''; width: 22px; height: 1px; background: var(--gold); }

        .hero h1 {
            margin: 0 0 13px;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: clamp(2.1rem, 4.6vw, 3.35rem);
            line-height: 1.08;
            letter-spacing: -.2px;
        }
        .hero h1 em { color: var(--gold); font-style: italic; }

        .hero p {
            margin: 0 0 22px;
            max-width: 440px;
            color: rgba(255, 255, 255, .82);
            font-size: clamp(.95rem, 1.3vw, 1.05rem);
            font-weight: 300;
            line-height: 1.65;
        }

        .hero-cta {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 42px;
            padding: 0 20px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .96);
            color: var(--green);
            font-size: .88rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 10px 24px rgba(0, 0, 0, .14);
            transition: background .2s ease, color .2s ease, transform .2s ease;
        }
        .hero-cta:hover { background: var(--gold); color: #fff; transform: translateY(-1px); }
        .hero-cta i { font-size: .76rem; }

        /* ---------- Search & filters ---------- */
        .search-filter-section {
            background: #fff;
            border-bottom: 1px solid var(--line);
            padding: 16px 0 13px;
        }

        .filter-top { display: flex; align-items: center; gap: 10px; }

        .search-box { position: relative; flex: 1; display: flex; align-items: center; }
        .search-box > i {
            position: absolute;
            left: 16px;
            color: var(--muted);
            font-size: .9rem;
            pointer-events: none;
        }
        .search-box input {
            width: 100%;
            height: 46px;
            padding: 0 48px 0 42px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: #F7F9F7;
            font-size: .94rem;
            outline: none;
            -webkit-appearance: none;
            appearance: none;
            transition: border-color .2s ease, background .2s ease, box-shadow .2s ease;
        }
        .search-box input::placeholder { color: #8A9893; }
        .search-box input:focus {
            background: #fff;
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(212, 163, 115, .16);
        }
        .search-box input::-webkit-search-cancel-button { -webkit-appearance: none; }

        .search-submit {
            position: absolute;
            right: 5px;
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 50%;
            background: var(--green);
            color: #fff;
            font-size: .8rem;
            transition: background .2s ease;
        }
        .search-submit:hover { background: var(--gold-deep); }

        .sort-box { position: relative; flex: none; }
        .sort-box .sort-ico {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
            font-size: .76rem;
            pointer-events: none;
        }
        .sort-box select {
            height: 46px;
            max-width: 210px;
            padding: 0 38px 0 40px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            font-size: .86rem;
            font-weight: 500;
            cursor: pointer;
            outline: none;
            -webkit-appearance: none;
            appearance: none;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        .sort-box select:hover { border-color: #C9D5CD; }
        .sort-box select:focus { border-color: var(--gold); box-shadow: 0 0 0 4px rgba(212, 163, 115, .16); }
        .sort-box::after {
            content: '';
            position: absolute;
            right: 17px;
            top: 50%;
            width: 7px;
            height: 7px;
            border-right: 1.6px solid var(--muted);
            border-bottom: 1.6px solid var(--muted);
            transform: translateY(-65%) rotate(45deg);
            pointer-events: none;
        }

        .filter-scroll {
            display: flex;
            gap: 8px;
            margin-top: 13px;
            padding: 2px 2px 4px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .filter-scroll::-webkit-scrollbar { display: none; }

        /* From small tablets up, show every category instead of clipping the row. */
        @media (min-width: 641px) {
            .filter-scroll {
                flex-wrap: wrap;
                overflow-x: visible;
                padding-bottom: 0;
            }
        }

        /* Keep all category pills on one line on 17" / 1024-1100px desktops. */
        @media (min-width: 861px) and (max-width: 1150px) {
            .cat-btn {
                padding: 0 13px;
                font-size: .8rem;
            }
        }

        .cat-btn {
            flex: none;
            display: inline-flex;
            align-items: center;
            height: 36px;
            padding: 0 16px;
            border-radius: 999px;
            border: 1px solid var(--line);
            background: #fff;
            color: #44564D;
            font-size: .84rem;
            font-weight: 500;
            white-space: nowrap;
            text-decoration: none;
            transition: background .2s ease, color .2s ease, border-color .2s ease;
        }
        .cat-btn:hover { border-color: var(--green); color: var(--green); }
        .cat-btn.active { background: var(--green); border-color: var(--green); color: #fff; font-weight: 600; }

        /* ---------- Results heading ---------- */
        #products { scroll-margin-top: calc(var(--nav-h) + 14px); }

        .results-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }
        .results-head h2 {
            margin: 0;
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.5rem, 2.4vw, 1.95rem);
            letter-spacing: -.2px;
        }
        .results-meta { color: var(--muted); font-size: .86rem; }

        /* ---------- Product grid & cards ---------- */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 18px;
        }

        .card {
            position: relative;
            display: flex;
            flex-direction: column;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: var(--radius);
            padding: 10px;
            box-shadow: 0 1px 2px rgba(11, 41, 32, .03);
            transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
        }
        .card:hover {
            transform: translateY(-4px);
            border-color: rgba(212, 163, 115, .55);
            box-shadow: var(--shadow-lg);
        }

        .card-media {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            border-radius: 12px;
            overflow: hidden;
            background: #F1F4F1;
        }
        .card-img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s ease; }
        .card:hover .card-img { transform: scale(1.04); }
        .card-img.is-out { filter: grayscale(1); opacity: .75; }

        .stock-badge {
            position: absolute;
            top: 8px;
            right: 8px;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 9px;
            border-radius: 999px;
            color: #fff;
            font-size: .67rem;
            font-weight: 600;
            line-height: 1;
            background: rgba(11, 41, 32, .78);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, .12);
        }
        .stock-badge i { font-size: .64rem; }
        .stock-badge.in { background: rgba(26, 128, 84, .94); }
        .stock-badge.low { background: rgba(217, 119, 6, .95); }
        .stock-badge.out { background: rgba(190, 54, 54, .94); }

        .out-overlay {
            position: absolute;
            inset: 0;
            z-index: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            background: rgba(8, 25, 19, .5);
            color: #fff;
            font-size: .76rem;
            font-weight: 600;
            letter-spacing: .05em;
            text-transform: uppercase;
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
        }
        .out-overlay i { font-size: 1.25rem; opacity: .9; }

        .card-body { display: flex; flex-direction: column; flex: 1; padding: 12px 6px 6px; }

        .farmer-link {
            align-self: flex-start;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            max-width: 100%;
            margin: 0 0 6px;
            padding: 0;
            border: 0;
            background: none;
            color: var(--gold-deep);
            font-size: .76rem;
            font-weight: 600;
            text-align: left;
        }
        .farmer-link i { flex: none; font-size: .72rem; }
        .farmer-link span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .farmer-link:hover { color: var(--green); text-decoration: underline; }

        .card-title {
            margin: 0 0 2px;
            font-family: 'Playfair Display', serif;
            font-size: 1.08rem;
            font-weight: 700;
            line-height: 1.28;
            color: var(--ink);
            overflow-wrap: anywhere;
        }
        .card-cat { margin: 0; color: var(--muted); font-size: .78rem; }

        .product-rating { display: flex; align-items: center; gap: 2px; margin-top: 6px; color: #E8A317; font-size: .7rem; }
        .product-rating span { margin-left: 4px; color: var(--muted); font-size: .72rem; }

        .card-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px 10px;
            margin: 8px 0 10px;
            color: var(--muted);
            font-size: .72rem;
        }
        .meta-line { display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
        .meta-line i { color: var(--gold-deep); font-size: .66rem; }

        .card-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-top: auto;
            padding-top: 10px;
            border-top: 1px dashed var(--line);
        }
        .price-wrap { display: flex; flex-direction: column; min-width: 0; line-height: 1.2; }
        .price { color: var(--green); font-size: 1.08rem; font-weight: 700; letter-spacing: -.01em; white-space: nowrap; }
        .price small { color: var(--muted); font-size: .67rem; font-weight: 600; letter-spacing: .02em; }
        .unit { max-width: 130px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--muted); font-size: .72rem; }

        .btn-add {
            flex: none;
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 12px;
            background: var(--green);
            color: #fff;
            font-size: .86rem;
            transition: background .2s ease, transform .2s ease;
        }
        .btn-add:hover:not(:disabled) { background: var(--gold-deep); transform: translateY(-1px); }
        .btn-add:disabled { background: #D9E0DB; color: #9AA8A1; cursor: not-allowed; }
        .btn-add.is-added { background: #1A8054; }

        /* ---------- Shared buttons / empty states ---------- */
        .btn-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 42px;
            padding: 0 20px;
            border: 0;
            border-radius: 999px;
            background: var(--green);
            color: #fff;
            font-size: .88rem;
            font-weight: 600;
            text-decoration: none;
            transition: background .2s ease, transform .2s ease, opacity .2s ease;
        }
        .btn-pill:hover { background: var(--gold-deep); transform: translateY(-1px); }
        .btn-pill.gold { background: var(--gold); }
        .btn-pill.gold:hover { background: var(--gold-deep); }
        .btn-pill:disabled { opacity: .5; cursor: not-allowed; transform: none; }
        .btn-block { width: 100%; }

        .empty-state {
            grid-column: 1 / -1;
            padding: 54px 24px;
            border: 1px dashed #D6E0D9;
            border-radius: var(--radius);
            background: #fff;
            color: var(--muted);
            text-align: center;
        }
        .empty-state > i { display: block; margin-bottom: 12px; color: var(--gold); font-size: 2.1rem; }
        .empty-state h3 { margin: 0 0 6px; font-family: 'Playfair Display', serif; font-size: 1.35rem; color: var(--ink); }
        .empty-state p { margin: 0 0 18px; font-size: .92rem; }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 38px;
            padding: 0 16px;
            margin-bottom: 18px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
            color: var(--ink);
            font-size: .85rem;
            font-weight: 500;
            text-decoration: none;
            transition: border-color .2s ease, color .2s ease, transform .2s ease;
        }
        .back-link:hover { border-color: var(--green); color: var(--green); transform: translateX(-2px); }

        .section-heading {
            margin: 0 0 16px;
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.25rem, 2vw, 1.5rem);
        }

        /* ---------- Farmer profile ---------- */
        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 26px;
            padding: clamp(18px, 3vw, 28px);
            border: 1px solid var(--line);
            border-radius: 22px;
            background: #fff;
            box-shadow: var(--shadow-sm);
        }
        .avatar-lg {
            flex: none;
            width: 88px;
            height: 88px;
            border-radius: 50%;
            border: 3px solid #fff;
            object-fit: cover;
            background: #EFF3EF;
            box-shadow: 0 0 0 2px var(--gold);
        }
        .profile-info { min-width: 0; }
        .profile-name {
            margin: 0 0 4px;
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.4rem, 2.5vw, 1.85rem);
            line-height: 1.2;
        }
        .profile-loc {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            margin: 0 0 6px;
            color: var(--muted);
            font-size: .86rem;
        }
        .profile-loc i { color: var(--gold-deep); }
        .profile-rating { display: flex; align-items: center; gap: 2px; color: #E8A317; font-size: .82rem; }
        .profile-rating span { margin-left: 6px; color: var(--muted); font-size: .78rem; }
        .profile-count {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #F1F5F1;
            color: var(--muted);
            font-size: .76rem;
            font-weight: 500;
        }

        /* ---------- Reviews ---------- */
        .reviews-section { margin-top: 44px; padding-top: 30px; border-top: 1px solid var(--line); }
        .review-list { display: flex; flex-direction: column; gap: 12px; }
        .review-card { padding: 16px 18px; border: 1px solid var(--line); border-radius: 16px; background: #fff; }
        .review-head { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
        .review-avatar { flex: none; width: 36px; height: 36px; border-radius: 50%; object-fit: cover; background: #EFF3EF; }
        .review-name { font-size: .88rem; font-weight: 600; line-height: 1.2; }
        .review-stars { display: flex; gap: 2px; margin-top: 2px; color: #E8A317; font-size: .68rem; }
        .review-date { margin-left: auto; color: var(--muted); font-size: .74rem; white-space: nowrap; }
        .review-text { margin: 0; color: #3E5248; font-size: .9rem; line-height: 1.65; white-space: pre-line; overflow-wrap: anywhere; }
        .review-empty {
            padding: 28px;
            border: 1px dashed #D6E0D9;
            border-radius: 16px;
            background: #fff;
            color: var(--muted);
            font-size: .9rem;
            text-align: center;
        }
        .review-empty i { display: block; margin-bottom: 8px; color: var(--gold); font-size: 1.7rem; }

        .review-form-card {
            margin-top: 18px;
            padding: clamp(18px, 3vw, 24px);
            border: 1px solid var(--line);
            border-radius: 18px;
            background: #fff;
            box-shadow: var(--shadow-sm);
        }
        .review-form-card h3 { margin: 0 0 14px; font-family: 'Playfair Display', serif; font-size: 1.15rem; }

        .field-group { margin-bottom: 14px; }
        .field-label { display: block; margin: 0 0 6px; color: #44564D; font-size: .8rem; font-weight: 600; }
        .field-control {
            width: 100%;
            min-height: 44px;
            padding: 10px 14px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #F9FBF9;
            color: var(--ink);
            font-size: .9rem;
            outline: none;
            transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
        }
        .field-control::placeholder { color: #8A9893; }
        .field-control:focus { background: #fff; border-color: var(--gold); box-shadow: 0 0 0 4px rgba(212, 163, 115, .16); }
        textarea.field-control { min-height: 110px; line-height: 1.55; resize: vertical; }
        select.field-control { cursor: pointer; }
        input[readonly].field-control { background: #F3F6F3; color: #54665D; }

        .star-input { display: flex; gap: 4px; }
        .star-input i {
            padding: 2px;
            color: #D5DDD8;
            font-size: 1.5rem;
            cursor: pointer;
            transition: color .15s ease, transform .15s ease;
        }
        .star-input i:hover { transform: scale(1.12); color: #E8A317; }
        .star-input i.active-star { color: #E8A317; }

        /* ---------- Simple pages (contact / about) ---------- */
        .page-card {
            max-width: 640px;
            margin: 0 auto;
            padding: clamp(22px, 4vw, 38px);
            border: 1px solid var(--line);
            border-radius: 24px;
            background: #fff;
            box-shadow: var(--shadow-sm);
        }
        .page-card.narrow { max-width: 860px; }

        .page-head { margin-bottom: 22px; text-align: center; }
        .page-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            margin: 0 auto 12px;
            border-radius: 50%;
            background: rgba(212, 163, 115, .15);
            color: var(--gold-deep);
            font-size: 1.12rem;
        }
        .page-head h1 { margin: 0 0 8px; font-family: 'Playfair Display', serif; font-size: clamp(1.5rem, 3vw, 1.95rem); }
        .page-head p { margin: 0; color: var(--muted); font-size: .9rem; line-height: 1.65; }
        .page-head p [lang="my"] { display: inline-block; margin-top: 4px; }

        .form-group { margin-bottom: 12px; }
        .form-alert {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-bottom: 16px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: .86rem;
            line-height: 1.5;
        }
        .form-alert i { margin-top: 2px; }
        .form-alert.success { background: #ECF7F1; border: 1px solid #CDE8D9; color: #14653F; }
        .form-alert.error { background: #FDEEEE; border: 1px solid #F3D2D2; color: #9B2C2C; }
        .form-note { margin: 14px 0 0; color: var(--muted); font-size: .84rem; text-align: center; }
        .form-note a { color: var(--gold-deep); font-weight: 600; text-decoration: none; }
        .form-note a:hover { text-decoration: underline; }

        .about-copy p { margin: 0 0 15px; color: #3E5248; font-size: .95rem; line-height: 1.85; }
        .about-copy .my-text { display: block; margin-top: 4px; color: var(--muted); font-size: .9rem; line-height: 1.9; }

        .about-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 12px;
            margin-top: 24px;
        }
        .about-tile {
            padding: 18px 16px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #F7F9F7;
            text-align: center;
            transition: transform .2s ease, border-color .2s ease;
        }
        .about-tile:hover { transform: translateY(-3px); border-color: rgba(212, 163, 115, .6); }
        .about-tile i { display: block; margin-bottom: 8px; color: var(--gold-deep); font-size: 1.22rem; }
        .about-tile h3 { margin: 0 0 6px; font-family: 'Playfair Display', serif; font-size: 1.02rem; }
        .about-tile p { margin: 0; color: var(--muted); font-size: .82rem; line-height: 1.6; }
        .about-tile p span { display: block; margin-top: 3px; }

        /* ---------- Footer (minimal) ---------- */
        .site-footer { background: var(--green); color: #fff; }
        .footer-inner { max-width: var(--container); margin: 0 auto; padding: 22px clamp(16px, 4vw, 32px) 18px; }
        .footer-top { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
        .footer-brand {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 1.12rem;
            color: #fff;
            text-decoration: none;
        }
        .footer-brand i { color: var(--gold); font-size: .95rem; }
        .footer-brand .brand-accent { color: var(--gold); }
        .footer-nav { display: flex; align-items: center; flex-wrap: wrap; gap: 20px; }
        .footer-nav a { color: rgba(255, 255, 255, .72); font-size: .82rem; text-decoration: none; transition: color .2s ease; }
        .footer-nav a:hover { color: var(--gold); }
        .footer-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px 14px;
            flex-wrap: wrap;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid rgba(255, 255, 255, .09);
            color: rgba(255, 255, 255, .5);
            font-size: .74rem;
        }

        /* ---------- Toast + modal ---------- */
        .toast-host {
            position: fixed;
            top: calc(var(--nav-h) + 12px);
            left: 50%;
            z-index: 3000;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            width: max-content;
            max-width: calc(100vw - 24px);
            transform: translateX(-50%);
            pointer-events: none;
        }
        .toast {
            display: flex;
            align-items: center;
            gap: 9px;
            max-width: 100%;
            padding: 11px 16px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: #fff;
            color: var(--ink);
            font-size: .86rem;
            font-weight: 500;
            box-shadow: var(--shadow-lg);
            opacity: 0;
            transform: translateY(-8px);
            transition: opacity .22s ease, transform .22s ease;
        }
        .toast.show { opacity: 1; transform: none; }
        .toast i { flex: none; font-size: .96rem; }
        .toast.success i { color: #1A8054; }
        .toast.error i { color: #C0392B; }
        .toast.info i { color: var(--gold-deep); }

        .modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 2500;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(8, 25, 19, .48);
            backdrop-filter: blur(3px);
            -webkit-backdrop-filter: blur(3px);
            opacity: 0;
            transition: opacity .18s ease;
        }
        .modal-backdrop.open { opacity: 1; }
        .modal-card {
            width: 100%;
            max-width: 360px;
            padding: 26px 24px 22px;
            border-radius: 22px;
            background: #fff;
            text-align: center;
            box-shadow: 0 24px 60px rgba(8, 25, 19, .28);
            transform: translateY(10px) scale(.98);
            transition: transform .18s ease;
        }
        .modal-backdrop.open .modal-card { transform: none; }
        .modal-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            margin: 0 auto 12px;
            border-radius: 50%;
            background: rgba(212, 163, 115, .16);
            color: var(--gold-deep);
            font-size: 1.02rem;
        }
        .modal-card h3 { margin: 0 0 6px; font-family: 'Playfair Display', serif; font-size: 1.25rem; }
        .modal-card p { margin: 0 0 18px; color: var(--muted); font-size: .88rem; line-height: 1.6; }
        .modal-actions { display: flex; gap: 8px; }
        .modal-actions button {
            flex: 1;
            height: 42px;
            border: 0;
            border-radius: 999px;
            font-size: .86rem;
            font-weight: 600;
            transition: background .2s ease;
        }
        .modal-actions .btn-ghost { border: 1px solid var(--line); background: #fff; color: var(--ink); }
        .modal-actions .btn-ghost:hover { background: #F5F8F5; }
        .modal-actions .btn-primary { background: var(--green); color: #fff; }
        .modal-actions .btn-primary:hover { background: var(--gold-deep); }

        /* ---------- Responsive ---------- */
        @media (max-width: 860px) {
            :root { --nav-h: 58px; }

            .navbar { display: flex; justify-content: space-between; gap: 10px; }
            .menu-toggle { display: inline-flex; }

            .nav-links {
                position: absolute;
                top: calc(100% + 8px);
                left: clamp(10px, 3vw, 16px);
                right: clamp(10px, 3vw, 16px);
                flex-direction: column;
                align-items: stretch;
                gap: 2px;
                padding: 8px;
                border: 1px solid var(--line);
                border-radius: 16px;
                background: #fff;
                box-shadow: var(--shadow-lg);
                opacity: 0;
                visibility: hidden;
                transform: translateY(-8px);
                transition: opacity .2s ease, transform .2s ease, visibility .2s;
            }
            .nav-links.open { opacity: 1; visibility: visible; transform: translateY(0); }
            .nav-links a { padding: 13px 14px; border-radius: 10px; font-size: .95rem; }
            .nav-links a.is-active { background: rgba(11, 41, 32, .05); }
            .nav-links a.is-active::after { display: none; }
        }

        @media (max-width: 640px) {
            .hero { padding: 44px 0 46px; background-position: center 62%; }
            .hero p { max-width: 360px; }
            .filter-top { flex-direction: column; align-items: stretch; gap: 8px; }
            .sort-box select { width: 100%; max-width: none; }
            .results-head { margin-bottom: 14px; }

            .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
            .card { padding: 7px; border-radius: 15px; }
            .card-media { border-radius: 10px; }
            .card-body { padding: 9px 3px 3px; }
            .card-title { font-size: .96rem; }
            .farmer-link { margin-bottom: 4px; font-size: .72rem; }
            .card-cat { font-size: .72rem; }
            .card-meta { gap: 4px 8px; margin: 6px 0 8px; font-size: .68rem; }
            .card-foot { gap: 6px; padding-top: 8px; }
            .price { font-size: .98rem; }
            .unit { max-width: 96px; font-size: .68rem; }
            .btn-add { width: 34px; height: 34px; border-radius: 10px; font-size: .8rem; }
            .stock-badge { top: 6px; right: 6px; padding: 4px 7px; font-size: .62rem; }
            .stock-badge i { display: none; }

            .user-chip { max-width: 44px; padding: 3px; border-color: transparent; }
            .user-chip:hover { border-color: transparent; box-shadow: none; }
            .user-chip span { display: none; }
            .btn-login { height: 36px; padding: 0 13px; font-size: .84rem; }
            .icon-btn, .menu-toggle { width: 36px; height: 36px; }

            .profile-header { gap: 14px; padding: 16px; border-radius: 18px; }
            .avatar-lg { width: 68px; height: 68px; }
            .about-grid { grid-template-columns: 1fr; }
            .page-card { border-radius: 18px; }
            .review-date { font-size: .68rem; }
        }

        @media (max-width: 420px) {
            .brand { font-size: 1.18rem; gap: 6px; }
            .brand i { font-size: 1.02rem; }
            .nav-actions { gap: 4px; }
            .footer-top { flex-direction: column; text-align: center; }
            .footer-nav { gap: 16px; }
            .footer-bottom { flex-direction: column; text-align: center; gap: 3px; }
        }

        /* Short viewports: phones in landscape and 17" monitors with small browser windows. */
        @media (max-height: 600px) {
            .hero { padding: 26px 0 30px; }
            .hero h1 { font-size: clamp(1.85rem, 4.2vw, 2.75rem); }
            .hero p { margin-bottom: 16px; }
            .hero-eyebrow { margin-bottom: 8px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>

<body class="view-<?= htmlspecialchars($view) ?>">

    <header class="site-header">
        <nav class="navbar" aria-label="Main navigation">
            <a href="<?= $base_url ?>/marketplace" class="brand" aria-label="AgriLink Marketplace">
                <i class="fa-solid fa-leaf" aria-hidden="true"></i>Agri<span class="brand-accent">Link</span>
            </a>

            <div class="nav-links" id="navMenu">
                <a href="<?= $base_url ?>/marketplace" class="<?= $view === 'marketplace' ? 'is-active' : '' ?>"<?= $view === 'marketplace' ? ' aria-current="page"' : '' ?>>Marketplace</a>
                <a href="<?= $base_url ?>/marketplace?view=contact" class="<?= $view === 'contact' ? 'is-active' : '' ?>"<?= $view === 'contact' ? ' aria-current="page"' : '' ?>>Contact Us</a>
                <a href="<?= $base_url ?>/marketplace?view=about" class="<?= $view === 'about' ? 'is-active' : '' ?>"<?= $view === 'about' ? ' aria-current="page"' : '' ?>>About</a>
            </div>

            <div class="nav-actions">
                <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'customer'): ?>
                    <a href="<?= $base_url ?>/customer/cart" class="icon-btn" aria-label="Shopping cart">
                        <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
                        <span class="cart-badge" id="navCartCount"<?= $cartCount > 0 ? '' : ' hidden' ?>><?= $cartCount ?></span>
                    </a>
                <?php endif; ?>

                <?php if (isset($_SESSION['user_id']) && $currentUser): ?>
                    <?php
                    $role = $_SESSION['role'] ?? 'customer';
                    $dashboardPath = $role === 'farmer' ? '/farmer/dashboard' : ($role === 'admin' ? '/admin/dashboard' : '/customer/dashboard');
                    ?>
                    <a href="<?= $base_url . $dashboardPath ?>" class="user-chip" title="Go to dashboard">
                        <img src="<?= htmlspecialchars($profileUrl($currentUser['profile_image'] ?? null), ENT_QUOTES, 'UTF-8') ?>" alt="" onerror="this.onerror=null;this.src='<?= $placeholderProfile ?>'">
                        <span><?= htmlspecialchars((string)($currentUser['name'] ?? 'Account')) ?></span>
                    </a>
                <?php else: ?>
                    <a href="<?= $base_url ?>/auth/login" class="btn-login">
                        <i class="fa-regular fa-user" aria-hidden="true"></i><span>Login</span>
                    </a>
                <?php endif; ?>

                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-controls="navMenu" aria-expanded="false">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
            </div>
        </nav>
    </header>

    <main>
        <?php if ($view === 'marketplace'): ?>
        <div id="header-wrapper">
            <section class="hero">
                <div class="container">
                    <div class="hero-inner">
                        <span class="hero-eyebrow">Direct from source</span>
                        <h1>Fresh <em>Produce</em>.<br>Verified Farmers.</h1>
                        <p>Myanmar's most trusted marketplace for natural and organic harvests.</p>
                        <a href="#products" class="hero-cta">Browse products <i class="fa-solid fa-arrow-down" aria-hidden="true"></i></a>
                    </div>
                </div>
            </section>

            <section class="search-filter-section" aria-label="Search and filter products">
                <div class="container">
                    <form method="GET" action="<?= $base_url ?>/marketplace" class="filter-top" id="searchForm" role="search">
                        <div class="search-box">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" name="search" id="searchInput" placeholder="Search for rice, beans, fruits..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" autocomplete="off" aria-label="Search products">
                            <button type="submit" class="search-submit" aria-label="Search" title="Search">
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </button>
                        </div>
                        <?php if ($categoryId): ?>
                            <input type="hidden" name="category" value="<?= (int)$categoryId ?>">
                        <?php endif; ?>
                        <div class="sort-box">
                            <i class="fa-solid fa-arrow-down-wide-short sort-ico" aria-hidden="true"></i>
                            <label for="sortSelect" class="sr-only">Sort products</label>
                            <select id="sortSelect" name="sort">
                                <?php foreach ($allowedSorts as $sortKey => $sortLabel): ?>
                                    <option value="<?= htmlspecialchars($sortKey) ?>"<?= $sort === $sortKey ? ' selected' : '' ?>><?= htmlspecialchars($sortLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>

                    <div class="filter-scroll" role="navigation" aria-label="Product categories">
                        <a href="<?= htmlspecialchars($allItemsHref) ?>" class="cat-btn<?= !$categoryId ? ' active' : '' ?>"<?= !$categoryId ? ' aria-current="true"' : '' ?>>All Items</a>
                        <?php foreach ($categories as $cat): ?>
                            <?php
                            $catParams = ['category' => (int)$cat['categories_id']];
                            if ($search !== '') {
                                $catParams['search'] = $search;
                            }
                            if ($sort !== 'newest') {
                                $catParams['sort'] = $sort;
                            }
                            $catHref = $base_url . '/marketplace?' . http_build_query($catParams);
                            $isActive = $categoryId === (int)$cat['categories_id'];
                            ?>
                            <a href="<?= htmlspecialchars($catHref) ?>" class="cat-btn<?= $isActive ? ' active' : '' ?>"<?= $isActive ? ' aria-current="true"' : '' ?>><?= htmlspecialchars((string)$cat['categories_name']) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>

        <!-- MARKETPLACE VIEW -->
        <section id="marketplace-view" class="view-container<?= $activeClass('marketplace') ?>" aria-label="Marketplace products">
            <div id="products" class="results-head">
                <h2>Marketplace</h2>
                <span class="results-meta">
                    <?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?><?php if ($search !== ''): ?> for &ldquo;<?= htmlspecialchars($search) ?>&rdquo;<?php endif; ?>
                </span>
            </div>

            <div class="grid">
                <?php if (empty($products)): ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-seedling" aria-hidden="true"></i>
                        <h3>No products found</h3>
                        <p>Try adjusting your search or filter to find what you are looking for.</p>
                        <a href="<?= $base_url ?>/marketplace" class="btn-pill"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i>Clear filters</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $product) { $renderProductCard($product, 'marketplace'); } ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- FARMER PROFILE VIEW -->
        <section id="farmer-account-view" class="view-container<?= $activeClass('farmer') ?>" aria-label="Farmer profile">
            <?php if ($farmerProfile): ?>
                <a href="<?= $base_url ?>/marketplace" class="back-link"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Back to Marketplace</a>

                <div class="profile-header">
                    <img src="<?= htmlspecialchars($profileUrl($farmerProfile['profile_image'] ?? null), ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars((string)$farmerProfile['name'], ENT_QUOTES, 'UTF-8') ?>" class="avatar-lg"
                         onerror="this.onerror=null;this.src='<?= $placeholderProfile ?>'">
                    <div class="profile-info">
                        <h1 class="profile-name"><?= htmlspecialchars((string)$farmerProfile['name']) ?></h1>
                        <p class="profile-loc">
                            <i class="fa-solid fa-location-dot" aria-hidden="true"></i><?= htmlspecialchars((string)($farmerProfile['address'] ?: 'Myanmar')) ?>
                        </p>
                        <?php if (!empty($farmerProfile['rating']) && (float)$farmerProfile['rating'] > 0): ?>
                            <div class="profile-rating" aria-label="Farmer rating <?= number_format((float)$farmerProfile['rating'], 1) ?> out of 5">
                                <?php for ($i = 1; $i <= 5; $i++): ?><i class="fa-<?= $i <= round((float)$farmerProfile['rating']) ? 'solid' : 'regular' ?> fa-star" aria-hidden="true"></i><?php endfor; ?>
                                <span><?= number_format((float)$farmerProfile['rating'], 1) ?> rating</span>
                            </div>
                        <?php endif; ?>
                        <span class="profile-count"><i class="fa-solid fa-box" aria-hidden="true"></i><?= count($farmerProducts) ?> product<?= count($farmerProducts) === 1 ? '' : 's' ?></span>
                    </div>
                </div>

                <h2 class="section-heading">Products from this farmer</h2>
                <div class="grid">
                    <?php if (empty($farmerProducts)): ?>
                        <div class="empty-state">
                            <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                            <h3>No products yet</h3>
                            <p>This farmer hasn't added any products.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($farmerProducts as $product) { $renderProductCard($product, 'farmer'); } ?>
                    <?php endif; ?>
                </div>

                <div class="reviews-section">
                    <h2 class="section-heading">Customer Reviews</h2>

                    <?php if (empty($farmerReviews)): ?>
                        <div class="review-empty"><i class="fa-regular fa-star" aria-hidden="true"></i>No reviews yet. Be the first to review!</div>
                    <?php else: ?>
                        <div class="review-list">
                            <?php foreach ($farmerReviews as $review): ?>
                                <article class="review-card">
                                    <div class="review-head">
                                        <img class="review-avatar" src="<?= htmlspecialchars($profileUrl($review['profile_image'] ?? null), ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" onerror="this.onerror=null;this.src='<?= $placeholderProfile ?>'">
                                        <div>
                                            <div class="review-name"><?= htmlspecialchars((string)$review['customer_name']) ?></div>
                                            <div class="review-stars" aria-label="<?= (int)$review['rating'] ?> out of 5 stars">
                                                <?php for ($i = 1; $i <= 5; $i++): ?><i class="fa-<?= $i <= (int)$review['rating'] ? 'solid' : 'regular' ?> fa-star" aria-hidden="true"></i><?php endfor; ?>
                                            </div>
                                        </div>
                                        <time class="review-date" datetime="<?= htmlspecialchars((string)$review['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= date('M j, Y', strtotime((string)$review['created_at'])) ?></time>
                                    </div>
                                    <p class="review-text"><?= htmlspecialchars((string)$review['comment']) ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'customer'): ?>
                        <div class="review-form-card">
                            <h3>Leave a Review</h3>
                            <?php if (empty($farmerProducts)): ?>
                                <p class="review-empty">This farmer has no products to review yet.</p>
                            <?php else: ?>
                                <div class="field-group">
                                    <label class="field-label" for="reviewProduct">Which product are you reviewing?</label>
                                    <select id="reviewProduct" class="field-control">
                                        <?php foreach ($farmerProducts as $fp): ?>
                                            <option value="<?= (int)$fp['id'] ?>"><?= htmlspecialchars((string)$fp['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="field-group">
                                    <span class="field-label" id="ratingLabel">Rate your experience</span>
                                    <div class="star-input" id="reviewStarContainer" role="group" aria-labelledby="ratingLabel">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fa-regular fa-star" role="button" tabindex="0" aria-label="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>" data-value="<?= $i ?>" onclick="rateStar(this, <?= $i ?>)"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <div class="field-group">
                                    <label class="field-label" for="reviewComment">Your review</label>
                                    <textarea id="reviewComment" class="field-control" rows="4" placeholder="Tell us about your purchase..."></textarea>
                                </div>
                                <button type="button" class="btn-pill gold" id="reviewSubmitBtn" onclick="submitReview(<?= (int)$farmerProfile['id'] ?>)">
                                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>Post Review
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-user-slash" aria-hidden="true"></i>
                    <h3>Farmer not found</h3>
                    <p>This farm profile is unavailable or no longer active.</p>
                    <a href="<?= $base_url ?>/marketplace" class="btn-pill"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Back to Marketplace</a>
                </div>
            <?php endif; ?>
        </section>

        <!-- CONTACT VIEW -->
        <section id="contact-view" class="view-container<?= $activeClass('contact') ?>" aria-label="Contact support">
            <div class="page-card">
                <div class="page-head">
                    <div class="page-icon"><i class="fa-solid fa-headset" aria-hidden="true"></i></div>
                    <h1>Contact Support</h1>
                    <p>
                        Our team will respond to your message within 48 hours.
                        <span lang="my">ကျွန်ုပ်တို့၏ အဖွဲ့သည် သင်ပေးပို့သော စာကို ၄၈ နာရီအတွင်း တုံ့ပြန်ပေးပါမည်။</span>
                    </p>
                </div>

                <?php if ($messageSent): ?>
                    <div class="form-alert success" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>Your message has been sent. Thank you for reaching out!</span></div>
                <?php elseif ($errorMsg !== ''): ?>
                    <div class="form-alert error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span><?= htmlspecialchars($errorMsg) ?></span></div>
                <?php endif; ?>

                <form method="POST" action="<?= $base_url ?>/marketplace?view=contact">
                    <div class="form-group">
                        <input class="field-control" type="text" placeholder="Your Name" aria-label="Your name" value="<?= htmlspecialchars((string)($user['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $user ? 'readonly' : '' ?> autocomplete="name">
                    </div>
                    <div class="form-group">
                        <input class="field-control" type="email" placeholder="Your Email" aria-label="Your email" value="<?= htmlspecialchars((string)($user['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $user ? 'readonly' : '' ?> autocomplete="email">
                    </div>
                    <div class="form-group">
                        <input class="field-control" type="text" placeholder="Phone Number" aria-label="Phone number" value="<?= htmlspecialchars((string)($user['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" <?= $user ? 'readonly' : '' ?> autocomplete="tel">
                    </div>
                    <div class="form-group">
                        <textarea class="field-control" name="message" placeholder="How can we help?" aria-label="Your message" rows="5" required><?= htmlspecialchars((string)($_POST['message'] ?? '')) ?></textarea>
                    </div>
                    <button class="btn-pill gold btn-block" type="submit" <?= !$user ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i><?= $user ? 'Send Message' : 'Login to Send a Message' ?>
                    </button>
                    <?php if (!$user): ?>
                        <p class="form-note">Please <a href="<?= $base_url ?>/auth/login">login</a> to send a message.</p>
                    <?php endif; ?>
                </form>
            </div>
        </section>

        <!-- ABOUT VIEW -->
        <section id="about-view" class="view-container<?= $activeClass('about') ?>" aria-label="About AgriLink">
            <div class="page-card narrow">
                <div class="page-head">
                    <div class="page-icon"><i class="fa-solid fa-seedling" aria-hidden="true"></i></div>
                    <h1>About AgriLink</h1>
                    <p lang="my">AgriLink အကြောင်း</p>
                </div>

                <div class="about-copy">
                    <p>
                        <strong>AgriLink</strong> is Myanmar’s modern digital marketplace connecting local farmers directly with consumers.
                        <span lang="my" class="my-text">AgriLink သည် ဒေသခံလယ်သမားများနှင့် ဝယ်ယူသူများကို တိုက်ရိုက်ချိတ်ဆက်ပေးသော ခေတ်မီ ဒစ်ဂျစ်တယ် စျေးကွက်တစ်ခုဖြစ်ပါသည်။</span>
                    </p>
                    <p>
                        Founded in 2026, our mission is to ensure fair pricing for farmers and deliver the freshest produce to customers.
                        <span lang="my" class="my-text">၂၀၂၆ ခုနှစ်တွင် တည်ထောင်ခဲ့ပြီး လယ်သမားများအတွက် တရားမျှတသော စျေးနှုန်းရရှိစေရန်နှင့် သုံးစွဲသူများအတွက် အလတ်ဆတ်ဆုံး ထုတ်ကုန်များ ပေးဆောင်ရန် ရည်ရွယ်ပါသည်။</span>
                    </p>
                </div>

                <div class="about-grid">
                    <div class="about-tile">
                        <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                        <h3>Direct Delivery</h3>
                        <p>Farm to table within 3–5 days.<span lang="my">လယ်ယာမှ အိမ်တိုင်အရောက် ၃–၅ ရက်အတွင်း</span></p>
                    </div>
                    <div class="about-tile">
                        <i class="fa-solid fa-shield-heart" aria-hidden="true"></i>
                        <h3>Verified Farmers</h3>
                        <p>Certified and trusted local suppliers.<span lang="my">အတည်ပြုထားသော ယုံကြည်စိတ်ချရသည့် လယ်သမားများ</span></p>
                    </div>
                    <div class="about-tile">
                        <i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i>
                        <h3>Support Local</h3>
                        <p>Empowering Myanmar farmers.<span lang="my">မြန်မာလယ်သမားများ၏ ဖွံ့ဖြိုးတိုးတက်မှုကို အားပေးထောက်ပံ့ခြင်း</span></p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-top">
                <a class="footer-brand" href="<?= $base_url ?>/marketplace">
                    <i class="fa-solid fa-leaf" aria-hidden="true"></i>Agri<span class="brand-accent">Link</span>
                </a>
                <nav class="footer-nav" aria-label="Footer navigation">
                    <a href="<?= $base_url ?>/marketplace">Marketplace</a>
                    <a href="<?= $base_url ?>/marketplace?view=about">About</a>
                    <a href="<?= $base_url ?>/marketplace?view=contact">Contact Us</a>
                </nav>
            </div>
            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> AgriLink Myanmar. All rights reserved.</span>
                <span>Fresh from farm to table.</span>
            </div>
        </div>
    </footer>

    <script>
        /* ---------- Tiny UI helpers (no external JS dependency) ---------- */
        function showToast(message, type) {
            type = type || 'success';
            var host = document.getElementById('toastHost');
            if (!host) {
                host = document.createElement('div');
                host.id = 'toastHost';
                host.className = 'toast-host';
                host.setAttribute('role', 'status');
                host.setAttribute('aria-live', 'polite');
                document.body.appendChild(host);
            }
            var icons = { success: 'fa-circle-check', error: 'fa-circle-exclamation', info: 'fa-circle-info' };
            var el = document.createElement('div');
            el.className = 'toast ' + type;
            var icon = document.createElement('i');
            icon.className = 'fa-solid ' + (icons[type] || icons.info);
            icon.setAttribute('aria-hidden', 'true');
            var text = document.createElement('span');
            text.textContent = message;
            el.appendChild(icon);
            el.appendChild(text);
            host.appendChild(el);
            requestAnimationFrame(function () { el.classList.add('show'); });
            setTimeout(function () {
                el.classList.remove('show');
                setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 260);
            }, 2600);
        }

        function showModal(options) {
            return new Promise(function (resolve) {
                var overlay = document.createElement('div');
                overlay.className = 'modal-backdrop';
                overlay.innerHTML =
                    '<div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modalTitle">' +
                        '<div class="modal-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></div>' +
                        '<h3 id="modalTitle"></h3>' +
                        '<p></p>' +
                        '<div class="modal-actions">' +
                            '<button type="button" class="btn-ghost" data-act="cancel"></button>' +
                            '<button type="button" class="btn-primary" data-act="confirm"></button>' +
                        '</div>' +
                    '</div>';
                overlay.querySelector('h3').textContent = options.title || '';
                overlay.querySelector('p').textContent = options.text || '';
                overlay.querySelector('[data-act="cancel"]').textContent = options.cancelText || 'Not now';
                overlay.querySelector('[data-act="confirm"]').textContent = options.confirmText || 'Continue';

                var closed = false;
                function close(result) {
                    if (closed) return;
                    closed = true;
                    overlay.classList.remove('open');
                    document.removeEventListener('keydown', onKey);
                    setTimeout(function () { if (overlay.parentNode) overlay.parentNode.removeChild(overlay); }, 190);
                    resolve(result);
                }
                function onKey(e) { if (e.key === 'Escape') close(false); }
                overlay.addEventListener('click', function (e) {
                    if (e.target === overlay) { close(false); return; }
                    var btn = e.target.closest('[data-act]');
                    if (btn) close(btn.getAttribute('data-act') === 'confirm');
                });
                document.addEventListener('keydown', onKey);
                document.body.appendChild(overlay);
                requestAnimationFrame(function () { overlay.classList.add('open'); });
                var confirmBtn = overlay.querySelector('[data-act="confirm"]');
                if (confirmBtn) confirmBtn.focus();
            });
        }

        /* ---------- Cart ---------- */
        function addToCart(productId, button) {
            <?php if (!isset($_SESSION['user_id'])): ?>
                showModal({
                    title: 'Login Required',
                    text: 'You need to login as a customer to add items to your cart.',
                    confirmText: 'Login Now',
                    cancelText: 'Not now'
                }).then(function (ok) {
                    if (ok) window.location.href = '<?= $base_url ?>/auth/login';
                });
                return;
            <?php elseif (($_SESSION['role'] ?? '') !== 'customer'): ?>
                showModal({
                    title: 'Customer Account Required',
                    text: 'Please login with a customer account to add items to your cart.',
                    confirmText: 'Login Now',
                    cancelText: 'Not now'
                }).then(function (ok) {
                    if (ok) window.location.href = '<?= $base_url ?>/auth/login';
                });
                return;
            <?php endif; ?>

            if (!button || button.dataset.busy === '1') return;
            var icon = button.querySelector('i');
            var originalIcon = icon ? icon.className : '';
            button.dataset.busy = '1';
            button.disabled = true;
            if (icon) icon.className = 'fa-solid fa-spinner fa-spin';

            fetch('<?= $base_url ?>/customer/addToCart', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({ product_id: String(productId), quantity: '1' }).toString()
            })
            .then(function (response) { return response.json().catch(function () { return { success: false, message: 'Unexpected server response.' }; }); })
            .then(function (data) {
                if (data && data.success) {
                    var badge = document.getElementById('navCartCount');
                    if (badge) {
                        badge.textContent = data.cart_count;
                        badge.hidden = !(data.cart_count > 0);
                    }
                    showToast(data.message || 'Added to cart', 'success');
                    if (icon) icon.className = 'fa-solid fa-check';
                    button.classList.add('is-added');
                    setTimeout(function () {
                        button.classList.remove('is-added');
                        if (icon) icon.className = originalIcon;
                        button.disabled = false;
                        button.dataset.busy = '0';
                    }, 1400);
                } else {
                    showToast((data && data.message) || 'Could not add to cart.', 'error');
                    if (icon) icon.className = originalIcon;
                    button.disabled = false;
                    button.dataset.busy = '0';
                }
            })
            .catch(function () {
                showToast('Something went wrong. Please try again.', 'error');
                if (icon) icon.className = originalIcon;
                button.disabled = false;
                button.dataset.busy = '0';
            });
        }

        /* ---------- Reviews ---------- */
        function rateStar(element, n) {
            var container = element.parentNode;
            var stars = container.querySelectorAll('i');
            for (var i = 0; i < stars.length; i++) {
                stars[i].className = i < n ? 'fa-solid fa-star active-star' : 'fa-regular fa-star';
            }
        }

        function submitReview(farmerId) {
            if (!farmerId) return;
            var select = document.getElementById('reviewProduct');
            var productId = select ? parseInt(select.value, 10) : 0;
            if (!productId) { showToast('Please select a product to review.', 'error'); return; }

            var rating = document.querySelectorAll('#reviewStarContainer i.active-star').length;
            if (rating < 1) { showToast('Please select a star rating.', 'info'); return; }

            var commentEl = document.getElementById('reviewComment');
            var comment = commentEl ? commentEl.value.trim() : '';
            if (!comment) {
                showToast('Please write your review comment.', 'info');
                if (commentEl) commentEl.focus();
                return;
            }

            var btn = document.getElementById('reviewSubmitBtn');
            if (btn) {
                if (btn.dataset.busy === '1') return;
                btn.dataset.busy = '1';
                btn.disabled = true;
            }

            fetch('<?= $base_url ?>/customer/submitReview', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({
                    product_id: String(productId),
                    farmer_id: String(farmerId),
                    rating: String(rating),
                    comment: comment
                }).toString()
            })
            .then(function (response) { return response.json().catch(function () { return { success: false, message: 'Unexpected server response.' }; }); })
            .then(function (data) {
                if (data && data.success) {
                    showToast(data.message || 'Review submitted. Thank you!', 'success');
                    setTimeout(function () { window.location.reload(); }, 900);
                } else {
                    if (btn) { btn.dataset.busy = '0'; btn.disabled = false; }
                    showToast((data && data.message) || 'Could not submit review.', 'error');
                }
            })
            .catch(function () {
                if (btn) { btn.dataset.busy = '0'; btn.disabled = false; }
                showToast('Something went wrong. Please try again.', 'error');
            });
        }

        /* ---------- Navigation ---------- */
        function showFarmerProfile(farmerId) {
            if (!farmerId) return;
            sessionStorage.removeItem('marketplaceScrollPos');
            sessionStorage.removeItem('shouldFocusSearch');
            sessionStorage.removeItem('cursorPosition');
            window.location.href = '<?= $base_url ?>/marketplace?farmer_id=' + encodeURIComponent(farmerId);
        }

        function showSection(id, push) {
            var target = document.getElementById(id);
            if (!target) return;
            document.querySelectorAll('.view-container').forEach(function (view) {
                view.classList.toggle('active-view', view === target);
            });
            var header = document.getElementById('header-wrapper');
            if (header) header.style.display = (id === 'marketplace-view') ? '' : 'none';
            closeMobileMenu();
            if (push !== false) {
                if (id === 'marketplace-view') {
                    history.pushState({}, '', '<?= $base_url ?>/marketplace');
                } else if (id === 'contact-view') {
                    history.pushState({}, '', '<?= $base_url ?>/marketplace?view=contact');
                } else if (id === 'about-view') {
                    history.pushState({}, '', '<?= $base_url ?>/marketplace?view=about');
                }
            }
            window.scrollTo(0, 0);
        }

        /* ---------- Mobile menu ---------- */
        var menuToggle = document.getElementById('menuToggle');
        var navMenu = document.getElementById('navMenu');

        function closeMobileMenu() {
            if (!navMenu || !menuToggle) return;
            navMenu.classList.remove('open');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.setAttribute('aria-label', 'Open menu');
            menuToggle.innerHTML = '<i class="fa-solid fa-bars" aria-hidden="true"></i>';
        }

        if (menuToggle && navMenu) {
            menuToggle.addEventListener('click', function (e) {
                e.stopPropagation();
                var isOpen = navMenu.classList.toggle('open');
                menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                menuToggle.setAttribute('aria-label', isOpen ? 'Close menu' : 'Open menu');
                menuToggle.innerHTML = '<i class="fa-solid ' + (isOpen ? 'fa-xmark' : 'fa-bars') + '" aria-hidden="true"></i>';
            });
            navMenu.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', closeMobileMenu);
            });
            document.addEventListener('click', function (e) {
                if (!navMenu.classList.contains('open')) return;
                if (!navMenu.contains(e.target) && !menuToggle.contains(e.target)) closeMobileMenu();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeMobileMenu();
            });
            window.addEventListener('resize', function () {
                if (window.innerWidth > 860) closeMobileMenu();
            });
        }

        /* ---------- Legacy hash links (#contact / #about) ---------- */
        (function initHashRoutes() {
            var hash = window.location.hash;
            if (hash === '#contact') {
                showSection('contact-view', false);
                try { history.replaceState({}, '', '<?= $base_url ?>/marketplace?view=contact'); } catch (e) {}
            } else if (hash === '#about') {
                showSection('about-view', false);
                try { history.replaceState({}, '', '<?= $base_url ?>/marketplace?view=about'); } catch (e) {}
            }
        })();

        /* ---------- Search, sort, category filters & scroll restore ---------- */
        (function initMarketplaceControls() {
            var searchForm = document.getElementById('searchForm');
            var searchInput = document.getElementById('searchInput');
            var sortSelect = document.getElementById('sortSelect');
            var marketplaceView = document.getElementById('marketplace-view');
            var isMarketplaceActive = !!(marketplaceView && marketplaceView.classList.contains('active-view'));
            var currentSearch = <?= json_encode($search, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            var searchTimer = null;
            var composing = false;

            function submitSearchForm() {
                if (searchForm.requestSubmit) searchForm.requestSubmit();
                else searchForm.submit();
            }

            if (searchForm && searchInput) {
                searchForm.addEventListener('submit', function () {
                    sessionStorage.setItem('marketplaceScrollPos', String(window.scrollY));
                    sessionStorage.setItem('shouldFocusSearch', 'true');
                    var pos = searchInput.value.length;
                    try { if (searchInput.selectionStart !== null) pos = searchInput.selectionStart; } catch (e) {}
                    sessionStorage.setItem('cursorPosition', String(pos));
                });

                searchInput.addEventListener('compositionstart', function () { composing = true; });
                searchInput.addEventListener('compositionend', function () { composing = false; });

                searchInput.addEventListener('input', function (e) {
                    if (composing || (e && e.isComposing)) return;
                    clearTimeout(searchTimer);
                    searchTimer = setTimeout(function () {
                        if (searchInput.value.trim() === currentSearch) return;
                        submitSearchForm();
                    }, 700);
                });

                if (sortSelect) {
                    sortSelect.addEventListener('change', function () {
                        clearTimeout(searchTimer);
                        sessionStorage.setItem('marketplaceScrollPos', String(window.scrollY));
                        sessionStorage.removeItem('shouldFocusSearch');
                        sessionStorage.removeItem('cursorPosition');
                        submitSearchForm();
                    });
                }
            }

            document.querySelectorAll('.cat-btn').forEach(function (link) {
                link.addEventListener('click', function () {
                    clearTimeout(searchTimer);
                    var target = new URL(link.getAttribute('href'), window.location.origin);
                    if (searchInput) {
                        var typed = searchInput.value.trim();
                        if (typed) target.searchParams.set('search', typed);
                        else target.searchParams.delete('search');
                    }
                    if (sortSelect && sortSelect.value && sortSelect.value !== 'newest') {
                        target.searchParams.set('sort', sortSelect.value);
                    } else {
                        target.searchParams.delete('sort');
                    }
                    sessionStorage.setItem('marketplaceScrollPos', String(window.scrollY));
                    sessionStorage.removeItem('shouldFocusSearch');
                    sessionStorage.removeItem('cursorPosition');
                    link.setAttribute('href', target.pathname + target.search);
                });
            });

            // Restore scroll + search focus after a filter/search reload
            var savedPos = sessionStorage.getItem('marketplaceScrollPos');
            var shouldFocus = sessionStorage.getItem('shouldFocusSearch') === 'true';
            var cursorPos = parseInt(sessionStorage.getItem('cursorPosition') || '', 10);
            if (savedPos !== null && isMarketplaceActive) {
                var top = parseInt(savedPos, 10) || 0;
                requestAnimationFrame(function () {
                    window.scrollTo(0, top);
                    if (shouldFocus && searchInput) {
                        searchInput.focus({ preventScroll: true });
                        if (!isNaN(cursorPos)) {
                            try { searchInput.setSelectionRange(cursorPos, cursorPos); } catch (e) {}
                        }
                    }
                });
            }
            sessionStorage.removeItem('marketplaceScrollPos');
            sessionStorage.removeItem('shouldFocusSearch');
            sessionStorage.removeItem('cursorPosition');

            // Keyboard support for the star rating control
            document.querySelectorAll('#reviewStarContainer i').forEach(function (star) {
                star.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        rateStar(star, parseInt(star.getAttribute('data-value'), 10) || 1);
                    }
                });
            });
        })();
    </script>
</body>

</html>
