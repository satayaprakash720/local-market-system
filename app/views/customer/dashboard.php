<?php
require_once __DIR__ . '/../../../core/helpers.php';
$base_url = BASE_URL;
$current_page = $_GET['page'] ?? 'dashboard';
$shipping = $shipping ?? 0;
$total = $total ?? 0;
$subtotal = $subtotal ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Dashboard | AgriLink</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    :root {
        --primary-deep: #0B2920;
        --primary-light: #1B4332;
        --gold-harvest: #D4A373;
        --soft-white: #f8f9fa;
        --text-gray: #5E6D68;
        --sidebar-width: 280px;
        --sidebar-collapsed: 80px;
        --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
        --transition-smooth: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --nav-height: 70px;
        --bg-gray: #f8f9fa;
    }

    body {
        font-family: 'Outfit', sans-serif;
        background-color: var(--bg-gray);
        display: flex;
        min-height: 100vh;
        overflow: hidden;
    }

    /* ==================== SIDEBAR STYLES ==================== */
    .sidebar {
        width: var(--sidebar-width);
        background-color: var(--primary-deep);
        position: fixed;
        height: 100vh;
        overflow-y: auto;
        transition: var(--transition-smooth);
        z-index: 1000;
        color: rgba(255, 255, 255, 0.6);
    }

    .sidebar.collapsed {
        width: var(--sidebar-collapsed);
    }

    .sidebar-header {
        padding: 0.93rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        background:#ffffff;
    }

    .sidebar-header .brand {
        font-size: 1.3rem;
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        color: white;
        text-decoration: none;
        white-space: nowrap;
        display: flex;
        align-items: center;
       
    }

    .sidebar-header .brand i {
           display: flex;
    color: var(--gold-harvest);
    font-size: 1.8rem;
    margin-right: 10px; /* Adjust this value to increase the gap */

    }

    .sidebar-header .brand span:first-of-type {
        color: white;
    }

    .sidebar-header .brand span:last-of-type {
        color: var(--gold-harvest);
    }

    .sidebar.collapsed .brand span {
        display: none;
    }

    .toggle-btn {
        background: none;
        border: none;
        color: rgba(255, 255, 255, 0.6);
        cursor: pointer;
        font-size: 1.2rem;
        padding: 8px;
        border-radius: 8px;
        transition: var(--transition-smooth);
    }

    .toggle-btn:hover {
        background: rgba(255, 255, 255, 0.05);
        color: var(--gold-harvest);
    }

    .user-info {
        padding: 2rem 1.5rem;
        text-align: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        cursor: pointer;
        transition: var(--transition-smooth);
    }

    .user-info:hover {
        background: rgba(255, 255, 255, 0.03);
    }

    .user-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        border: 2px solid var(--gold-harvest);
        margin: 0 auto 12px;
        padding: 5px;
        overflow: hidden;
    }

    .user-avatar img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .sidebar.collapsed .user-info h4,
    .sidebar.collapsed .user-info p {
        display: none;
    }

    .user-info h4 {
        color: white;
        margin-bottom: 5px;
        font-size: 1rem;
        font-weight: 600;
    }

    .user-info p {
        color: var(--gold-harvest);
        font-size: 0.7rem;
        text-transform: uppercase;
    }

    .nav-menu {
        padding: 1rem 0.75rem;
        list-style: none;
    }

    .nav-item {
        list-style: none;
        margin-bottom: 5px;
    }

    .nav-link {
        display: flex;
        align-items: center;
        padding: 12px 18px;
        color: rgba(255, 255, 255, 0.6);
        text-decoration: none;
        border-radius: 10px;
        transition: var(--transition-smooth);
        white-space: nowrap;
        font-size: 0.9rem;
    }

    .nav-link:hover {
        background: rgba(255, 255, 255, 0.05);
        color: white;
    }

    .nav-link.active {
        background: var(--primary-light);
        color: var(--gold-harvest);
        font-weight: 600;
    }

    .nav-link i {
        width: 24px;
        font-size: 1.1rem;
    }

    .nav-link span {
        margin-left: 12px;
    }

    .sidebar.collapsed .nav-link span {
        display: none;
    }

    .cart-badge {
        background: var(--gold-harvest);
        color: var(--primary-deep);
        padding: 2px 8px;
        border-radius: 20px;
        margin-left: auto;
        font-size: 0.7rem;
        font-weight: 700;
    }

    /* ==================== MAIN CONTENT ==================== */
    .main-content {
        flex: 1;
        margin-left: var(--sidebar-width);
        transition: var(--transition-smooth);
        height: 100vh;
        overflow-y: auto;
        background: var(--bg-gray);
    }

    .main-content.expanded {
        margin-left: var(--sidebar-collapsed);
    }

    .top-bar {
        height: var(--nav-height);
        background: white;
        padding: 0 30px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid #eeeeee;
        position: sticky;
        top: 0;
        z-index: 99;
    }

    .menu-toggle {
        display: none;
        background: none;
        border: none;
        font-size: 1.4rem;
        color: var(--primary-deep);
        cursor: pointer;
        padding: 8px;
        border-radius: 8px;
        transition: var(--transition-smooth);
    }

    .menu-toggle:hover {
        background: rgba(212, 163, 115, 0.1);
        color: var(--gold-harvest);
    }

    .page-title {
        font-size: 1.3rem;
        color: var(--primary-deep);
        font-weight: 600;
        position: relative;
        padding-bottom: 8px;
    }

    .page-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 40px;
        height: 3px;
        background: var(--gold-harvest);
        border-radius: 2px;
    }

    .logout-btn {
        background: var(--gold-harvest);
        color: white;
        border: none;
        padding: 10px 25px;
        border-radius: 12px;
        cursor: pointer;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: var(--transition-smooth);
        box-shadow: 0 5px 15px rgba(212, 163, 115, 0.2);
    }

    .logout-btn:hover {
        background: var(--primary-deep);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(11, 41, 32, 0.2);
    }

    .content-wrapper {
        padding: 0 40px 40px 40px;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* ==================== WELCOME CARD ==================== */
    .welcome-card {
        background: white;
        padding: 35px;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        margin-bottom: 30px;
        margin-top: 30px;
        border: 1px solid #f0f0f0;
        position: relative;
        overflow: hidden;
    }

    .welcome-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 200px;
        height: 200px;
        background: linear-gradient(135deg, transparent 50%, rgba(212, 163, 115, 0.05) 100%);
        border-radius: 50%;
    }

    .welcome-card h1 {
        color: var(--primary-deep);
        margin-bottom: 10px;
        font-size: 1.8rem;
    }

    .welcome-card p {
        color: var(--text-gray);
    }

    /* ==================== STATS CARDS ==================== */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 15px;
        box-shadow: var(--card-shadow);
        text-align: left;
        transition: var(--transition-smooth);
        border-left: 5px solid var(--primary-deep);
        border: 1px solid #f0f0f0;
    }

    .stat-card i {
        font-size: 2rem;
        color: var(--gold-harvest);
        margin-bottom: 15px;
    }

    .stat-card h3 {
        color: #bbb;
        font-size: 0.75rem;
        text-transform: uppercase;
        font-weight: 700;
        margin-bottom: 5px;
        letter-spacing: 0.5px;
    }

    .stat-card p {
        font-size: 2rem;
        font-weight: 700;
        color: #333;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(11, 41, 32, 0.05);
    }

    /* ==================== ACTION GRID ==================== */
    .action-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .action-card {
        background: white;
        padding: 30px 25px;
        border-radius: 15px;
        box-shadow: var(--card-shadow);
        text-align: center;
        text-decoration: none;
        color: var(--primary-deep);
        transition: var(--transition-smooth);
        border: 1px solid #f0f0f0;
        display: block;
    }

    .action-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(11, 41, 32, 0.05);
        border-color: var(--gold-harvest);
    }

    .action-card i {
        font-size: 2.5rem;
        color: var(--gold-harvest);
        margin-bottom: 15px;
        transition: var(--transition-smooth);
    }

    .action-card:hover i {
        transform: scale(1.1);
    }

    .action-card h4 {
        margin-bottom: 8px;
        font-size: 1.1rem;
        color: var(--primary-deep);
    }

    .action-card p {
        color: var(--text-gray);
        font-size: 0.9rem;
    }

    /* ==================== CART STYLES ==================== */
    .cart-container {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 30px;
        margin-top: 30px;
    }

    .cart-items {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: var(--card-shadow);
        border: 1px solid #f0f0f0;
    }

    .cart-item {
        display: grid;
        grid-template-columns: 120px 1fr auto;
        gap: 25px;
        padding: 25px 0;
        border-bottom: 1px solid #f0f0f0;
        transition: var(--transition-smooth);
    }

    .cart-item:last-child {
        border-bottom: none;
    }

    .cart-item:hover {
        background: #fafaf8;
        padding-left: 15px;
        padding-right: 15px;
        border-radius: 15px;
    }

    .item-image {
        border-radius: 12px;
        overflow: hidden;
    }

    .item-image img {
        width: 120px;
        height: 120px;
        object-fit: cover;
        transition: transform 0.3s;
    }

    .item-image:hover img {
        transform: scale(1.1);
    }

    .item-details h3 {
        margin: 0 0 8px 0;
        color: var(--primary-deep);
        font-size: 1.1rem;
    }

    .item-price {
        color: var(--gold-harvest);
        font-weight: 700;
        font-size: 1.2rem;
        margin: 8px 0;
    }

    .item-quantity {
        display: inline-flex;
        align-items: center;
        background: #f5f5f5;
        border-radius: 50px;
        padding: 3px;
        margin-top: 10px;
    }

    .quantity-btn {
        background: white;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        cursor: pointer;
        font-weight: 700;
        color: var(--primary-deep);
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        transition: var(--transition-smooth);
    }

    .quantity-btn:hover {
        background: var(--gold-harvest);
        color: white;
        transform: scale(1.1);
    }

    .quantity-input {
        width: 45px;
        text-align: center;
        border: none;
        background: transparent;
        font-weight: 600;
        color: var(--primary-deep);
        font-size: 1rem;
    }

    .item-total {
        text-align: right;
    }

    .item-total > div:first-child {
        font-weight: 700;
        font-size: 1.3rem;
        color: var(--primary-deep);
        margin-bottom: 10px;
    }

    .remove-btn {
        color: #ff7675;
        cursor: pointer;
        font-size: 0.9rem;
        transition: var(--transition-smooth);
    }

    .remove-btn:hover {
        color: #e74c3c;
        transform: scale(1.05);
    }

    /* Cart Summary */
    .cart-summary {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: var(--card-shadow);
        border: 1px solid #f0f0f0;
        position: sticky;
        top: 90px;
        height: fit-content;
    }

    .cart-summary h2 {
        margin-bottom: 20px;
        color: var(--primary-deep);
        font-size: 1.2rem;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 15px 0;
        border-bottom: 1px dashed #e0e0e0;
        color: var(--text-gray);
    }

    .summary-row.total {
        font-weight: 700;
        font-size: 1.3rem;
        color: var(--gold-harvest);
        border-bottom: none;
        padding-top: 20px;
    }

    .checkout-btn {
        background: var(--gold-harvest);
        color: white;
        border: none;
        width: 100%;
        padding: 15px 30px;
        border-radius: 12px;
        font-weight: 700;
        font-size: 1rem;
        cursor: pointer;
        margin-top: 25px;
        transition: var(--transition-smooth);
    }

    .checkout-btn:hover {
        background: var(--primary-deep);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(11, 41, 32, 0.2);
    }

    .continue-shopping {
        display: block;
        text-align: center;
        margin-top: 15px;
        color: var(--gold-harvest);
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: var(--transition-smooth);
    }

    .continue-shopping:hover {
        color: var(--primary-deep);
        transform: translateX(-5px);
    }

    /* ==================== ORDERS STYLES ==================== */
    .orders-grid {
        display: grid;
        gap: 25px;
        margin-top: 30px;
    }

    .order-card {
        background: white;
        border-radius: 20px;
        padding: 25px;
        box-shadow: var(--card-shadow);
        border: 1px solid #f0f0f0;
        transition: var(--transition-smooth);
    }

    .order-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(11, 41, 32, 0.05);
        border-color: var(--gold-harvest);
    }

    .order-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 20px;
        border-bottom: 2px solid #f5f5f5;
        margin-bottom: 20px;
    }

    .order-number {
        font-weight: 700;
        font-size: 1.1rem;
        color: var(--gold-harvest);
    }

    .order-status {
        padding: 5px 15px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .status-pending {
        background: #fff4e6;
        color: #fd7e14;
    }

    .status-confirmed, .status-shipped {
        background: #e7f5ff;
        color: #228be6;
    }

    .status-delivered {
        background: #ebfbee;
        color: #40c057;
    }

    .status-cancelled {
        background: #ffe6e6;
        color: #e74c3c;
    }

    .order-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }

    .detail-item {
        color: var(--text-gray);
        font-size: 0.9rem;
    }

    .detail-item strong {
        color: var(--primary-deep);
        display: block;
        margin-bottom: 5px;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .view-btn {
        background: var(--gold-harvest);
        color: white;
        border: none;
        padding: 10px 25px;
        border-radius: 10px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        font-weight: 600;
        font-size: 0.9rem;
        transition: var(--transition-smooth);
        box-shadow: 0 5px 15px rgba(212, 163, 115, 0.2);
    }

    .view-btn:hover {
        background: var(--primary-deep);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(11, 41, 32, 0.2);
    }

    /* ==================== ORDER DETAILS ==================== */
    .order-header-detail {
        background: white;
        padding: 35px;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        margin-bottom: 30px;
        margin-top: 30px;
        border: 1px solid #f0f0f0;
    }

    .order-number-detail {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--gold-harvest);
        margin-bottom: 15px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 25px;
        margin-top: 25px;
    }

    .info-box {
        background: #f9f9f9;
        padding: 25px;
        border-radius: 15px;
        border: 1px solid #f0f0f0;
    }

    .info-box h3 {
        color: var(--primary-deep);
        margin-bottom: 15px;
        font-size: 1rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-box h3 i {
        color: var(--gold-harvest);
    }

    .info-box p {
        margin: 10px 0;
        color: var(--text-gray);
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-box p i {
        width: 20px;
        color: var(--gold-harvest);
    }

    .items-table {
        background: white;
        padding: 30px;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        border: 1px solid #f0f0f0;
    }

    .items-table h2 {
        margin-bottom: 20px;
        color: var(--primary-deep);
        font-size: 1.2rem;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        text-align: left;
        padding: 15px 10px;
        color: #999;
        font-weight: 600;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #eee;
    }

    td {
        padding: 15px 10px;
        border-bottom: 1px solid #f0f0f0;
        color: #444;
        font-size: 0.95rem;
    }

    .total-row {
        font-weight: 700;
        color: var(--gold-harvest);
        font-size: 1.2rem;
    }

    /* ==================== CHECKOUT STYLES ==================== */
    .checkout-grid {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 30px;
        margin-top: 30px;
    }

    .checkout-form {
        background: white;
        padding: 35px;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        border: 1px solid #f0f0f0;
    }

    .checkout-form h2 {
        margin-bottom: 25px;
        color: var(--primary-deep);
        font-size: 1.2rem;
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
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-group input,
    .form-group textarea,
    .form-group select {
        width: 100%;
        padding: 14px;
        border: 1.5px solid #eee;
        border-radius: 12px;
        font-family: 'Outfit', sans-serif;
        font-size: 0.95rem;
        transition: var(--transition-smooth);
        background: #fafafa;
    }

    .form-group input:focus,
    .form-group textarea:focus,
    .form-group select:focus {
        outline: none;
        border-color: var(--gold-harvest);
        background: white;
        box-shadow: 0 5px 15px rgba(212, 163, 115, 0.1);
    }

    .form-group input[readonly] {
        background: #f0f0f0;
        cursor: not-allowed;
        color: #666;
    }

    .order-summary {
        background: white;
        padding: 35px;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        border: 1px solid #f0f0f0;
        height: fit-content;
        position: sticky;
        top: 90px;
    }

    .order-summary h2 {
        margin-bottom: 25px;
        color: var(--primary-deep);
        font-size: 1.2rem;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid #eee;
        color: var(--text-gray);
        font-size: 0.95rem;
    }

    .summary-total {
        font-weight: 700;
        font-size: 1.3rem;
        color: var(--gold-harvest);
        padding-top: 20px;
        display: flex;
        justify-content: space-between;
    }

    /* ==================== PROFILE STYLES ==================== */
    .profile-container {
        max-width: 700px;
        margin: 30px auto 0;
    }

    .profile-card {
        background: white;
        padding: 40px;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        border: 1px solid #f0f0f0;
    }

    .profile-avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        border: 3px solid var(--gold-harvest);
        margin: 0 auto 20px;
        padding: 5px;
        overflow: hidden;
    }

    .profile-avatar img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .profile-field {
        margin-bottom: 20px;
        padding: 15px 20px;
        background: #f9f9f9;
        border-radius: 12px;
        border: 1px solid #f0f0f0;
    }

    .profile-field label {
        display: block;
        color: #999;
        font-size: 0.7rem;
        margin-bottom: 5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 700;
    }

    .profile-field .value {
        color: var(--primary-deep);
        font-weight: 600;
        font-size: 1rem;
    }

    .edit-profile-btn {
        background: var(--gold-harvest);
        color: white;
        border: none;
        padding: 15px 30px;
        border-radius: 12px;
        font-weight: 700;
        width: 100%;
        cursor: pointer;
        margin-top: 25px;
        transition: var(--transition-smooth);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 1rem;
    }

    .edit-profile-btn:hover {
        background: var(--primary-deep);
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(11, 41, 32, 0.2);
    }

    /* ==================== EMPTY STATES ==================== */
    .empty-state {
        text-align: center;
        padding: 60px 40px;
        color: var(--text-gray);
        background: white;
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        border: 1px solid #f0f0f0;
        margin-top: 30px;
    }

    .empty-state i {
        font-size: 4rem;
        color: #ddd;
        margin-bottom: 20px;
    }

    .empty-state h2 {
        color: var(--primary-deep);
        margin-bottom: 10px;
        font-size: 1.5rem;
    }

    .empty-state p {
        margin-bottom: 20px;
        color: var(--text-gray);
    }

    .empty-state .continue-shopping {
        display: inline-block;
        margin-top: 20px;
        color: var(--gold-harvest);
        text-decoration: none;
        font-weight: 600;
        transition: var(--transition-smooth);
        padding: 12px 30px;
        border: 2px solid var(--gold-harvest);
        border-radius: 10px;
    }

    .empty-state .continue-shopping:hover {
        background: var(--gold-harvest);
        color: white;
        transform: translateY(-2px);
    }

    /* ==================== SWEET ALERT CUSTOMIZATION ==================== */
    .swal2-input,
    .swal2-textarea {
        margin: 10px 0 !important;
        border-radius: 10px !important;
        border: 1.5px solid #eee !important;
        font-family: 'Outfit', sans-serif !important;
    }

    .swal2-input:focus,
    .swal2-textarea:focus {
        border-color: var(--gold-harvest) !important;
        box-shadow: 0 0 0 3px rgba(212, 163, 115, 0.1) !important;
    }

    .swal2-confirm {
        background-color: var(--gold-harvest) !important;
    }

    .swal2-cancel {
        background-color: var(--primary-deep) !important;
    }

    /* ==================== RESPONSIVE DESIGN ==================== */

    /* Large Tablets */
    @media (max-width: 1024px) {

        .cart-container,
        .checkout-grid {
            grid-template-columns: 1fr;
        }

        .cart-summary,
        .order-summary {
            position: static;
        }
    }

    /* Medium Tablets */
    @media (max-width: 992px) {
        .menu-toggle {
            display: block;
        }

        .sidebar {
            left: calc(-1 * var(--sidebar-width));
            box-shadow: none;
        }

        .sidebar.active {
            left: 0;
            box-shadow: 2px 0 30px rgba(0, 0, 0, 0.15);
        }

        .main-content {
            margin-left: 0 !important;
        }

        .content-wrapper {
            padding: 0 20px 20px 20px;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    /* Mobile */
    @media (max-width: 768px) {
        .top-bar {
            padding: 0 20px;
        }

        .stats-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .action-grid {
            grid-template-columns: 1fr;
        }

        .cart-item {
            grid-template-columns: 1fr;
            text-align: center;
            gap: 15px;
        }

        .item-image {
            margin: 0 auto;
        }

        .item-image img {
            width: 150px;
            height: 150px;
        }

        .item-total {
            text-align: center;
        }

        .order-header {
            flex-direction: column;
            gap: 12px;
            align-items: flex-start;
        }

        .order-details {
            grid-template-columns: 1fr;
            gap: 15px;
        }

        .info-grid {
            grid-template-columns: 1fr;
        }

        .profile-card {
            padding: 25px;
        }

        .logout-text {
            display: none;
        }

        .logout-btn {
            padding: 10px 15px;
        }

        .logout-btn i {
            margin: 0;
        }

        .page-title::after {
            width: 30px;
        }

        .welcome-card {
            padding: 25px;
            margin-top: 20px;
        }

        .welcome-card h1 {
            font-size: 1.5rem;
        }
    }

    /* Small Mobile */
    @media (max-width: 576px) {
        .stat-card p {
            font-size: 1.6rem;
        }

        .cart-summary,
        .checkout-form,
        .order-summary,
        .items-table,
        .order-header-detail {
            padding: 20px;
        }

        .item-image img {
            width: 120px;
            height: 120px;
        }

        .order-number-detail {
            font-size: 1.3rem;
        }

        table {
            font-size: 0.9rem;
        }

        th,
        td {
            padding: 10px 5px;
        }

        .profile-avatar {
            width: 90px;
            height: 90px;
        }

        .profile-field {
            padding: 12px 15px;
        }

        .empty-state {
            padding: 40px 20px;
        }

        .empty-state i {
            font-size: 3rem;
        }

        .empty-state h2 {
            font-size: 1.3rem;
        }
    }

    /* Extra Small Mobile */
    @media (max-width: 400px) {
        .page-title {
            font-size: 1.1rem;
        }

        .cart-summary h2,
        .checkout-form h2,
        .order-summary h2 {
            font-size: 1.1rem;
        }

        .item-details h3 {
            font-size: 1rem;
        }

        .item-price {
            font-size: 1rem;
        }

        .checkout-btn,
        .view-btn,
        .edit-profile-btn {
            padding: 12px 20px;
            font-size: 0.9rem;
        }
    }

    /* Scrollbar Styling */
    ::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    ::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
        background: var(--gold-harvest);
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: var(--primary-deep);
    }

    /* Loading States */
    .btn-submit.loading,
    .checkout-btn.loading {
        position: relative;
        color: transparent;
        pointer-events: none;
    }

    .btn-submit.loading::after,
    .checkout-btn.loading::after {
        content: '';
        position: absolute;
        width: 20px;
        height: 20px;
        top: 50%;
        left: 50%;
        margin-left: -10px;
        margin-top: -10px;
        border: 2px solid rgba(255, 255, 255, 0.3);
        border-radius: 50%;
        border-top-color: white;
        animation: spin 0.8s linear infinite;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }
</style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
           
            <a href="<?= BASE_URL ?>/" class="brand">
                <i class="fa-solid fa-leaf" style="color:#D4A373; font-size:26px;"></i>
                <span style="color:#1B4332;">Agri</span><span style="color:#D4A373;">Link</span>
            </a>
            <button class="toggle-btn" onclick="toggleSidebar()">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>

        <div class="user-info">
            <div class="user-avatar">
                <!-- <i class="fa-solid fa-user"></i> -->
                    <img src="<?= BASE_URL ?>/<?php echo htmlspecialchars($customer['profile_image'] ?? 'uploads/profiles/placeholder.png'); ?>" alt="Customer" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
            </div>
            <h4><?= htmlspecialchars($customer['name']) ?></h4>
            <p><?= htmlspecialchars($customer['email']) ?></p>
        </div>

        <ul class="nav-menu">
            <li class="nav-item">
                <a href="<?= $base_url ?>/customer/dashboard" class="nav-link <?= $current_page == 'dashboard' ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= $base_url ?>/customer/dashboard?page=cart" class="nav-link <?= $current_page == 'cart' ? 'active' : '' ?>">
                    <i class="fa-solid fa-shopping-cart"></i>
                    <span>My Cart</span>
                    <?php if (isset($cartCount) && $cartCount > 0): ?>
                        <span class="cart-badge"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= $base_url ?>/customer/dashboard?page=orders" class="nav-link <?= $current_page == 'orders' ? 'active' : '' ?>">
                    <i class="fa-solid fa-clipboard-list"></i>
                    <span>My Orders</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= $base_url ?>/customer/dashboard?page=profile" class="nav-link <?= $current_page == 'profile' ? 'active' : '' ?>">
                    <i class="fa-solid fa-user"></i>
                    <span>Profile</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= $base_url ?>/marketplace" class="nav-link">
                    <i class="fa-solid fa-store"></i>
                    <span>Marketplace</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <div class="top-bar">
            <button class="menu-toggle" onclick="toggleMobileMenu()">
                <i class="fa-solid fa-bars"></i>
            </button>
            <h1 class="page-title">
                <?php
                $titles = [
                    'dashboard' => 'Dashboard',
                    'cart' => 'Shopping Cart',
                    'orders' => 'My Orders',
                    'orderDetails' => 'Order Details',
                    'checkout' => 'Checkout',
                    'profile' => 'Profile Settings'
                ];
                echo $titles[$current_page] ?? 'Dashboard';
                ?>
            </h1>
            <a href="<?= $base_url ?>/customer/logout" class="logout-btn">
                <i class="fa-solid fa-sign-out-alt"></i>
                <span class="logout-text">Logout</span>
            </a>
        </div>

        <div class="content-wrapper">
            <?php if (!empty($_SESSION['success'])): ?>
                <div style="background:#e8f5e9;color:#1b5e20;padding:12px 18px;border-radius:10px;margin-bottom:18px;font-weight:600;">
                    <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($_SESSION['error'])): ?>
                <div style="background:#fdecea;color:#b71c1c;padding:12px 18px;border-radius:10px;margin-bottom:18px;font-weight:600;">
                    <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            <?php
            // ==================== DASHBOARD HOME PAGE ====================
            if ($current_page == 'dashboard'): 
                // Get stats
                $orderCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = ?");
                $orderCountStmt->execute([$_SESSION['user_id']]);
                $orderCount = $orderCountStmt->fetchColumn();

                $reviewCountStmt = $this->pdo->prepare("SELECT COUNT(*) FROM reviews WHERE customer_id = ?");
                $reviewCountStmt->execute([$_SESSION['user_id']]);
                $reviewCount = $reviewCountStmt->fetchColumn();
            ?>
                <div class="welcome-card">
                    <h1>Welcome back, <?= htmlspecialchars($customer['name']) ?>! 👋</h1>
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

            <?php 
            // ==================== CART PAGE ====================
            elseif ($current_page == 'cart'): 
                if (empty($cartItems)):
            ?>
                <div class="empty-state">
                    <i class="fa-solid fa-shopping-cart"></i>
                    <h2>Your cart is empty</h2>
                    <p>Looks like you haven't added any products yet.</p>
                    <a href="<?= $base_url ?>/marketplace" class="continue-shopping">
                    ←Continue Shopping
                    </a>
                </div>
            <?php else: ?>
                <div class="cart-container">
                    <div class="cart-items">
                        <?php foreach ($cartItems as $item): ?>
                            <div class="cart-item" id="cart-item-<?= $item['id'] ?>">
                                <div class="item-image">
                                    <img src="<?= $base_url ?>/uploads/products/<?= htmlspecialchars($item['image'] ?? 'default-product.jpg') ?>" 
                                         onerror="this.src='<?= $base_url ?>/uploads/products/default-product.jpg'">
                                </div>
                                <div class="item-details">
                                    <h3><?= htmlspecialchars($item['name']) ?></h3>
                                    <p style="color: var(--text-gray); margin: 5px 0;">
                                        Farmer: <?= htmlspecialchars($item['farmer_name']) ?>
                                    </p>
                                    <div class="item-price">
                                        <?= number_format($item['price']) ?> MMK / <?= htmlspecialchars($item['unit_name'] ?? 'unit') ?>
                                    </div>
                                    <div class="item-quantity">
                                        <button class="quantity-btn" onclick="updateQuantity(<?= $item['id'] ?>, -1)">-</button>
                                        <input type="text" class="quantity-input" id="qty-<?= $item['id'] ?>" 
                                               value="<?= $item['quantity'] ?>" readonly>
                                        <button class="quantity-btn" onclick="updateQuantity(<?= $item['id'] ?>, 1)">+</button>
                                    </div>
                                </div>
                                <div class="item-total">
                                    <div style="font-weight: 700; font-size: 1.2rem;">
                                        <?= number_format($item['price'] * $item['quantity']) ?> MMK
                                    </div>
                                    <div class="remove-btn" onclick="removeFromCart(<?= $item['id'] ?>)">
                                        <i class="fa-solid fa-trash"></i> Remove
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cart-summary">
                        <h2 style="margin-bottom: 20px;">Order Summary</h2>
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <span><?= number_format($subtotal) ?> MMK</span>
                        </div>
                        <div class="summary-row">
                            <span>Shipping</span>
                            <span><?= number_format($shipping) ?> MMK</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total</span>
                            <span><?= number_format($total) ?> MMK</span>
                        </div>
                        <a href="<?= $base_url ?>/customer/dashboard?page=checkout">
                            <button class="checkout-btn">Proceed to Checkout</button>
                        </a>
                        <a href="<?= $base_url ?>/marketplace" class="continue-shopping" style="display: block; text-align: center; margin-top: 15px;">
                            Continue Shopping
                        </a>
                    </div>
                </div>
            <?php 
                endif;

            // ==================== ORDERS PAGE ====================
            elseif ($current_page == 'orders'): 
                if (empty($orders)):
            ?>
                <div class="empty-state">
                    <i class="fa-solid fa-box-open"></i>
                    <h2>No Orders Yet</h2>
                    <p>You haven't placed any orders yet.</p>
                    <a href="<?= $base_url ?>/marketplace" class="continue-shopping">Start Shopping →</a>
                </div>
            <?php else: ?>
                <div class="orders-grid">
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div>
                                    <span class="order-number"><?= htmlspecialchars($order['order_number']) ?></span>
                                    <span style="margin-left: 15px; color: var(--text-gray);">
                                        <?= date('M d, Y', strtotime($order['created_at'])) ?>
                                    </span>
                                </div>
                                <span class="order-status status-<?= $order['order_status'] ?>">
                                    <?= ucfirst($order['order_status']) ?>
                                </span>
                            </div>
                            
                            <div class="order-details">
                                <div class="detail-item">
                                    <strong>Farmer</strong>
                                    <?= htmlspecialchars($order['farmer_name']) ?>
                                </div>
                                <div class="detail-item">
                                    <strong>Total Amount</strong>
                                    <?= number_format($order['total_amount']) ?> MMK
                                </div>
                                <div class="detail-item">
                                    <strong>Payment</strong>
                                    <?= ucfirst($order['payment_method']) ?>
                                </div>
                            </div>

                            <a href="<?= $base_url ?>/customer/dashboard?page=orderDetails&id=<?= $order['id'] ?>" class="view-btn">
                                View Details
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php 
                endif;

            // ==================== ORDER DETAILS PAGE ====================
            elseif ($current_page == 'orderDetails'): 
            ?>
                <div class="order-header-detail">
                    <div class="order-number-detail"><?= htmlspecialchars($order['order_number']) ?></div>
                    <span class="order-status status-<?= $order['order_status'] ?>">
                        <?= ucfirst($order['order_status']) ?>
                    </span>
                    <span style="color: var(--text-gray); margin-left: 15px;">
                        Placed on <?= date('F d, Y', strtotime($order['created_at'])) ?>
                    </span>

                    <div class="info-grid">
                        <div class="info-box">
                            <h3>Farmer Information</h3>
                            <p><strong><?= htmlspecialchars($order['farmer_name']) ?></strong></p>
                            <p><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($order['farmer_phone'] ?? 'N/A') ?></p>
                            <p><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($order['farmer_address'] ?? 'N/A') ?></p>
                        </div>

                        <div class="info-box">
                            <h3>Delivery Information</h3>
                            <p><i class="fa-solid fa-user"></i> <?= htmlspecialchars($order['shipping_address']) ?></p>
                            <p><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($order['phone']) ?></p>
                        </div>

                        <div class="info-box">
                            <h3>Payment Information</h3>
                            <p>Method: <?= ucfirst($order['payment_method']) ?></p>
                            <!-- <p>Status: <?= ucfirst($order['payment_status'] ?? 'pending') ?></p> -->
                             <p class="order-status<?= $order['order_status'] ?>">Status:
                        <?= ucfirst($order['order_status']) ?>
            </p>
                            <p>Total: <?= number_format($order['total_amount']) ?> MMK</p>
                        </div>
                    </div>
                </div>

                <div class="items-table">
                    <h2 style="margin-bottom: 20px;">Order Items</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                                    <td><?= $item['quantity'] ?> <?= htmlspecialchars($item['unit'] ?? '') ?></td>
                                    <td><?= number_format($item['price']) ?> MMK</td>
                                    <td><?= number_format($item['subtotal']) ?> MMK</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" style="text-align: right; font-weight: 700;">Total:</td>
                                <td class="total-row"><?= number_format($order['total_amount']) ?> MMK</td>
                            </tr>
                        </tfoot>
                    </table>

                    <?php if (!empty($order['notes'])): ?>
                        <div style="margin-top: 20px; padding: 15px; background: #f9f9f9; border-radius: 10px;">
                            <strong>Order Notes:</strong>
                            <p style="color: var(--text-gray); margin-top: 5px;"><?= nl2br(htmlspecialchars($order['notes'])) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

            <?php 
            // ==================== CHECKOUT PAGE ====================
            elseif ($current_page == 'checkout'): 
            ?>
                <div class="checkout-grid">
                    <form class="checkout-form" method="POST" action="<?= $base_url ?>/customer/placeOrder">
                        <h2 style="margin-bottom: 20px;">Shipping Information</h2>
                        
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($customer['name'] ?? '') ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($customer['email'] ?? '') ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Delivery Address *</label>
                            <textarea name="address" rows="3" required><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Payment Method *</label>
                            <select name="payment_method" required>
                                <option value="cod">Cash on Delivery</option>
                                <!-- <option value="kbz">KBZ Pay</option>
                                <option value="wave">Wave Money</option> -->
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Order Notes (Optional)</label>
                            <textarea name="notes" rows="3" placeholder="Any special instructions?"></textarea>
                        </div>

                        <button type="submit" class="checkout-btn">Place Order</button>
                    </form>

                    <div class="order-summary">
                        <h2 style="margin-bottom: 20px;">Order Summary</h2>
                        
                        <?php foreach ($cartItems as $item): ?>
                            <div class="summary-item">
                                <span>
                                    <?= htmlspecialchars($item['name']) ?> x <?= $item['quantity'] ?>
                                </span>
                                <span><?= number_format($item['price'] * $item['quantity']) ?> MMK</span>
                            </div>
                        <?php endforeach; ?>

                        <div class="summary-item">
                            <span>Subtotal</span>
                            <span><?= number_format($subtotal) ?> MMK</span>
                        </div>

                        <div class="summary-item">
                            <span>Shipping</span>
                            <span><?= number_format($shipping) ?> MMK</span>
                        </div>

                        <div class="summary-total">
                            <span>Total</span>
                            <span><?= number_format($total) ?> MMK</span>
                        </div>
                    </div>
                </div>

            <?php 
            // ==================== PROFILE PAGE ====================
            elseif ($current_page == 'profile'): 
            ?>
                <div class="profile-container">
                    <div class="profile-card">
                        <div class="profile-avatar">
                            <!-- <i class="fa-solid fa-user"></i> -->
                             <img src="<?= BASE_URL ?>/<?php echo htmlspecialchars($customer['profile_image'] ?? 'uploads/profiles/placeholder.png'); ?>" alt="Customer" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                        </div>
                        
                        <div class="profile-field">
                            <label>Full Name</label>
                            <div class="value"><?= htmlspecialchars($customer['name']) ?></div>
                        </div>

                        <div class="profile-field">
                            <label>Email Address</label>
                            <div class="value"><?= htmlspecialchars($customer['email']) ?></div>
                        </div>

                        <div class="profile-field">
                            <label>Phone Number</label>
                            <div class="value"><?= htmlspecialchars($customer['phone'] ?? 'Not provided') ?></div>
                        </div>

                        <div class="profile-field">
                            <label>Delivery Address</label>
                            <div class="value"><?= htmlspecialchars($customer['address'] ?? 'Not provided') ?></div>
                        </div>

                        <div class="profile-field">
                            <label>Member Since</label>
                            <div class="value"><?= date('F d, Y', strtotime($customer['created_at'] ?? 'now')) ?></div>
                        </div>

                        <button class="edit-profile-btn" onclick="editProfile()">
                            <i class="fa-solid fa-pen-to-square"></i> Edit Profile
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Sidebar toggle for desktop
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            
            // Save preference
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        }

        // Mobile menu toggle
        function toggleMobileMenu() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }

        // Check saved sidebar preference
        if (window.innerWidth > 768) {
            const collapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (collapsed) {
                document.getElementById('sidebar').classList.add('collapsed');
                document.getElementById('mainContent').classList.add('expanded');
            }
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.querySelector('.menu-toggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });

        // Cart functions
        function updateQuantity(cartId, change) {
            const input = document.getElementById('qty-' + cartId);
            let newQty = parseInt(input.value) + change;
            if (newQty < 1) newQty = 1;

            fetch('<?= $base_url ?>/customer/updateCart', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'cart_id=' + cartId + '&quantity=' + newQty
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        function removeFromCart(cartId) {
            Swal.fire({
                title: 'Remove Item?',
                text: 'Are you sure you want to remove this item from your cart?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: 'var(--gold-harvest)',
                cancelButtonColor: 'var(--primary-deep)',
                confirmButtonText: 'Yes, remove it'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('<?= $base_url ?>/customer/removeFromCart', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'cart_id=' + cartId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        }
                    });
                }
            });
        }

        // Profile edit function
        function editProfile() {
            Swal.fire({
                title: 'Edit Profile',
                html: `
                    <input type="text" id="name" class="swal2-input" placeholder="Full Name" value="<?= htmlspecialchars($customer['name']) ?>">
                    <input type="tel" id="phone" class="swal2-input" placeholder="Phone Number" value="<?= htmlspecialchars($customer['phone'] ?? '') ?>">
                    <textarea id="address" class="swal2-textarea" placeholder="Delivery Address"><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
                `,
                confirmButtonText: 'Save Changes',
                showCancelButton: true,
                confirmButtonColor: 'var(--gold-harvest)',
                cancelButtonColor: 'var(--primary-deep)',
                preConfirm: () => {
                    const name = document.getElementById('name').value;
                    const phone = document.getElementById('phone').value;
                    const address = document.getElementById('address').value;
                    
                    return fetch('<?= $base_url ?>/customer/updateProfile', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'name=' + encodeURIComponent(name) + 
                              '&phone=' + encodeURIComponent(phone) + 
                              '&address=' + encodeURIComponent(address)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            throw new Error(data.message || 'Failed to update profile');
                        }
                    })
                    .catch(error => {
                        Swal.showValidationMessage(error.message);
                    });
                }
            });
        }
    </script>
</body>
</html>