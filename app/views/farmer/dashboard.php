<?php
require_once __DIR__ . '/../../../core/helpers.php';
$passwordErrors = $passwordErrors ?? [];
$passwordSuccess = $passwordSuccess ?? '';
$flashProductErrors = $_SESSION['product_errors'] ?? [];
$flashError = $_SESSION['error'] ?? '';
$flashSuccess = $_SESSION['success'] ?? '';
unset($_SESSION['product_errors'], $_SESSION['error'], $_SESSION['success']);
$controller = new Farmer();
$orders = $controller->getOrders();
$summary = $controller->getMonthlySummary();
$bestSelling = $controller->getBestSellingProducts();
$monthlySales = $summary['monthlySales'];
$monthlyOrders = $summary['monthlyOrders'];
$activeProducts = $summary['activeProducts'];
$monthlyVisitors = $summary['monthlyVisitors'];
$data = $this->getMonthlySalesData();



$monthlyViews = $monthlyViews ?? 0;
// require_once __DIR__ . '/Report.php';
// $report->downloadSalesReport();

// var_dump($farmerId);
// var_dump($unreadOrders);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Dashboard | AgriLink</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-deep: #0B2920;
            --primary-light: #1B4332;
            --gold-harvest: #D4A373;
            --sidebar-width: 280px;
            --nav-height: 70px;
            --bg-gray: #f8f9fa;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-gray);
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* --- TOP NAV --- */
        .navbar {
            height: var(--nav-height);
            background: #ffffff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            border-bottom: 1px solid #eeeeee;
            z-index: 1002;
            flex-shrink: 0;
        }

        .nav-left {
            display: flex;
            align-items: center;
            gap: 40px;
        }

        .brand {
            display: flex;
            align-items: center;
    
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            color: var(--primary-deep);
            font-weight: 700;
            text-decoration: none;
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

        .nav-center-links {
            display: flex;
            gap: 25px;
        }

        .nav-center-links a {
            text-decoration: none;
            color: #666;
            font-size: 0.85rem;
            font-weight: 500;
            transition: 0.2s;
        }

        .nav-center-links a:hover {
            color: var(--gold-harvest);
        }

        /* MENU TOGGLE (Mobile only) */
        .menu-toggle {
            display: none;
            font-size: 1.4rem;
            color: var(--primary-deep);
            cursor: pointer;
        }

        /* TOP RIGHT PROFILE */
        .nav-right {
            position: relative;
        }

        .user-trigger {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 8px;
            transition: 0.3s;
        }

        .user-trigger:hover {
            background: #f0f0f0;
        }

        .user-trigger img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
        }

        .dropdown-menu {
            position: absolute;
            top: 120%;
            right: 0;
            background: white;
            min-width: 200px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            display: none;
            flex-direction: column;
            z-index: 1005;
            border: 1px solid #eee;
            padding: 8px;
        }

        .dropdown-menu.show {
            display: flex;
        }

        .dropdown-item {
            padding: 12px 15px;
            text-decoration: none;
            color: #444;
            font-size: 0.85rem;
            border-radius: 8px;
            transition: 0.2s;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .dropdown-item:hover {
            background: #f8f9fa;
            color: var(--gold-harvest);
        }

        /* --- MAIN LAYOUT --- */
        .main-layout {
            display: flex;
            flex-grow: 1;
            overflow: hidden;
            position: relative;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--primary-deep);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            z-index: 1001;
            transition: transform 0.3s ease;
        }

        .profile-area {
            text-align: center;
            padding: 30px 15px;
            cursor: pointer;
            transition: 0.3s;
        }

        .profile-area:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        .profile-border {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 2px solid var(--gold-harvest);
            margin: 0 auto 12px;
            padding: 5px;
        }

        .profile-border img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .nav-links {
            list-style: none;
            padding: 10px 15px;
            flex-grow: 1;
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            padding: 12px 18px;
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            border-radius: 10px;
            margin-bottom: 5px;
            cursor: pointer;
            transition: 0.2s;
        }

        .nav-main-text {
            display: flex;
            align-items: center;
            font-size: 0.9rem;
            gap: 12px;
        }

        .nav-mm-text {
            font-size: 0.65rem;
            color: #888;
            margin-left: 30px;
            margin-top: 2px;
        }

        .nav-item.active {
            background: var(--primary-light);
            color: var(--gold-harvest);
            font-weight: 600;
        }

        .nav-item:hover:not(.active) {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
        }

        .badge-a {
            color: rgba(255, 255, 255, 0.6);
            text-decoration: none;
            cursor: pointer;
            border-radius: 10px;
        }

        .badge-a:hover {
            color: rgba(255, 255, 255, 0.9);
        }

        .badge-a.active {
            /* background: var(--primary-light); */
            color: var(--gold-harvest);
            font-weight: 600;
        }

        .badge-a:hover:not(.active) {
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
        }

        /* --- CONTENT --- */
        .content-scroll-box {
            flex-grow: 1;
            overflow-y: auto;
            background: #fdfdfd;
            padding: 0 40px 40px 40px;
        }

        .page-section {
            display: none;
            padding-top: 30px;
            animation: fadeIn 0.3s ease;
        }

        .page-section.active {
            display: block;
        }

        .sticky-title {
            position: sticky;
            top: 0;
            background: #fdfdfd;
            padding: 20px 0;
            z-index: 99;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        /* DASHBOARD CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #fff;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
            border-left: 5px solid var(--primary-deep);
        }

        .stat-card.gold {
            border-left-color: var(--gold-harvest);
        }

        .stat-card small {
            color: #bbb;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.65rem;
        }

        .stat-card h2 {
            font-size: 1.8rem;
            color: #333;
            margin-top: 5px;
        }

        /* CHART GRID */
        .chart-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .grid-2-cols {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
        }

        /* TABLES & FORMS */
        .best-selling-table {
            width: 100%;
            border-collapse: collapse;
        }

        .best-selling-table th {
            text-align: left;
            font-size: 0.75rem;
            color: #999;
            text-transform: uppercase;
            padding: 12px 10px;
            border-bottom: 1px solid #eee;
        }

        .best-selling-table td {
            padding: 15px 10px;
            font-size: 0.9rem;
            color: #444;
            border-bottom: 1px solid #fafafa;
        }

        .product-tag {
            background: #f0f4f2;
            color: var(--primary-deep);
            padding: 4px 10px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .card-container {
            background: #fff;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            margin-bottom: 30px;
            border: 1px solid #f0f0f0;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 0.8rem;
            font-weight: 700;
            color: #444;
            margin-bottom: 8px;
        }

        input,
        select {
            width: 100%;
            padding: 14px;
            border: 1.5px solid #eee;
            border-radius: 12px;
            background: #fafafa;
            outline: none;
            transition: 0.3s;
        }

        input:focus {
            border-color: var(--gold-harvest);
            background: #fff;
        }

        .btn-submit {
            background: var(--gold-harvest);
            color: #fff;
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: var(--primary-deep);
        }

        /* REPORT SECTION */
        .report-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .report-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .report-info i {
            font-size: 1.2rem;
            color: var(--gold-harvest);
        }

        .btn-download {
            color: var(--primary-deep);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .btn-download:hover {
            text-decoration: underline;
        }

        /* VIEW BOXES */
        .view-box {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 10px;
            border: 1px dashed #ddd;
            margin-bottom: 15px;
        }

        .view-label {
            font-size: 0.65rem;
            color: #999;
            text-transform: uppercase;
        }

        .view-value {
            font-size: 1rem;
            color: #333;
            font-weight: 600;
        }

        /* Simple design for the file selection area */
        .simple-upload-group {
            grid-column: span 2;
            margin-top: 10px;
            margin-bottom: 20px;
        }

        .file-input-wrapper {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .file-input-wrapper input[type="file"] {
            padding: 10px;
            background: #fafafa;
            border: 1.5px solid #eee;
            border-radius: 12px;
            font-family: 'Outfit', sans-serif;
            font-size: 0.85rem;
            cursor: pointer;
        }

        #image-preview-simple {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            margin-top: 10px;
            display: none;
            border: 1px solid #ddd;
        }

        /* --- MY PRODUCTS GRID --- */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 25px;
            padding-bottom: 40px;
        }

        .product-card {
            background: #fff;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid #f0f0f0;
            transition: 0.3s;
            display: flex;
            flex-direction: column;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        }

        .product-img {
            height: 180px;
            position: relative;
            overflow: hidden;
        }

        .product-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .category-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: rgba(255, 255, 255, 0.9);
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--primary-deep);
        }

        .product-details {
            padding: 20px;
        }

        .product-details h4 {
            font-size: 1rem;
            color: var(--primary-deep);
            margin-bottom: 8px;
        }

        .product-price {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--gold-harvest);
            margin-bottom: 12px;
        }

        .product-price span {
            font-size: 0.8rem;
            color: #999;
        }

        .product-meta {
            display: flex;
            justify-content: space-between;
            font-size: 0.75rem;
            color: #777;
            margin-bottom: 20px;
            padding-top: 12px;
            border-top: 1px solid #fafafa;
        }

        .product-actions {
            display: flex;
            gap: 10px;
        }

        .btn-edit {
            flex-grow: 1;
            background: #f0f4f2;
            border: none;
            padding: 10px;
            border-radius: 10px;
            color: var(--primary-deep);
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-edit:hover {
            background: var(--primary-light);
            color: #fff;
        }

        .btn-delete {
            background: #fff0f0;
            border: none;
            width: 40px;
            border-radius: 10px;
            color: #ff7675;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-delete:hover {
            background: #ff7675;
            color: #fff;
        }

        .add-new-card {
            border: 2px dashed #ddd;
            background: transparent;
            justify-content: center;
            align-items: center;
            color: #bbb;
            min-height: 350px;
            cursor: pointer;
        }

        .add-new-card i {
            font-size: 3rem;
            margin-bottom: 10px;
        }

        .add-new-card:hover {
            border-color: var(--gold-harvest);
            color: var(--gold-harvest);
        }

        /* --- ORDERS TABLE STYLES --- */
        .orders-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        .orders-table th {
            text-align: left;
            padding: 15px;
            background: #fafafa;
            color: #888;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 2px solid #eee;
        }

        .orders-table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            vertical-align: middle;
            font-size: 0.9rem;
        }

        .cust-info {
            display: flex;
            flex-direction: column;
        }

        .cust-info strong {
            color: var(--primary-deep);
        }

        .cust-info span {
            font-size: 0.75rem;
            color: #999;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .status-badge.pending {
            background: #fff4e6;
            color: #fd7e14;
        }

        .status-badge.shipped {
            background: #e7f5ff;
            color: #228be6;
        }

        .status-badge.confirmed {
            color: #fd1414;
        }

        .status-badge.delivered {
            color: #0d991b;
            font-weight: bolder;
        }

        .btn-view {
            background: var(--gold-harvest);
            border: 1.5px solid #eee;
            padding: 6px 15px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            color: white;
        }

        .btn-view:hover {
            border-color: var(--gold-harvest);
            color: var(--gold-harvest);
            background: #fdfaf7;
        }

        .btn-call {
            background: #2ecc71;
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: 0.3s;
        }

        .btn-call:hover {
            background: #27ae60;
            transform: scale(1.05);
        }

        /* --- MODAL STYLES --- */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(11, 41, 32, 0.7);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 20px;
        }

        .modal-content {
            background: #fff;
            width: 100%;
            max-width: 600px;
            border-radius: 20px;
            padding: 30px;
            position: relative;
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }

        .close-modal {
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
        }

        .close-modal:hover {
            color: #333;
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {

            .chart-grid,
            .grid-2-cols,
            .form-grid {
                grid-template-columns: 1fr;
            }

            .simple-upload-group {
                grid-column: span 1;
            }
        }

        @media (max-width: 992px) {
            .menu-toggle {
                display: block;
            }

            .nav-center-links {
                display: none;
            }

            .sidebar {
                position: absolute;
                left: 0;
                top: 0;
                bottom: 0;
                transform: translateX(-100%);
                z-index: 1005;
            }

            .sidebar.active-mobile {
                transform: translateX(0);
            }

            .content-scroll-box {
                padding: 0 20px 20px 20px;
            }
        }

        @media (max-width: 600px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-card h2 {
                font-size: 1.2rem;
            }

            .products-grid {
                grid-template-columns: 1fr;
            }

            .orders-table th:nth-child(4),
            .orders-table td:nth-child(4) {
                display: none;
            }

            @keyframes pulse {
                0% {
                    box-shadow: 0 0 0 0 rgba(255, 59, 59, 0.7);
                }

                70% {
                    box-shadow: 0 0 0 6px rgba(255, 59, 59, 0);
                }

                100% {
                    box-shadow: 0 0 0 0 rgba(255, 59, 59, 0);
                }
            }

            @keyframes blink {
                50% {
                    opacity: 0.3;
                }
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }
    </style>
</head>

<body>

    <?php if ($flashSuccess): ?>
        <div id="flash-success" style="position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:9999;background:#e8f5e9;color:#1b5e20;padding:12px 20px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,.15);font-weight:600;">
            <?= htmlspecialchars($flashSuccess) ?>
        </div>
    <?php endif; ?>
    <?php if ($flashError || !empty($flashProductErrors)): ?>
        <div id="flash-error" style="position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:9999;background:#fdecea;color:#b71c1c;padding:12px 20px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,.15);font-weight:600;max-width:90%;">
            <?php if ($flashError): ?><?= htmlspecialchars($flashError) ?><?php endif; ?>
            <?php foreach ($flashProductErrors as $err): ?><div><?= htmlspecialchars($err) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>
    <script>
        setTimeout(function() {
            document.getElementById('flash-success')?.remove();
            document.getElementById('flash-error')?.remove();
        }, 4000);
    </script>

    <header class="navbar">
        <div class="nav-left">
            <div class="menu-toggle" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </div>

            <a href="<?= BASE_URL ?>/" class="brand">
                <i class="fa-solid fa-leaf" style="color:#D4A373; font-size:26px;"></i>
                <span style="color:#1B4332;">Agri</span><span style="color:#D4A373;">Link</span>
            </a>

            <div class="nav-center-links">
                <a href="<?= BASE_URL ?>/marketplace">Home Page</a>
                <a href="<?= BASE_URL ?>/marketplace#contact">Contact Us</a>
            </div>
        </div>
        <div class="nav-right">
            <div class="user-trigger" onclick="toggleDropdown(event)">
                <img src="<?= BASE_URL ?>/<?php echo htmlspecialchars($farmer['profile_image'] ?? 'uploads/profiles/placeholder.png'); ?>" alt="Farmer">
                <span style="font-weight:600; font-size:0.85rem;"><?php echo htmlspecialchars($farmer['name'] ?? 'Farmer'); ?><i class="fa-solid fa-chevron-down"></i></span>
            </div>
            <div id="userDropdown" class="dropdown-menu">
                <div class="dropdown-item" onclick="showSection('profile-section', null)"><i class="fa-solid fa-user-circle"></i> My Profile</div>
                <div class="dropdown-item" style="color:#ff7675;" onclick="window.location.href='<?= BASE_URL ?>/farmer/logout'"><i class="fa-solid fa-sign-out-alt"></i> Logout</div>
            </div>
        </div>
    </header>

    <div class="main-layout">
        <aside class="sidebar">
            <div class="profile-area" onclick="showSection('profile-section', null)">
                <div class="profile-border">
                    <img src="<?= BASE_URL ?>/<?php echo htmlspecialchars($farmer['profile_image'] ?? 'uploads/profiles/placeholder.png'); ?>" alt="Farmer">
                </div>
                <div style="color:#fff; font-weight:600;"><?php echo htmlspecialchars($farmer['name'] ?? 'Farmer'); ?></div>
                <div style="color:var(--gold-harvest); font-size:0.7rem; text-transform:uppercase;">Farmer Account</div>
            </div>

            <nav class="nav-links">
                <div class="nav-item active" onclick="showSection('dashboard-section', this)">
                    <div class="nav-main-text"><i class="fa-solid fa-chart-pie"></i> Dashboard</div>
                    <div class="nav-mm-text">(ပင်မစာမျက်နှာ)</div>
                </div>
                <div class="nav-item" onclick="showSection('add-product-section', this)">
                    <div class="nav-main-text"><i class="fa-solid fa-plus-circle"></i> Add Product</div>
                    <div class="nav-mm-text">(ထုတ်ကုန်အသစ်တင်ရန်)</div>
                </div>
                <div class="nav-item" onclick="showSection('my-products-section', this)">
                    <div class="nav-main-text"><i class="fa-solid fa-leaf"></i> My Products</div>
                    <div class="nav-mm-text">(ကျွန်ုပ်၏ထုတ်ကုန်များ)</div>
                </div>
                <div class="nav-item">
                    <a href="<?= BASE_URL ?>/farmer/dashboard?section=orders" onclick="showSection('orders-section', this)" class="badge-a">
                        <div class="nav-main-text"><i class="fa-solid fa-clipboard-list"></i> Orders
                            <?php if (isset($unreadOrders) && $unreadOrders > 0): ?>
                                <span class="badge-dot" id="dot" style=" display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 20px;
                height: 20px;
                padding: 0 6px;
                background-color: #c56c1a;
                color: white;
                font-size: 12px;
                font-weight: bold;
                border-radius: 50%;
                margin-left: 6px;"><?= $unreadOrders ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="nav-mm-text">(အော်ဒါစာရင်း)</div>
                    </a>
                </div>
            </nav>
        </aside>

        <main class="content-scroll-box">

            <div id="dashboard-section" class="page-section active">
                <div class="sticky-title">Monthly Dashboard Overview <span style="font-size: 0.6rem; color: var(--gold-harvest);">မြန်မာနိုင်ငံစိုက်ပျိုးရေး</span></div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <small>Monthly Sales</small>
                        <h2> <?= number_format($monthlySales ?? 0) ?> MMK</h2>
                    </div>
                    <div class="stat-card gold">
                        <small>Monthly Orders</small>
                        <h2><?= $monthlyOrders ?? 0 ?></h2>
                    </div>
                    <div class="stat-card">
                        <small>Active Products</small>
                        <h2><?= $activeProducts ?? 0 ?></h2>
                    </div>
                    <!-- <div class="stat-card gold">
                        <small>Monthly Visitors</small>
                        <h2><?= $monthlyViews ?? 0 ?></h2>
                    </div> -->
                </div>

                <div class="chart-grid">
                    <div class="card-container">
                        <h3 style="margin-bottom: 20px; font-size: 0.9rem;">Monthly Sales Trend (လစဉ်အရောင်းပြဇယား)</h3>
                        <canvas id="salesChart" height="150"></canvas>
                    </div>
                    <div class="card-container">
                        <h3 style="margin-bottom: 20px; font-size: 0.9rem;">Monthly Order Analytics (လစဉ်အော်ဒါပြဇယား)</h3>
                        <canvas id="ordersChart" height="150"></canvas>
                    </div>
                </div>

                <div class="grid-2-cols">
                    <div class="card-container">
                        <h3 style="margin-bottom: 15px; font-size: 0.9rem;">Best Selling Products (အရောင်းရဆုံးထုတ်ကုန်များ)</h3>
                        <table class="best-selling-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Orders</th>
                                    <th>Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($bestSelling)): ?>
                                    <?php foreach ($bestSelling as $product): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($product['name']) ?></td>
                                            <td><?= $product['total_orders'] ?></td>
                                            <td>MMK <?= number_format($product['total_revenue']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: #999; padding: 20px;">
                                            No sales data yet
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="card-container">
                        <h3 style="margin-bottom: 20px; font-size: 0.9rem;">Generate Reports (အစီရင်ခံစာများ)</h3>
                        <div class="report-row">
                            <div class="report-info"><i class="fa-solid fa-file-invoice-dollar"></i> <span>Sales - <?= date('M Y') ?></span></div>
                            <a href="<?= BASE_URL ?>/farmer/salesReports" class="btn-download">PDF</a>
                        </div>
                        <div class="report-row">
                            <div class="report-info"><i class="fa-solid fa-boxes-packing"></i> <span>Inventory Log</span></div>
                            <a href="<?= BASE_URL ?>/farmer/inventoryReports" class="btn-download">XLSX</a>
                        </div>
                    </div>
                </div>
            </div>

            <div id="add-product-section" class="page-section">
                <div class="sticky-title">
                    Add New Product
                    <span style="font-size: 0.6rem; color: var(--gold-harvest);">ထုတ်ကုန်အသစ်တင်ရန်</span>
                </div>

                <div class="card-container">
                    <form class="form-grid" action="<?= BASE_URL ?>/farmer/addProduct"
                        method="POST"
                        enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Product Name (ထုတ်ကုန်အမည်)</label>
                            <input type="text" placeholder="Product Name" name="name" required>
                        </div>

                        <div class="form-group">
                            <label>Category (အမျိုးအစား)</label>
                            <input list="categories-list" name="category_name" placeholder="ရှိရင်ရွေးပါ၊ မရှိရင်ရိုက်ထည့်ပါ (Select or type category)" required>
                            <datalist id="categories-list">
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars($cat['categories_name']) ?>">
                                    <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div class="form-group">
                            <label>Price (ဈေးနှုန်း)</label>
                            <input type="number" placeholder="MMK" name="price" required>
                        </div>

                        <div class="form-group">
                            <label>Quantity (အရေအတွက်)</label>
                            <input type="number" placeholder="Qty" name="quantity" required>
                        </div>

                        <div class="form-group">
                            <label>Unit (ယူနစ်)</label>
                            <input list="units-list" name="unit" placeholder="ရှိရင်ရွေးပါ၊ မရှိရင်ရိုက်ထည့်ပါ (Select or type unit)" required>
                            <datalist id="units-list">
                                <?php foreach ($units as $unit): ?>
                                    <option value="<?= htmlspecialchars($unit['unit_name']) ?>">
                                    <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div class="simple-upload-group">
                            <div class="file-input-wrapper">
                                <label style="font-size: 0.8rem; font-weight: 700; color: #444;">Product Photo (ထုတ်ကုန်ဓာတ်ပုံ)</label>
                                <input type="file" accept="image/*" onchange="previewSimple(this)" name="image" required>
                                <img id="image-preview-simple" src="#" alt="Preview">
                            </div>
                        </div>

                        <button class="btn-submit" style="width: 100%;">Add Product to Shop</button>
                    </form>
                </div>
            </div>

            <div id="profile-section" class="page-section">
                <div class="sticky-title">My Profile <span style="font-size: 0.6rem; color: var(--gold-harvest);">ကိုယ်ရေးအချက်အလက်</span></div>
                <div class="form-grid">
                    <div class="card-container">
                        <h3 style="margin-bottom:20px;">Personal Info</h3>
                        <form action="<?= BASE_URL ?>/farmer/updateprofile"
                            method="POST"
                            enctype="multipart/form-data">
                            <div class="view-box">
                                <div class="view-label">Name (အမည်)</div>
                                <div class="view-value"><?php echo htmlspecialchars($farmer['name'] ?? ''); ?></div>
                            </div>
                            <div class="view-box">
                                <div class="view-label">Email (အီးမေးလ်)</div>
                                <div class="view-value"><?php echo htmlspecialchars($farmer['email'] ?? ''); ?></div>
                            </div>
                            <div class="view-box">
                                <div class="view-label">Phone (ph no)</div>
                                <input class="view-value" name="phone" value="<?php echo htmlspecialchars($farmer['phone'] ?? ''); ?>">
                            </div>

                            <div class="form-group" style="margin-top:20px;">
                                <label>Update Profile Image</label>

                                <div style="text-align:center; margin-bottom:15px;">
                                    <img id="profilePreview"
                                        src="<?= BASE_URL ?>/<?php echo !empty($farmer['profile_image']) ? htmlspecialchars($farmer['profile_image']) : 'uploads/profiles/placeholder.png'; ?>"
                                        style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:3px solid #ddd;">
                                </div>

                                <input type="file" id="profile_image" name="profile_image" accept="image/*">
                            </div>

                            <button type="submit" class="btn-submit">Update Image</button>
                        </form>
                    </div>

                    <div class="card-container">
                        <h3 style="margin-bottom:20px;">Security & Password</h3>
                        <form action="<?= BASE_URL ?>/farmer/updatePassword" method="POST">
                            <div class="form-group">
                                <label>Old Password (စကားဝှက်အဟောင်း)</label>
                                <input type="password" name="old_password" placeholder="••••••••" required>
                                <?php if (!empty($passwordErrors['old_password'])): ?>
                                    <small style="color:red;"><?= $passwordErrors['old_password'] ?></small>
                                <?php endif; ?>
                            </div>

                            <hr style="margin-bottom: 20px; border: none; border-top: 1px solid #eee;">

                            <div class="form-group">
                                <label>New Password (စကားဝှက်အသစ်)</label>
                                <input type="password" name="new_password" placeholder="Enter new password" required>
                                <?php if (!empty($passwordErrors['new_password'])): ?>
                                    <small style="color:red;"><?= $passwordErrors['new_password'] ?></small>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label>Confirm New Password (စကားဝှက်အသစ်ကို ထပ်မံရိုက်ထည့်ပါ)</label>
                                <input type="password" name="confirm_password" placeholder="Confirm new password" required>
                                <?php if (!empty($passwordErrors['confirm_password'])): ?>
                                    <small style="color:red;"><?= $passwordErrors['confirm_password'] ?></small>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($passwordSuccess)): ?>
                                <div style="color:green; margin-bottom:10px;"><?= $passwordSuccess ?></div>
                            <?php endif; ?>

                            <button type="submit" class="btn-submit">Update Security</button>
                        </form>
                    </div>
                </div>
            </div>

            <div id="my-products-section" class="page-section">
                <div class="sticky-title">
                    My Products
                    <span style="font-size: 0.6rem; color: var(--gold-harvest);">ကျွန်ုပ်၏ထုတ်ကုန်များ</span>
                </div>

                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <div class="product-img">
                                <img src="<?= !empty($product['image']) ? BASE_URL . '/uploads/products/' . htmlspecialchars($product['image']) : BASE_URL . '/uploads/products/default-product.jpg' ?>"
                                    alt="<?= htmlspecialchars($product['name']) ?>">
                                <span class="category-badge"><?= htmlspecialchars($product['categories_name'] ?? 'Uncategorized') ?></span>
                            </div>
                            <div class="product-details">
                                <h4><?= htmlspecialchars($product['name']) ?></h4>
                                <p class="product-price"><?= number_format($product['price']) ?> MMK <span>/ <?= htmlspecialchars($product['unit_name'] ?? $product['unit'] ?? 'unit') ?></span></p>
                                <div class="product-meta">
                                    <span><i class="fa-solid fa-layer-group"></i> Stock: <?= htmlspecialchars($product['quantity']) ?></span>
                                    <!-- <span><i class="fa-solid fa-eye"></i> <?= htmlspecialchars($product['views'] ?? 0) ?> views</span> -->
                                </div>
                                <div class="product-actions">
                                    <button class="btn-edit"
                                        onclick="openEditModal(this)"
                                        data-id="<?= $product['id'] ?>"
                                        data-name="<?= htmlspecialchars($product['name'], ENT_QUOTES) ?>"
                                        data-category="<?= htmlspecialchars($product['categories_name'] ?? '', ENT_QUOTES) ?>"
                                        data-price="<?= $product['price'] ?>"
                                        data-quantity="<?= $product['quantity'] ?>"
                                        data-unit="<?= htmlspecialchars($product['unit_name'] ?? $product['unit'] ?? '', ENT_QUOTES) ?>"
                                        data-image="<?= !empty($product['image']) ? BASE_URL . '/uploads/products/' . $product['image'] : '' ?>">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <button class="btn-delete" onclick="deleteProduct(<?= $product['id'] ?>)"><i class="fa-solid fa-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="product-card add-new-card" onclick="showSection('add-product-section')">
                        <i class="fa-solid fa-plus-circle"></i>
                        <p>Add New Product</p>
                    </div>
                </div>
            </div>


            <div id="orders-section" class="page-section">
                <div class="sticky-title">
                    Order Management
                    <span style="font-size: 0.6rem; color: var(--gold-harvest);">အော်ဒါစာရင်း စီမံခန့်ခွဲမှု</span>
                </div>

                <div class="card-container">
                    <div style="overflow-x: auto;">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Product</th>
                                    <th style="text-align: center;">Qty</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($orders)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 40px; color: #999;">
                                            No orders yet
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($orders as $order): ?>
                                        <tr data-order-id="<?= $order['id'] ?>">
                                            <td><?= htmlspecialchars($order['order_number']) ?></td>
                                            <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                            <td><?= htmlspecialchars($order['products']) ?></td>
                                            <td style="text-align:center;"><?= $order['total_qty'] ?></td>
                                            <td><?= number_format($order['total_amount']) ?> MMK</td>
                                            <td>
                                                <span class="status-badge <?= $order['order_status'] ?>">
                                                    <?= ucfirst($order['order_status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn-view" data-order-id="<?= $order['id'] ?>" onclick="openOrderDetails(this)" <?= ($order['order_status'] == 'delivered') ? 'disabled style="cursor: not-allowed; opacity: 0.6;"' : '' ?>> View Detail </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>


    <!-- Edit Modal -->
    <div id="editModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Product <span style="font-size: 0.7rem; color: var(--gold-harvest);">(ထုတ်ကုန်ပြင်ဆင်ရန်)</span></h3>
                <span class="close-modal" onclick="closeEditModal()">&times;</span>
            </div>

            <form id="editProductForm" class="form-grid" method="POST" enctype="multipart/form-data" action="">
                <input type="hidden" name="product_id" id="edit-product-id" value="">

                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" id="edit-name" name="name" required>
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <input list="edit-categories" id="edit-category" name="category_name" required>
                    <datalist id="edit-categories">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat['categories_name']) ?>">
                            <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="form-group">
                    <label>Price (MMK)</label>
                    <input type="number" id="edit-price" name="price" required>
                </div>

                <div class="form-group">
                    <label>Quantity</label>
                    <input type="number" id="edit-quantity" name="quantity" required>
                </div>

                <div class="form-group">
                    <label>Unit</label>
                    <input list="edit-units" id="edit-unit" name="unit" required>
                    <datalist id="edit-units">
                        <?php foreach ($units as $unit): ?>
                            <option value="<?= htmlspecialchars($unit['unit_name']) ?>">
                            <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="simple-upload-group">
                    <label style="font-size: 0.8rem; font-weight: 700; color: #444;">Update Photo</label>
                    <input type="file" name="image" accept="image/*" onchange="previewEditImage(this)">
                    <img id="edit-preview" src="#" style="display:block; width:80px; height:80px; border-radius:8px; margin-top:10px; object-fit:cover;">
                </div>

                <div style="grid-column: span 2; display: flex; gap: 10px;">
                    <button type="submit" class="btn-submit" style="flex: 1;">Save Changes</button>
                    <button type="button" class="btn-delete" style="width: auto; padding: 0 20px;" onclick="closeEditModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Order Detail Modal -->
    <div id="orderDetailModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Order Details <span style="font-size: 0.7rem; color: var(--gold-harvest);">(အော်ဒါအသေးစိတ်)</span></h3>
                <span class="close-modal" onclick="closeOrderModal()">&times;</span>
            </div>

            <form id="updateStatusForm">
                <input type="hidden" name="order_id" value="">
                <div class="order-info-body">
                    <div class="view-box" style="border-style: solid; background: #fffcf7; border-color: #f3e5d5;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <div>
                                <div class="view-label"><i class="fa-solid fa-truck"></i> Delivery Address</div>
                                <div class="view-value" style="margin-top: 5px; line-height: 1.5; font-size: 0.9rem;" id="modal-address">
                                    Ad
                                </div>
                            </div>
                            <a href="tel:" id="modal-call" class="btn-call">
                                <i class="fa-solid fa-phone"></i> Call
                            </a>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                        <div class="view-box">
                            <div class="view-label">Total Quantity</div>
                            <div class="view-value" id="modal-total-qty">22</div>
                        </div>
                        <div class="view-box">
                            <div class="view-label">Order Status</div>
                            <div class="view-value" id="modal-order-status" style="color: var(--gold-harvest);">Com</div>
                        </div>
                    </div>


                    <div class="form-group" style="margin-top: 20px;">
                        <label>Update Order Status</label>
                        <select name="status" id="update-status-select">
                            <option value="pending">Pending (စောင့်ဆိုင်းဆဲ)</option>
                            <option value="confirmed">Confirmed (အတည်ပြုထားသည်)</option>
                            <option value="shipped">Shipped (ပို့ဆောင်နေပြီ)</option>
                            <option value="delivered">Delivered (ပို့ပေးပြီးပြီ)</option>
                            <option value="cancelled">Cancelled (ပယ်ဖျက်ထားသည်)</option>
                        </select>
                    </div>
            </form>
        </div>

        <div style="margin-top: 25px; display: flex; gap: 10px;">
            <button class="btn-submit" style="flex: 1;" onclick="saveOrderStatus()">Save Update</button>
            <button class="btn-view" style="padding: 10px 20px;" onclick="closeOrderModal()">Close</button>
        </div>
    </div>
    </div>

    <script>
        document.getElementById("profile_image")?.addEventListener("change", function(e) {
            const file = e.target.files[0];
            if (file) {
                document.getElementById("profilePreview").src = URL.createObjectURL(file);
            }
        });

        function previewSimple(input) {
            const preview = document.getElementById('image-preview-simple');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function previewEditImage(input) {
            const preview = document.getElementById('edit-preview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function toggleDropdown(e) {
            e.stopPropagation();
            document.getElementById("userDropdown").classList.toggle("show");
        }

        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('active-mobile');
        }

        function showSection(id, el) {
            document.querySelectorAll('.page-section').forEach(s => s.classList.remove('active'));
            document.getElementById(id).classList.add('active');
            document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
            if (el) el.classList.add('active');
            document.getElementById("userDropdown")?.classList.remove("show");

            if (el && el.tagName === 'A' && window.event) {
                window.event.preventDefault();
            }
        }

        function openEditModal(button) {
            const id = button.dataset.id;
            const name = button.dataset.name;
            const category = button.dataset.category;
            const price = button.dataset.price;
            const quantity = button.dataset.quantity;
            const unit = button.dataset.unit;
            const image = button.dataset.image;

            document.getElementById('editProductForm').action = '<?= BASE_URL ?>/farmer/editProduct/' + id;
            document.getElementById('edit-name').value = name;
            document.getElementById('edit-category').value = category;
            document.getElementById('edit-price').value = price;
            document.getElementById('edit-quantity').value = quantity;
            document.getElementById('edit-unit').value = unit;
            document.getElementById('edit-preview').src = image || '#';

            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function openOrderDetails(button) {
            const orderId = button.getAttribute('data-order-id');

            fetch(`<?= BASE_URL ?>/farmer/getOrderDetail?id=${orderId}`)
                .then(res => res.json())
                .then(order => {
                    if (!order || order.success === false || !order.id) {
                        Swal.fire('Error', (order && order.message) || 'Unable to load order details', 'error');
                        return;
                    }
                    document.querySelector('#updateStatusForm input[name="order_id"]').value = order.id;
                    document.getElementById('modal-total-qty').innerText = order.total_qty;
                    document.getElementById('modal-order-status').innerText = order.order_status.charAt(0).toUpperCase() + order.order_status.slice(1);
                    document.getElementById('modal-address').innerText = order.customer_address || 'No address provided';
                    const callBtn = document.getElementById('modal-call');
                    if (callBtn) callBtn.href = 'tel:' + (order.customer_phone || '');
                    document.getElementById('orderDetailModal').style.display = 'flex';
                    document.getElementById('update-status-select').value = order.order_status;
                })
                .catch(err => console.error(err));
        }

        function closeOrderModal() {
            document.getElementById('orderDetailModal').style.display = 'none';
        }

        const BASE_URL = '<?= BASE_URL ?>';

        function deleteProduct(productId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This product will be permanently deleted!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: 'rgb(51, 168, 38)',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`${BASE_URL}/farmer/deleteProduct/${productId}`, {
                            method: 'POST'
                        })
                        .then(response => response.text())
                        .then(data => {
                            console.log("Server response:", data);

                            if (data.trim() !== 'success') {
                                Swal.fire('Error!', 'Failed to delete product.', 'error');
                                return;
                            }

                            const btn = document.querySelector(`button[onclick="deleteProduct(${productId})"]`);
                            if (btn) {
                                const productCard = btn.closest('.product-card');
                                if (productCard) {
                                    productCard.remove();
                                }
                            }

                            Swal.fire({
                                title: 'Deleted!',
                                text: 'Your product has been deleted.',
                                icon: 'success',
                                timer: 1500,
                                showConfirmButton: false
                            });

                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        })
                        .catch(err => {
                            console.error('Error:', err);
                            Swal.fire('Error!', 'Failed to delete product.', 'error');
                        });
                }
            });
        }

        function saveOrderStatus() {
            const form = document.getElementById('updateStatusForm');
            const formData = new FormData(form);

            fetch('<?= BASE_URL ?>/farmer/updateOrderStatus', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {

                        const orderId = formData.get('order_id');
                        const newStatus = document.getElementById('update-status-select').value;

                        // 🔥 Find correct row in order display table
                        const row = document.querySelector(`tr[data-order-id="${orderId}"]`);
                        if (!row) return;

                        // 🔥 Find the status badge inside that row
                        const badge = row.querySelector('.status-badge');

                        // 🔥 Update text
                        badge.innerText = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);

                        // 🔥 Update class (so color changes)
                        badge.className = 'status-badge ' + newStatus;

                        // 🔥 Disable button if delivered
                        if (newStatus === 'delivered') {
                            const btn = row.querySelector('.btn-view');
                            btn.disabled = true;
                            btn.style.cursor = 'not-allowed';
                            btn.style.opacity = 0.6;
                        }

                        closeOrderModal();
                    } else {
                        alert('Failed: ' + data.message);
                    }
                })
                .catch(err => console.error(err));
        }

        // Chart initialization
        // const daysInMonth = Array.from({
        //     length: 30
        // }, (_, i) => `Day ${i + 1}`);
        const daysInMonth = <?= json_encode($data['labels']) ?>;
        const salesData = <?= json_encode($data['sales']) ?>;
        const ordersData = <?= json_encode($data['orders']) ?>;

        const ctxSales = document.getElementById('salesChart')?.getContext('2d');
        if (ctxSales) {
            new Chart(ctxSales, {
                type: 'line',
                data: {
                    labels: daysInMonth,
                    datasets: [{
                        label: 'Daily Sales (MMK)',
                        data: salesData,
                        borderColor: '#D4A373',
                        backgroundColor: 'rgba(212, 163, 115, 0.05)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        }

        const ctxOrders = document.getElementById('ordersChart')?.getContext('2d');
        if (ctxOrders) {
            new Chart(ctxOrders, {
                type: 'bar',
                data: {
                    labels: daysInMonth,
                    datasets: [{
                        label: 'Daily Orders',
                        data: ordersData,
                        backgroundColor: '#0B2920',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        }

        function updateBadge() {
            fetch('<?= BASE_URL ?>/farmer/getUnreadOrderCount', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(response => response.ok ? response.json() : { total: 0 })
                .then(data => {
                    const badge = document.getElementById('orderBadge');
                    if (!badge) return;

                    if (data.total > 0) {
                        badge.style.display = "inline-block";
                        badge.textContent = data.total;
                    } else {
                        badge.style.display = "none";
                    }
                })
                .catch(() => {});
        }

        // refresh every 5 seconds
        setInterval(updateBadge, 5000);
        updateBadge();

        function openOrders() {
            const badge = document.getElementById('orderBadge');
            if (badge) badge.style.display = "none";
            showSection('orders-section');
        }
        // Window click handler
        window.onclick = function(event) {
            const editModal = document.getElementById('editModal');
            const orderModal = document.getElementById('orderDetailModal');
            const userDropdown = document.getElementById("userDropdown");

            if (event.target == editModal) editModal.style.display = 'none';
            if (event.target == orderModal) orderModal.style.display = 'none';

            if (!event.target.closest('.user-trigger') && userDropdown) {
                userDropdown.classList.remove("show");
            }
        }
    </script>

    <!-- Deep-link support: /farmer/dashboard?section=orders or #my-products-section -->
    <script>
        (function() {
            const params = new URLSearchParams(window.location.search);
            const hash = window.location.hash.replace('#', '');
            const allowed = ['dashboard-section', 'my-products-section', 'add-product-section', 'orders-section', 'profile-section'];
            const sectionFromQuery = params.get('section') ? params.get('section') + '-section' : '';
            const target = allowed.includes(sectionFromQuery) ? sectionFromQuery : (allowed.includes(hash) ? hash : '');
            if (target) {
                showSection(target);
            }
        })();
    </script>
</body>

</html>