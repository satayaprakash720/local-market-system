   <?php
    require_once __DIR__ . '/../../../core/helpers.php';
    $profileImg = !empty($admin['profile_image'])
        ? base_url($admin['profile_image'])
        : base_url('uploads/profiles/placeholder.png');
    $superAdminId = (int)($superAdmin['id'] ?? 0);
    ?>
   <!DOCTYPE html>
   <html lang="en">

   <head>
       <meta charset="UTF-8">
       <title>AgriLink · Admin — complete management system</title>
       <meta name="viewport" content="width=device-width, initial-scale=1.0">
       <!-- Outfit + Playfair, Font Awesome -->
       <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
       <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
       <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
       <!-- Chart.js -->
       <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
       <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
               --sidebar-width: 280px;
               --nav-height: 70px;
               --bg-gray: #f8f9fa;
               --danger: #e63946;
               --success: #2d6a4f;
               --warning: #f4a261;
               --new-highlight: #fff1dd;
               --expiring-bg: #ffebee;
               --expiring-text: #b71c1c;
               --admin-badge: #6f4e37;
           }

           body {
               font-family: 'Outfit', sans-serif;
               background-color: var(--bg-gray);
               height: 100vh;
               display: flex;
               flex-direction: column;
               overflow: hidden;
               color: var(--primary-deep);
           }

           .navbar {
               height: var(--nav-height);
               background: #fff;
               display: flex;
               justify-content: space-between;
               align-items: center;
               padding: 0 20px 0 16px;
               border-bottom: 1px solid #eee;
               flex-shrink: 0;
               z-index: 1002;
           }

           .nav-left {
               display: flex;
               align-items: center;
               gap: 16px;
           }

           .hamburger {
               font-size: 1.5rem;
               color: var(--primary-deep);
               cursor: pointer;
               display: none;
               background: none;
               border: none;
               width: 40px;
               height: 40px;
               border-radius: 8px;
           }

           .hamburger:hover {
               background: #f0f0f0;
           }

           .brand {
               display: flex;
               align-items: center;
           
               font-family: 'Playfair Display', serif;
               font-size: 1.4rem;
               color: var(--primary-deep);
               font-weight: 700;
               text-decoration: none;
               cursor: pointer;
           }
    .brand i {
    display: flex;
    color: var(--gold-harvest);
    font-size: 1.8rem;
    margin-right: 10px; /* Adjust this value to increase the gap */
}



           .logo-icon {
               color: #D4A373;
               font-size: 24px;
           }

           .agri {
               color: #1B4332;
           }

           .link {
               color: #D4A373;
           }

           .admin {
               font-size: 18px;
               font-weight: 500;
               color: #444;
               margin-left: 4px;
           }

           .brand span {
               color: var(--gold-harvest);
           }

           .mini-logo {
               display: none;
               font-family: 'Playfair Display', serif;
           }

           /* 📱 Show mini logo on small screens */
           @media (max-width: 768px) {

               .full-logo {
                   display: none;
               }

               .mini-logo {
                   display: inline;
                   font-size: 1.2rem;
               }
           }

           .user-trigger {
               display: flex;
               align-items: center;
               gap: 12px;
               padding: 5px 12px;
               background: #f9f9f9;
               border-radius: 50px;
               cursor: pointer;
           }

           .user-trigger:hover {
               background: #eee;
           }

           .user-trigger img {
               width: 35px;
               height: 35px;
               border-radius: 50%;
               object-fit: cover;
           }

           .notification-bell {
               position: relative;
               margin-right: 8px;
               cursor: pointer;
           }

           .bell-icon {
               font-size: 1.4rem;
               color: var(--primary-deep);
           }

           .badge-count {
               position: absolute;
               top: -5px;
               right: -8px;
               background: var(--danger);
               color: white;
               font-size: 0.7rem;
               font-weight: 700;
               padding: 3px 6px;
               border-radius: 50px;
               min-width: 20px;
               text-align: center;
           }

           .main-layout {
               display: flex;
               flex-grow: 1;
               overflow: hidden;
               position: relative;
           }

           .sidebar {
               width: var(--sidebar-width);
               background-color: var(--primary-deep);
               display: flex;
               flex-direction: column;
               flex-shrink: 0;
               transition: transform 0.25s ease;
               overflow-y: auto;
               z-index: 1001;
           }

           .profile-area {
               text-align: center;
               padding: 35px 15px;
               cursor: pointer;
           }

           .profile-area:hover {
               background: rgba(255, 255, 255, 0.05);
           }

           .profile-border {
               width: 85px;
               height: 85px;
               border-radius: 50%;
               border: 2px solid var(--gold-harvest);
               margin: 0 auto 15px;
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
               display: flex;
               flex-direction: column;
           }

           .nav-item {
               display: flex;
               flex-direction: column;
               padding: 12px 18px;
               color: rgba(255, 255, 255, 0.5);
               text-decoration: none;
               border-radius: 12px;
               margin-bottom: 8px;
               cursor: pointer;
               position: relative;
           }

           .nav-item.active {
               background: var(--primary-light);
               color: var(--gold-harvest);
           }

           .nav-item:hover {
               color: white;
               background: rgba(255, 255, 255, 0.05);
           }

           .nav-main-text {
               display: flex;
               align-items: center;
               font-size: 0.95rem;
               gap: 12px;
           }

           .nav-mm-text {
               font-size: 0.7rem;
               color: #557067;
               margin-left: 32px;
               margin-top: 2px;
           }

           .nav-badge {
               background: var(--danger);
               color: white;
               font-size: 0.65rem;
               font-weight: 700;
               padding: 2px 6px;
               border-radius: 30px;
               margin-left: auto;
           }

           .content-scroll-box {
               flex-grow: 1;
               overflow-y: auto;
               padding: 0 30px 30px;
           }

           .view-section {
               display: none;
               animation: fadeIn 0.4s ease;
           }

           .view-section.active {
               display: block;
           }

           @keyframes fadeIn {
               from {
                   opacity: 0;
                   transform: translateY(8px);
               }

               to {
                   opacity: 1;
                   transform: translateY(0);
               }
           }

           .sticky-title {
               position: sticky;
               top: 0;
               background: var(--bg-gray);
               padding: 20px 0;
               z-index: 99;
               display: flex;
               justify-content: space-between;
               align-items: center;
               margin-bottom: 20px;
           }

           .stats-grid {
               display: grid;
               grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
               gap: 25px;
               margin-bottom: 35px;
           }

           .stat-card {
               background: #fff;
               padding: 25px;
               border-radius: 20px;
               box-shadow: 0 10px 20px rgba(0, 0, 0, 0.02);
               border-bottom: 4px solid var(--primary-deep);
           }

           .stat-card.gold {
               border-bottom-color: var(--gold-harvest);
           }

           .stat-card small {
               color: #888;
               font-weight: 700;
               text-transform: uppercase;
               font-size: 0.7rem;
           }

           .stat-card h2 {
               font-size: 2rem;
               margin-top: 8px;
           }

           .action-bar {
               display: flex;
               gap: 15px;
               margin-bottom: 25px;
           }

           .search-box {
               flex-grow: 1;
               position: relative;
           }

           .search-box input {
               width: 100%;
               padding: 12px 45px;
               border-radius: 12px;
               border: 1px solid #ddd;
               outline: none;
               font-family: 'Outfit', sans-serif;
           }

           .search-box i {
               position: absolute;
               left: 15px;
               top: 15px;
               color: #aaa;
           }

           .card-container {
               background: #fff;
               padding: 25px;
               border-radius: 24px;
               box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
               overflow-x: auto;
           }

           table {
               width: 100%;
               border-collapse: collapse;
               min-width: 600px;
           }

           th {
               text-align: left;
               padding: 15px;
               color: #888;
               font-size: 0.75rem;
               text-transform: uppercase;
               border-bottom: 2px solid #f8f8f8;
           }

           td {
               padding: 18px 15px;
               border-bottom: 1px solid #f8f8f8;
               font-size: 0.9rem;
               vertical-align: middle;
           }

           .new-account {
               background-color: var(--new-highlight);
               font-weight: 500;
           }

           .expiring-soon {
               background-color: var(--expiring-bg) !important;
               color: var(--expiring-text);
               font-weight: 600;
           }

           .expiring-soon .sub-badge {
               background: var(--danger);
               color: white;
           }

           .badge {
               padding: 5px 12px;
               border-radius: 50px;
               font-size: 0.7rem;
               font-weight: 700;
               display: inline-block;
           }

           .badge-verified {
               background: #e7f3ef;
               color: var(--success);
           }

           .badge-pending {
               background: #fff4e6;
               color: var(--warning);
           }

           .badge-admin {
               background: var(--admin-badge);
               color: white;
           }

           .btn-delete {
               background: #ffe3e3;
               color: var(--danger);
               border: none;
               cursor: pointer;
               padding: 6px 12px;
               border-radius: 30px;
           }

           .btn-delete:hover {
               background: var(--danger);
               color: white;
           }

           .btn-edit {
               background: #e3f0ff;
               color: #1e3a8a;
               border: none;
               cursor: pointer;
               padding: 6px 12px;
               border-radius: 30px;
           }

           .btn-edit:hover {
               background: #1e3a8a;
               color: white;
           }

           .btn-primary {
               background: #D4A373;
               color: white;
               border: none;
               padding: 10px 20px;
               border-radius: 30px;
               cursor: pointer;
           }

           .btn-primary:hover {
               background: var(--primary-light);
           }

           .transaction-method {
               background: #f1f6f3;
               border-radius: 30px;
               padding: 4px 12px;
               font-weight: 600;
               font-size: 0.75rem;
               display: inline-block;
           }

           .chart-container {
               max-width: 100%;
               height: 300px;
               margin: 20px 0;
               background: #fcfcfc;
               border-radius: 15px;
               padding: 15px;
           }

           .farmer-actions {
               display: flex;
               gap: 8px;
               justify-content: flex-end;
               flex-wrap: wrap;
           }

           .farmer-actions button {
               background: #f1f1f1;
               border: none;
               padding: 6px 12px;
               border-radius: 30px;
               font-size: 0.75rem;
               font-weight: 600;
               color: var(--primary-deep);
               cursor: pointer;
               display: inline-flex;
               align-items: center;
               gap: 4px;
           }

           .farmer-actions button:hover {
               background: var(--gold-harvest);
               color: white;
           }

           .sub-badge {
               background: var(--primary-light);
               color: white;
               padding: 4px 10px;
               border-radius: 30px;
               font-size: 0.7rem;
               font-weight: 600;
           }

           .profile-form-grid {
               display: grid;
               grid-template-columns: 300px 1fr;
               gap: 30px;
           }

           .image-upload-wrapper {
               background: white;
               padding: 30px;
               border-radius: 24px;
               text-align: center;
               border: 1px solid #eee;
           }

           .preview-circle {
               width: 140px;
               height: 140px;
               border-radius: 50%;
               margin: 0 auto 20px;
               border: 4px solid var(--gold-harvest);
               padding: 5px;
           }

           .preview-circle img {
               width: 100%;
               height: 100%;
               border-radius: 50%;
               object-fit: cover;
           }

           .form-group {
               margin-bottom: 20px;
               position: relative;
           }

           .form-group label {
               display: block;
               font-size: 0.85rem;
               font-weight: 600;
               color: #666;
               margin-bottom: 8px;
           }

           .form-group input {
               width: 100%;
               padding: 12px 15px;
               border-radius: 12px;
               border: 1px solid #ddd;
               outline: none;
               font-family: 'Outfit', sans-serif;
           }

           .pw-toggle {
               position: absolute;
               right: 15px;
               top: 40px;
               cursor: pointer;
               color: #aaa;
           }

           .btn-save {
               background: var(--primary-deep);
               color: white;
               border: none;
               padding: 14px 35px;
               border-radius: 12px;
               cursor: pointer;
               font-weight: 600;
           }

           .btn-save:hover {
               background: var(--primary-light);
           }

           .admin-user-row {
               display: flex;
               align-items: center;
               justify-content: space-between;
               padding: 15px;
               background: #f9f9f9;
               border-radius: 16px;
               margin-bottom: 10px;
           }

           .admin-user-info {
               display: flex;
               align-items: center;
               gap: 15px;
           }

           .admin-avatar-small {
               width: 45px;
               height: 45px;
               border-radius: 50%;
               background: var(--primary-deep);
               display: flex;
               align-items: center;
               justify-content: center;
               color: var(--gold-harvest);
               font-weight: 700;
               font-size: 1.2rem;
           }

           .modal {
               display: none;
               position: fixed;
               top: 0;
               left: 0;
               width: 100%;
               height: 100%;
               background: rgba(0, 0, 0, 0.5);
               z-index: 2000;
               align-items: center;
               justify-content: center;
           }

           .modal.active {
               display: flex;
           }

           .modal-content {
               background: white;
               border-radius: 30px;
               padding: 30px;
               max-width: 500px;
               width: 90%;
               max-height: 90vh;
               overflow-y: auto;
           }

           .modal-header {
               display: flex;
               justify-content: space-between;
               align-items: center;
               margin-bottom: 20px;
           }

           .modal-close {
               font-size: 1.5rem;
               cursor: pointer;
               color: #aaa;
           }

           .modal-close:hover {
               color: var(--danger);
           }

           @media (max-width: 900px) {
               .hamburger {
                   display: block;
               }

               .sidebar {
                   position: absolute;
                   left: 0;
                   top: 0;
                   height: 100%;
                   transform: translateX(-100%);
                   width: var(--sidebar-width);
                   box-shadow: 4px 0 12px rgba(0, 0, 0, 0.1);
               }

               .sidebar.open {
                   transform: translateX(0);
               }

               .profile-form-grid {
                   grid-template-columns: 1fr;
               }

               .stats-grid {
                   grid-template-columns: 1fr 1fr;
               }

               .content-scroll-box {
                   padding: 0 20px 20px;
               }
           }

           @media (max-width: 600px) {
               .stats-grid {
                   grid-template-columns: 1fr;
               }

               .brand span:not(:first-child) {
                   display: none;
               }

               .user-trigger span {
                   display: none;
               }

               .user-trigger {
                   padding: 5px;
                   background: transparent;
               }

               .navbar {
                   padding: 0 10px;
               }
           }

           .sidebar-overlay {
               display: none;
               position: fixed;
               top: 0;
               left: 0;
               width: 100%;
               height: 100%;
               background: rgba(0, 0, 0, 0.3);
               z-index: 1000;
           }

           .sidebar-overlay.active {
               display: block;
           }

       .image-preview {
    position: relative;
    display: inline-block;
    cursor: pointer;
}

.preview-img {
    position: fixed; /* Use fixed positioning to break out of table constraints */
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: auto;
    max-width: 90vw; /* 90% of viewport width */
    max-height: 90vh; /* 90% of viewport height */
    object-fit: contain;
    border-radius: 12px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    display: none;
    background: white;
    padding: 10px;
    z-index: 10000;
    border: 4px solid var(--gold-harvest);
}

/* Add a dark backdrop when previewing */
.image-preview:hover .preview-img {
    display: block;
}

/* Semi-transparent backdrop */
.image-preview:hover::after {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    z-index: 9999;
    pointer-events: none;
}

/* Make the text/link more interactive */
.image-preview:hover i {
    color: var(--gold-harvest);
    transform: scale(1.1);
}

.image-preview i {
    transition: all 0.2s ease;
    margin-right: 5px;
    font-size: 1.1rem;
}

/* Style for the transaction cell */
#view-transaction-view td:last-child {
    position: relative;
    overflow: visible;
}.preview-img {
    max-width: 95vw; /* Even larger - 95% of viewport */
    max-height: 95vh; /* Even larger - 95% of viewport */
}

           .image-preview:hover .preview-img {
               display: block;
           }

           .status {
               padding: 6px 12px;
               border-radius: 20px;
               font-size: 13px;
               font-weight: 600;
               border: none;
               cursor: pointer;
           }

           .status.approved {
               background: #d4edda;
               color: #155724;
           }

           .status.pending {
               background: #D4A373;
               color: white;
               transition: 0.3s;
           }

           .status.pending:hover {
               background: #c08c5a;
               transform: scale(1.05);
           }

           .badge-super {
               background: linear-gradient(135deg, #c08c5a, #fc4a1a);
               color: white;
               padding: 8px 16px;
               border-radius: 30px;
               font-size: 13px;
               font-weight: 600;
               display: inline-flex;
               align-items: center;
               gap: 6px;
               box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
           }

           .btn-edit {
               background: #2d6a4f;
               color: #ffffff;
               border: none;
               padding: 8px 18px;
               border-radius: 8px;
               font-size: 13px;
               font-weight: 600;
               cursor: pointer;
               display: inline-flex;
               align-items: center;
               gap: 6px;
               transition: all 0.2s ease;
               box-shadow: 0 4px 0 #219460;
           }


           .btn-edit:hover {
               background: #26ac70;
               transform: translateY(-2px);
           }

           .super-badge {
               background: #c08c5a;
               color: #fff;
               padding: 7px 14px;
               border-radius: 20px;
               font-size: 13px;
               font-weight: 600;
               display: inline-flex;
               align-items: center;
               gap: 6px;
           }

           .super-badge i {
               font-size: 12px;
           }

           .new-dot {
               width: 8px;
               height: 8px;
               background: red;
               border-radius: 50%;
               display: inline-block;
               margin-right: 6px;
           }

           input[type="password"]::-ms-reveal,
           input[type="password"]::-ms-clear {
               display: none;
           }

           /* Hide Chrome / Edge built-in eye */
           input[type="password"]::-webkit-credentials-auto-fill-button {
               visibility: hidden;
               display: none !important;
           }

           /* ========== SUBSCRIPTION MANAGEMENT ========== */
           .sub-manage-grid {
               display: grid;
               grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
               gap: 20px;
               margin-bottom: 20px;
           }

           .sub-card-title {
               display: flex;
               align-items: center;
               gap: 10px;
               font-size: 1.05rem;
               margin-bottom: 8px;
               color: var(--primary-deep);
           }

           .sub-help {
               color: #7a8681;
               font-size: 0.86rem;
               line-height: 1.55;
               margin-bottom: 16px;
           }

           .sub-current {
               display: flex;
               flex-direction: column;
               gap: 4px;
               padding: 16px 18px;
               border-radius: 16px;
               background: #f0f7f4;
               border: 1px solid #dcebe4;
               margin-bottom: 16px;
           }

           .sub-current span {
               font-size: 0.82rem;
               color: #66756f;
               font-weight: 600;
           }

           .sub-current strong {
               font-size: 1.75rem;
               color: var(--primary-deep);
               letter-spacing: -0.5px;
           }

           .sub-price-form label,
           #subscriptionPriceForm label {
               display: block;
               font-size: 0.8rem;
               font-weight: 700;
               color: #55645e;
               margin-bottom: 8px;
               text-transform: uppercase;
               letter-spacing: 0.04em;
           }

           .sub-price-row {
               display: flex;
               gap: 10px;
               flex-wrap: wrap;
           }

           .sub-price-row input {
               flex: 1;
               min-width: 140px;
               padding: 12px 14px;
               border: 1px solid #dbe3df;
               border-radius: 12px;
               font-family: inherit;
               font-size: 0.95rem;
               outline: none;
           }

           .sub-price-row input:focus {
               border-color: var(--gold-harvest);
               box-shadow: 0 0 0 3px rgba(212, 163, 115, 0.18);
           }

           .sub-price-row .btn-save {
               padding: 12px 22px;
               border-radius: 12px;
               white-space: nowrap;
           }

           .sub-summary-list {
               display: grid;
               gap: 10px;
               margin-top: 8px;
           }

           .sub-summary-row {
               display: flex;
               justify-content: space-between;
               align-items: center;
               gap: 12px;
               padding: 11px 14px;
               border-radius: 12px;
               background: #f8faf9;
               font-size: 0.88rem;
           }

           .sub-summary-row span { color: #74827c; }
           .sub-summary-row strong { color: var(--primary-deep); }

           .sub-table-head {
               display: flex;
               flex-wrap: wrap;
               justify-content: space-between;
               align-items: center;
               gap: 10px;
               margin-bottom: 14px;
           }

           .sub-table-head h3 {
               display: flex;
               align-items: center;
               gap: 10px;
               font-size: 1.05rem;
               color: var(--primary-deep);
           }

           .sub-edit-row {
               display: flex;
               justify-content: flex-end;
               align-items: center;
               gap: 8px;
           }

           .sub-edit-row input {
               width: 76px;
               padding: 8px 10px;
               border: 1px solid #dbe3df;
               border-radius: 10px;
               font-family: inherit;
               font-size: 0.86rem;
               text-align: center;
               outline: none;
           }

           .sub-edit-row input:focus {
               border-color: var(--gold-harvest);
               box-shadow: 0 0 0 3px rgba(212, 163, 115, 0.18);
           }

           .sub-update-btn {
               border: none;
               cursor: pointer;
               padding: 8px 14px;
               border-radius: 30px;
               background: var(--primary-deep);
               color: #fff;
               font-family: inherit;
               font-size: 0.76rem;
               font-weight: 600;
               white-space: nowrap;
               transition: background 0.2s ease;
           }

           .sub-update-btn:hover { background: var(--gold-harvest); }
           .sub-update-btn:disabled { opacity: 0.6; cursor: not-allowed; }
           .sub-empty-row td { text-align: center; color: #888; padding: 30px 15px; }

           @media (max-width: 600px) {
               .sub-manage-grid { grid-template-columns: 1fr; }
               .sub-current strong { font-size: 1.45rem; }
           }
       </style>
   </head>

   <body>


       <!-- NAVBAR with notification bell -->
       <header class="navbar">
           <div class="nav-left">
               <button class="hamburger" id="hamburgerBtn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>

               <a href="<?= BASE_URL ?>/" class="brand">
                <i class="fa-solid fa-leaf" style="color:#D4A373; font-size:26px;"></i>
                <span style="color:#1B4332;">Agri</span><span style="color:#D4A373;">Link</span>
            </a>

               <span class="mini-logo">
                   <span class="agri">Agri</span><span class="link">Link</span>
               </span>

           </div>
           <div style="display: flex; align-items: center; gap: 15px;">
               <!-- <div class="notification-bell" onclick="showView('noti-view')">
                   <i class="fas fa-bell bell-icon"></i>
                   <?php if ($totalNotifications > 0): ?><span class="badge-count"><?= $totalNotifications ?></span><?php endif; ?>
               </div> -->
               <!-- <div class="user-trigger" onclick="showView('admin-profile')">
                   <span style="font-weight:600;"><?= htmlspecialchars($admin['name']) ?></span>
                   <img src="<?= $profileImg ?>" alt="admin">
               </div> -->
           </div>
       </header>
       <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

       <div class="main-layout">
           <aside class="sidebar" id="sidebar">
               <div class="profile-area" onclick="showView('admin-profile'); if(window.innerWidth<=900) toggleSidebar();">
                   <div class="profile-border"><img src="<?= $profileImg ?>" alt="profile"></div>
                   <h4 style="color:white;"><?= htmlspecialchars($admin['name']) ?></h4>
                   <p style="color:var(--gold-harvest); font-size:0.75rem; font-weight:700;">SYSTEM PANEL</p>
               </div>
               <nav class="nav-links">
                   <a onclick="showView('dashboard'); if(window.innerWidth<=900) toggleSidebar();" id="nav-dashboard" class="nav-item active">
                       <div class="nav-main-text"><i class="fas fa-chart-pie"></i> Dashboard</div>
                       <div class="nav-mm-text">Statistics (ပင်မစာမျက်နှာ)</div>
                   </a>
                   <a onclick="showView('farmer-manager'); markFarmersSeen(); if(window.innerWidth<=900) toggleSidebar();"
                       id="nav-farmer-manager" class="nav-item">
                       <div class="nav-main-text"><i class="fas fa-tractor"></i> Farmer Manager <?php if ($newFarmersCount > 0): ?>
                               <span id="farmerBadge" class="nav-badge"><?= $newFarmersCount ?></span>
                           <?php endif; ?>
                       </div>
                       <div class="nav-mm-text">(လယ်သမား စီမံခန့်ခွဲမှု)</div>
                   </a>
                   <a onclick="showView('subscription-view'); if(window.innerWidth<=900) toggleSidebar();" id="nav-subscription-view" class="nav-item">
                       <div class="nav-main-text"><i class="fas fa-tags"></i> Subscriptions</div>
                       <div class="nav-mm-text">(လစဉ်ကြေး စီမံခန့်ခွဲမှု)</div>
                   </a>
                    <a onclick="showView('transaction-view'); markPaymentsSeen(); if(window.innerWidth<=900) toggleSidebar();" id="nav-transaction-view" class="nav-item">
                       <div class="nav-main-text"><i class="fas fa-credit-card"></i> Transactions <?php if ($newTransactionsCount > 0): ?><span id="paymentBadge" class="nav-badge"><?= $newTransactionsCount ?></span><?php endif; ?></div>
                       <div class="nav-mm-text">(ငွေကြေး လွှဲပြောင်းမှုများ)</div>
                   </a>
                                      <a onclick="showView('contact-msgs'); if(window.innerWidth<=900) toggleSidebar();" id="nav-contact-msgs" class="nav-item">
                       <div class="nav-main-text"><i class="fas fa-envelope-open-text"></i> Contact Messages</div>
                       <div class="nav-mm-text">(ဆက်သွယ်စာများ)</div>
                   </a>
                  
                   <a onclick="showView('customer-manager'); markCustomersSeen(); if(window.innerWidth<=900) toggleSidebar();" id="nav-customer-manager" class="nav-item">
                       <div class="nav-main-text"><i class="fas fa-users"></i> Customer Manage <?php if ($newCustomersCount > 0): ?><span id="customerBadge" class="nav-badge"><?= $newCustomersCount ?></span><?php endif; ?></div>
                       <div class="nav-mm-text">(Customer စီမံအုပ်ချုပ်ခြင်း)</div>
                   </a>

                   <a onclick="showView('admin-profile'); if(window.innerWidth<=900) toggleSidebar();" id="nav-admin-profile" class="nav-item">
                       <div class="nav-main-text"><i class="fas fa-cog"></i> Admin Settings</div>
                       <div class="nav-mm-text">(ကျွန်ုပ်၏စာမျက်နှာ)</div>
                   </a>
                   <a onclick="handleLogout(); if(window.innerWidth<=900) toggleSidebar();" class="nav-item" style="margin-top: auto; color:#ff8787;">
                       <div class="nav-main-text"><i class="fas fa-power-off"></i> Logout</div>
                   </a>
               </nav>
           </aside>

           <?php
            function formatShortNumber($num)
            {
                if ($num >= 1000000000) {
                    return round($num / 1000000000, 1) . 'B';
                } elseif ($num >= 1000000) {
                    return round($num / 1000000, 1) . 'M';
                } elseif ($num >= 1000) {
                    return round($num / 1000, 1) . 'K';
                }
                return $num;
            }
            ?>

           <main class="content-scroll-box">
               <!-- DASHBOARD with Admin Count -->
               <section id="view-dashboard" class="view-section active">
                   <div class="sticky-title">
                       <div>
                           <h2>Platform Insights</h2>
                           <p style="color:#999;">Farmer & Customer growth chart</p>
                       </div>
                   </div>
                   <div class="stats-grid">
                       <div class="stat-card"><small>Total Farmers</small>
                           <h2><?= $totalFarmers ?></h2>
                       </div>
                       <div class="stat-card gold"><small>Total Customers</small>
                           <h2><?= $totalCustomers ?></h2>
                       </div>
                       <div class="stat-card"><small>Total Revenue</small>
                           <h2>Ks <?= formatShortNumber($totalRevenue) ?></h2>
                       </div>
                       <div class="stat-card gold"><small>Total Products</small>
                           <h2><?= $totalProducts ?></h2>
                       </div>
                       <div class="stat-card" style="border-bottom-color: var(--admin-badge);"><small>System Admins</small>
                           <h2><?= $totalAdmins ?></h2>
                       </div>
                   </div>
                   <div class="card-container">
                       <h3 style="margin-bottom:20px;">Farmer & Customer Growth (monthly)</h3>
                       <div class="chart-container"><canvas id="growthChart"></canvas></div>
                   </div>
               </section>

               <!-- FARMER MANAGER -->
               <section id="view-farmer-manager" class="view-section">
                   <div class="sticky-title">
                       <div>
                           <h2>Farmer Management</h2>
                           <p style="color:#999;">New accounts on top / red if 1 month left. Search by name, phone, address, or months (e.g. '6')</p>
                       </div>
                   </div>
                   <div class="action-bar">
                       <div class="search-box"><i class="fas fa-search"></i><input type="text" id="farmerSearch" onkeyup="filterTable()" placeholder="Search name, phone, address, or months (1,2,3...)"></div>
                   </div>
                   <div class="card-container">
                       <table id="farmerTable">
                           <thead>
                               <tr>
                                   <th>Name</th>
                                   <th>Phone</th>
                                   <th>Address</th>
                                   <th>Products</th>
                                   <th>Sub (months)</th>
                                   <th>Status</th>
                                   <th style="text-align:right;">Actions</th>
                               </tr>
                           </thead>
                           <tbody>
                               <?php foreach ($farmers as $f):
                                    $rowClass = $f['new'] ? 'new-account' : '';
                                    if ($f['subscription_months'] == 1) $rowClass = 'expiring-soon';
                                ?>
                                   <tr id="farmer-row-<?= $f['id'] ?>" class="<?= $rowClass ?>" data-submonths="<?= $f['subscription_months'] ?>">
                                       <td>
                                           <div style="display:flex; align-items:center; gap:12px;">
                                               <div style="width:38px; height:38px; background:#eef2f1; border-radius:10px; display:flex; align-items:center; justify-content:center;">
                                                   <?= htmlspecialchars(substr($f['name'], 0, 1)) ?>
                                               </div>
                                               <span><?= htmlspecialchars($f['name'] ?? '') ?></span>
                                           </div>
                                       </td>
                                       <td><i class="fas fa-phone-alt" style="color:var(--gold-harvest);"></i> <?= htmlspecialchars($f['phone'] ?? '') ?></td>
                                       <td><i class="fas fa-map-marker-alt" style="color:var(--gold-harvest);"></i> <?= htmlspecialchars($f['address'] ?? '') ?></td>
                                       <td><?= $f['total_products'] ?></td>
                                       <td><span class="sub-badge"><?= $f['subscription_months'] ?> mo</span></td>
                                       <td class="approve-cell" data-id="<?= $f['id'] ?>" data-name="<?= htmlspecialchars($f['name'] ?? '', ENT_QUOTES) ?>">
                                           <?php if ($f['is_approve'] == 1): ?>
                                               <span class="status approved">
                                                   <i class="fas fa-check-circle"></i> Approved
                                               </span>
                                           <?php else: ?>
                                               <button
                                                   onclick="approveFarmer(this, <?= (int)$f['id'] ?>, <?= htmlspecialchars(json_encode($f['name']), ENT_QUOTES) ?>)"
                                                   class="status pending approve-btn">
                                                   <i class="fas fa-user-check"></i> Approve
                                               </button>
                                           <?php endif; ?>
                                       </td>
                                       <td style="text-align:right;">
                                           <div class="farmer-actions">
                                               <button onclick="confirmDelete(<?= (int)$f['id'] ?>, <?= htmlspecialchars(json_encode($f['name']), ENT_QUOTES) ?>)">
                                                   <i class="fas fa-trash-alt"></i> Delete
                                               </button>
                                               <button onclick="showSubAlert(<?= htmlspecialchars(json_encode($f['name']), ENT_QUOTES) ?>, <?= (int)$f['subscription_months'] ?>)">
                                                   <i class="fas fa-clock"></i> View Sub
                                               </button>
                                           </div>
                                       </td>
                                   </tr>
                               <?php endforeach; ?>
                           </tbody>
                       </table>
                   </div>
               </section>

               <!-- CUSTOMER MANAGER -->
               <section id="view-customer-manager" class="view-section">
                   <div class="sticky-title">
                       <div>
                           <h2>Customer Management</h2>
                           <p>New customers highlighted & on top</p>
                       </div>
                   </div>
                   <div class="card-container">
                       <table>
                           <thead>
                               <tr>
                                   <th>Name</th>
                                   <th>Phone</th>
                                   <th>Email</th>
                                   <th>Address</th>
                                   <th>Joined</th>
                                   <th>Action</th>
                               </tr>
                           </thead>
                           <tbody><?php foreach ($customers as $c): ?><tr id="row-cust-<?= $c['id'] ?>" class="<?= ($c['new'] ?? false) ? 'new-account' : '' ?>">
                                       <td><strong><?= htmlspecialchars($c['name'] ?? '') ?></strong></td>
                                       <td><i class="fas fa-phone-alt" style="color:var(--gold-harvest);"></i> <?= htmlspecialchars($c['phone'] ?? '') ?></td>
                                       <td><?= htmlspecialchars($c['email'] ?? '') ?></td>
                                       <td><i class="fas fa-map-pin" style="color:var(--gold-harvest);"></i> <?= htmlspecialchars($c['address'] ?? '') ?></td>
                                       <td><?= date('d/m/Y', strtotime($c['created_at'])) ?></td>
                                       <td><button class="badge btn-delete" onclick="confirmDeleteUser(<?= (int)$c['id'] ?>, <?= htmlspecialchars(json_encode($c['name']), ENT_QUOTES) ?>)"><i class="fas fa-trash"></i> Delete</button></td>
                                   </tr><?php endforeach; ?></tbody>
                       </table>
                   </div>
               </section>

               <!-- CONTACT MESSAGES -->
<section id="view-contact-msgs" class="view-section">
    <div class="sticky-title">
        <div>
            <h2>Contact Messages</h2>
        </div>
    </div>

    <?php if (isset($contacts) && !empty($contacts)): ?>
        <?php foreach ($contacts as $m): ?>
            <div class="card-container" style="padding:15px; margin-bottom:15px; border:1px solid #ddd; border-radius:5px;">
                <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                    <h4 style="margin:0;">Message</h4>
                    <small><?= htmlspecialchars(date('d/m/Y', strtotime($m['created_at']))) ?></small>
                </div>

                <p style="margin:5px 0;">
                    <strong><?= htmlspecialchars($m['name'] ?? 'Unknown') ?></strong> 
                    (<?= htmlspecialchars($m['email'] ?? 'No email') ?>)
                </p>

                <p style="background:#f9f9f9; padding:10px; border-radius:8px; margin:10px 0 0 0;">
                    <?= nl2br(htmlspecialchars($m['message'] ?? '')) ?>
                </p>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="text-align:center; padding:40px; background:#f9f9f9; border-radius:5px;">
            <p>No contact messages yet.</p>
        </div>
    <?php endif; ?>
</section>

               <!-- TRANSACTION VIEW -->
               <section id="view-transaction-view" class="view-section">
                   <div class="sticky-title">
                       <div>
                           <h2>Transaction Ledger</h2>
                           <p>New transactions (last 2 days) highlighted & on top</p>
                       </div>
                   </div>
                   <div class="card-container">
                       <table>
                           <thead>
                               <tr>
                                   <th>TXN ID</th>
                                   <th>User</th>
                                   <th>Method</th>
                                   <th>Amount (Ks)</th>
                                   <th>Date</th>
                                   <th>Subscription (months)</th>
                                   <th>Slip</th>
                               </tr>
                           </thead>
                           <tbody><?php foreach ($transactions as $tx): $monthsDisplay = ($tx['months'] == 0) ? '—' : $tx['months'] . ' mo';
                                        $rowClass = ($tx['new'] ?? false) ? 'new-account' : '';
                                    ?><tr class="<?= $rowClass ?>">
                                       <td><span class="badge" style="background:var(--primary-light); color:white;"><?= $tx['txn_id'] ?></span></td>
                                       <td><?= htmlspecialchars($tx['user'] ?? '') ?></td>
                                       <td><span class="transaction-method"><i class="fas fa-<?= strtolower($tx['method']) == 'kbz' ? 'university' : 'money-bill-wave' ?>"></i> <?= htmlspecialchars($tx['method'] ?? '') ?></span></td>
                                       <td><strong><?= number_format($tx['amount']) ?></strong></td>
                                       <td><?= $tx['date'] ?></td>
                                       <td><span class="badge" style="background:var(--gold-harvest); color:white;"><?= $monthsDisplay ?></span></td>
                                       <td>
                                            <?php
                                                $slipName = basename((string)($tx['screenshot'] ?? ''));
                                                $slipFile = __DIR__ . '/../../../public/uploads/payments/' . $slipName;
                                                $hasSlipImage = $slipName !== ''
                                                    && preg_match('/\.(jpe?g|png|gif|webp)$/i', $slipName)
                                                    && is_file($slipFile);
                                            ?>
                                            <?php if ($slipName !== ''): ?>
                                                <div class="image-preview">
                                                    <i class="fas fa-image"></i> <?= htmlspecialchars($slipName) ?>
                                                    <?php if ($hasSlipImage): ?>
                                                        <img src="<?= BASE_URL ?>/uploads/payments/<?= rawurlencode($slipName) ?>" class="preview-img" alt="Payment slip">
                                                    <?php else: ?>
                                                        <small style="color: #888; display: block;">(file unavailable)</small>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                       </td>
                                   </tr><?php endforeach; ?></tbody>
                       </table>
                   </div>
               </section>

               <!-- ADMIN PROFILE + ADMIN TEAM LIST -->
               <section id="view-admin-profile" class="view-section">
                   <div class="sticky-title">
                       <div>
                           <h2>Account Settings & Admin Team</h2>
                       </div>
                       <?php 
// Only show Add Admin button if user is SUPER ADMIN (not just any admin)
if (!empty($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1): 
?>
    <button class="btn-primary" onclick="openCreateAdminModal()"><i class="fas fa-plus-circle"></i> Add New Admin</button>
<?php endif; ?>
                   </div>

                   <!-- Current Admin Profile -->
                   <form id="profileForm" method="POST" action="<?= BASE_URL ?>/admin/updateProfile" enctype="multipart/form-data">

                       <div class="profile-form-grid" style="margin-bottom: 30px;">
                           <div class="image-upload-wrapper">
                               <div class="preview-circle"><img id="admin-preview" src="<?= $profileImg ?>" onerror="this.src='<?= BASE_URL ?>/uploads/profiles/placeholder.png'"></div>
                               <h4><?= htmlspecialchars($admin['name']) ?></h4>
                               <p style="color:#888;">System Administrator (Full Control)</p>
                               <label for="img-input" style="background:var(--bg-gray);padding:12px;border-radius:12px;cursor:pointer;display:block;">
                                   <i class="fas fa-camera"></i> Change Photo
                               </label>
                               <input type="file" name="profile_image" id="img-input" hidden accept="image/*" onchange="previewImage(event)">
                           </div>
                           <?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>

                           <?php
                            if (isset($_SESSION['password_success'])) {
                                echo "<p style='color:green;'>" . htmlspecialchars($_SESSION['password_success']) . "</p>";
                                unset($_SESSION['password_success']);
                            }
                            if (!empty($_SESSION['profile_success'])) {
                                echo "<p style='color:green;'>" . htmlspecialchars($_SESSION['profile_success']) . "</p>";
                                unset($_SESSION['profile_success']);
                            }
                            if (!empty($_SESSION['profile_error'])) {
                                echo "<p style='color:red;'>" . htmlspecialchars($_SESSION['profile_error']) . "</p>";
                                unset($_SESSION['profile_error']);
                            }
                            ?>
                           <div class="card-container">
                               <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                                   <div class="form-group"><label>Full Name</label><input type="text" name="name" id="admin-name" value="<?= htmlspecialchars($admin['name']) ?>" autocomplete="off" readonly></div>
                                   <div class="form-group"><label>Email</label><input type="email" name="email" id="admin-email" value="<?= htmlspecialchars($admin['email']) ?>" autocomplete="off" readonly></div>
                               </div>

                               <div style="margin:20px 0;padding:20px;background:#fafafa;border-radius:15px;">
                                   <h4><i class="fas fa-lock"></i> Change Password</h4>

                                   <div class="form-group">
                                       <label>Old Password</label>
                                       <input type="password" name="old_password" id="old-pw" autocomplete="new-password">
                                       <?php if (isset($_SESSION['password_errors']['old_password'])): ?>
                                           <p style="color:red;">
                                               <?= $_SESSION['password_errors']['old_password']; ?>
                                           </p>
                                       <?php endif; ?>
                                       <i class="fas fa-eye pw-toggle" onclick="togglePw('old-pw')"></i>
                                   </div>

                                   <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                                       <div class="form-group">
                                           <label>New Password</label>
                                           <input type="password" name="new_password" id="new-pw" autocomplete="new-password">
                                           <?php if (isset($_SESSION['password_errors']['new_password'])): ?>
                                               <p style="color:red;">
                                                   <?= $_SESSION['password_errors']['new_password']; ?>
                                               </p>
                                           <?php endif; ?>
                                           <i class="fas fa-eye pw-toggle" onclick="togglePw('new-pw')"></i>
                                       </div>

                                       <div class="form-group">
                                           <label>Confirm</label>
                                           <input type="password" name="confirm_password" id="confirm-pw" autocomplete="new-password">
                                           <?php if (isset($_SESSION['password_errors']['confirm_password'])): ?>
                                               <p style="color:red;">
                                                   <?= $_SESSION['password_errors']['confirm_password']; ?>
                                               </p>
                                           <?php endif; ?>
                                           <i class="fas fa-eye pw-toggle" onclick="togglePw('confirm-pw')"></i>
                                       </div>
                                   </div>
                               </div>

                               <div style="display:flex;justify-content:space-between;">
                                   <!-- <button type="button" onclick="handleLogout()"
                                       style="background:none;border:none;color:red;">
                                       <i class="fas fa-sign-out-alt"></i> Logout
                                   </button> -->

                                   <button type="submit" class="btn-save">
                                       Save Updates
                                   </button>
                                   
                               </div>

                   </form>
                   <?php unset($_SESSION['password_errors']); ?>
       </div>
       </div>
       <?php if (!empty($_SESSION['is_super_admin']) && $_SESSION['is_super_admin'] == 1): ?>
           <!-- Admin Team List (All Full Control) -->
           <div class="card-container" style="margin-top: 20px;">
               <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                   <h3><i class="fas fa-users-cog"></i> Admin Team (Full Control) — <?= count($adminUsers) ?> Admins</h3>
               </div>

               <div id="adminUsersList">
                   <?php foreach ($adminUsers as $admin): ?>
                       <?php if ($admin['id'] == $_SESSION['user_id']) continue; ?>
                       <div class="admin-user-row" id="admin-row-<?= $admin['id'] ?>">
                           <div class="admin-user-info">
                               <div class="admin-avatar-small">
                                   <?= htmlspecialchars(substr($admin['name'], 0, 1)) ?>
                               </div>
                               <div>
                                   <strong><?= htmlspecialchars($admin['name'] ?? '') ?></strong>
                                   <?php if (!empty($admin['is_super_admin'])): ?>
                                       <span class="badge" style="background:var(--gold-harvest); color:white; margin-left:10px;">Super Admin</span>
                                   <?php endif; ?>
                                   <br>
                                   <small style="color: #666;">
                                       <i class="fas fa-envelope"></i> <?= htmlspecialchars($admin['email'] ?? '') ?> ·
                                       <i class="fas fa-calendar-alt"></i> Joined: <?= date("d-m-Y", strtotime($admin['created_at'])) ?>
                                   </small>
                               </div>
                           </div>
                           <div>
                               <!-- <button class="btn-edit" onclick="editAdmin(<?= $admin['id'] ?>)"><i class="fas fa-edit"></i> Edit</button> -->
                               <?php if (!empty($admin['is_super_admin'])): ?>
                                   <span class="super-badge">
                                       <i class="fas fa-shield-alt"></i> Super Administrator
                                   </span>
                               <?php else: ?>
                                   <!-- Promote Button -->
                                   <button class="btn-edit"
                                       onclick="MakeSuperAdmin(<?= $admin['id'] ?>)">
                                       <i class="fas fa-shield-alt"></i> Super Administrator
                                   </button>
                                   <button class="btn-delete" onclick="deleteAdmin(<?= (int)$admin['id'] ?>, <?= htmlspecialchars(json_encode($admin['name']), ENT_QUOTES) ?>)"><i class="fas fa-trash"></i></button>
                               <?php endif; ?>

                           </div>
                       </div>
                   <?php endforeach; ?>
               </div>
           </div>
       <?php endif; ?>
       </section>

        <!-- SUBSCRIPTION MANAGEMENT -->
        <section id="view-subscription-view" class="view-section">
            <div class="sticky-title">
                <div>
                    <h2>Subscription Management</h2>
                    <p style="color:#999;">Set the farmer monthly subscription price and manage each farmer's subscription period.</p>
                </div>
            </div>

            <?php
            $activeFarmers = array_filter($farmers, fn($f) => ($f['is_approve'] ?? 0) == 1);
            $pendingFarmers = array_filter($farmers, fn($f) => ($f['is_approve'] ?? 0) != 1);
            $totalSubscribedMonths = 0;
            foreach ($farmers as $f) {
                $totalSubscribedMonths += max(1, (int)($f['subscription_months'] ?? 1));
            }
            ?>
            <div class="sub-manage-grid">
                <div class="card-container">
                    <h3 class="sub-card-title"><i class="fas fa-tags" style="color:var(--gold-harvest);"></i> Monthly Subscription Fee</h3>
                    <p class="sub-help">This price is shown on the farmer registration page as <strong>လစဉ်ကြေး | Per Month Price</strong> and is used to calculate new subscription totals.</p>
                    <div class="sub-current">
                        <span>လစဉ်ကြေး | Per Month Price</span>
                        <strong id="currentMonthlyPrice"><?= number_format($monthlyPrice) ?> MMK</strong>
                    </div>
                    <form id="subscriptionPriceForm">
                        <label for="monthlyPriceInput">New Monthly Price (MMK)</label>
                        <div class="sub-price-row">
                            <input type="number" id="monthlyPriceInput" name="monthly_price" min="1" max="100000000" step="1" value="<?= (int)$monthlyPrice ?>" required>
                            <button type="submit" class="btn-save" id="saveMonthlyPriceBtn"><i class="fas fa-save"></i> Save Price</button>
                        </div>
                    </form>
                </div>

                <div class="card-container">
                    <h3 class="sub-card-title"><i class="fas fa-chart-simple" style="color:var(--gold-harvest);"></i> Subscription Overview</h3>
                    <p class="sub-help">A quick summary of farmer subscriptions on the platform.</p>
                    <div class="sub-summary-list">
                        <div class="sub-summary-row"><span>Active / Approved Farmers</span><strong><?= count($activeFarmers) ?></strong></div>
                        <div class="sub-summary-row"><span>Pending Approval</span><strong><?= count($pendingFarmers) ?></strong></div>
                        <div class="sub-summary-row"><span>Total Subscription Months</span><strong><?= $totalSubscribedMonths ?></strong></div>
                        <div class="sub-summary-row"><span>Current Monthly Fee</span><strong id="summaryMonthlyPrice"><?= number_format($monthlyPrice) ?> MMK</strong></div>
                    </div>
                </div>
            </div>

            <div class="card-container">
                <div class="sub-table-head">
                    <h3><i class="fas fa-users" style="color:var(--gold-harvest);"></i> Farmer Subscriptions</h3>
                    <span style="color:#7a8681; font-size:0.82rem;">Change the number of months and click Update to recalculate the total.</span>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Farmer</th>
                            <th>Contact</th>
                            <th>Status</th>
                            <th>Period</th>
                            <th>Subscription Total</th>
                            <th>Monthly Rate</th>
                            <th style="text-align:right;">Update Period</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($farmers)): ?>
                            <tr class="sub-empty-row"><td colspan="7">No farmers registered yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($farmers as $f):
                                $fMonths = max(1, (int)($f['subscription_months'] ?? 1));
                                $fTotal = (int)($f['subscription_price'] ?? 0);
                                if ($fTotal <= 0) {
                                    $fTotal = $fMonths * $monthlyPrice;
                                }
                                $fMonthly = (int)round($fTotal / $fMonths);
                            ?>
                                <tr data-subscription-row="<?= (int)$f['id'] ?>">
                                    <td>
                                        <strong><?= htmlspecialchars($f['name'] ?? '') ?></strong><br>
                                        <small style="color:#8b9792;">Joined <?= date('M j, Y', strtotime($f['created_at'] ?? 'now')) ?></small>
                                    </td>
                                    <td>
                                        <div style="font-size:0.82rem;"><?= htmlspecialchars($f['email'] ?? '') ?></div>
                                        <small style="color:#8b9792;"><?= htmlspecialchars($f['phone'] ?? '') ?></small>
                                    </td>
                                    <td>
                                        <?php if (($f['is_approve'] ?? 0) == 1): ?>
                                            <span class="status approved"><i class="fas fa-check-circle"></i> Approved</span>
                                        <?php else: ?>
                                            <span class="status pending"><i class="fas fa-clock"></i> Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="sub-badge sub-months-badge"><?= $fMonths ?> mo</span></td>
                                    <td class="sub-total"><strong><?= number_format($fTotal) ?></strong> MMK</td>
                                    <td class="sub-monthly"><?= number_format($fMonthly) ?> MMK</td>
                                    <td>
                                        <div class="sub-edit-row">
                                            <input type="number" class="sub-months-input" min="1" max="120" step="1" value="<?= $fMonths ?>" aria-label="Subscription months for <?= htmlspecialchars($f['name'] ?? '', ENT_QUOTES) ?>">
                                            <button type="button" class="sub-update-btn" onclick="updateFarmerSubscription(this, <?= (int)$f['id'] ?>)"><i class="fas fa-save"></i> Update</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        </main>
       </div>

       <!-- CREATE ADMIN MODAL - Simplified (Full Control Only) -->
       <div class="modal" id="createAdminModal">
           <div class="modal-content">
               <div class="modal-header">
                   <h2><i class="fas fa-user-shield"></i> Add New Admin (Full Control)</h2>
                   <span class="modal-close" onclick="closeCreateAdminModal()">&times;</span>
               </div>
               <form id="createAdminForm" method="POST" action="<?= BASE_URL ?>/admin/createAdmin" enctype="multipart/form-data">

                   <div class="form-group">
                       <label>Full Name *</label>
                       <input type="text" name="name" id="newAdminName" placeholder="e.g., John Smith" required>
                   </div>
                   <div class="form-group">
                       <label>Email Address *</label>
                       <input type="email" name="email" id="newAdminEmail" placeholder="admin@agrilink.com" required>
                   </div>
                   <div class="form-group">
                       <label>Password *</label>
                       <input type="password" name="password" id="newAdminPw" placeholder="••••••••" required>
                       <i class="fas fa-eye pw-toggle" onclick="togglePw('newAdminPw')" style="top: 38px;"></i>
                   </div>
                   <div class="form-group">
                       <label>Confirm Password *</label>
                       <input type="password" name="confirm_password" id="newAdminConfirmPw" placeholder="••••••••" required>
                       <i class="fas fa-eye pw-toggle" onclick="togglePw('newAdminConfirmPw')" style="top: 38px;"></i>
                   </div>
                   <div style="background:#f0f7f4; padding:15px; border-radius:12px; margin:15px 0;">
                       <p><i class="fas fa-info-circle" style="color:var(--primary-deep);"></i> New admin will have <strong>Full Control</strong> access to all system features.</p>
                   </div>
                   <div style="display: flex; gap: 15px; margin-top: 25px;">
                       <button type="submit" class="btn-save" style="flex: 2;"><i class="fas fa-check-circle"></i> Create Admin</button>
                       <button type="button" class="btn-delete" style="flex: 1;" onclick="closeCreateAdminModal()">Cancel</button>
                   </div>
               </form>
           </div>
       </div>

       <script>
           // ========== SIDEBAR TOGGLE ==========
           function toggleSidebar() {
               document.getElementById('sidebar').classList.toggle('open');
               document.getElementById('sidebarOverlay').classList.toggle('active');
           }
           window.addEventListener('resize', function() {
               if (window.innerWidth > 900) {
                   document.getElementById('sidebar').classList.remove('open');
                   document.getElementById('sidebarOverlay').classList.remove('active');
               }
           });

           // ========== VIEW NAVIGATION ==========
           // Escape user-controlled values before inserting them into HTML.
           function escapeHtml(value) {
               return String(value ?? '').replace(/[&<>"']/g, function(ch) {
                   return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
               });
           }

           function showView(viewId) {
               document.querySelectorAll('.view-section').forEach(v => v.classList.remove('active'));
               document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
               const target = document.getElementById('view-' + viewId);
               if (target) target.classList.add('active');
               const nav = document.getElementById('nav-' + viewId);
               if (nav) nav.classList.add('active');
               window.scrollTo(0, 0);
           }

           // ========== PASSWORD TOGGLE ==========
           function togglePw(id) {
               let f = document.getElementById(id);
               f.type = f.type === 'password' ? 'text' : 'password';
           }

           // ========== IMAGE PREVIEW ==========
           function previewImage(e) {
               const reader = new FileReader();
               reader.onload = function() {
                   document.getElementById('admin-preview').src = reader.result;
               };
               reader.readAsDataURL(e.target.files[0]);
           }

           function approveFarmer(button, id, name) {

               Swal.fire({
                   title: 'Approve Farmer?',
                   text: `Allow ${name} to access system?`,
                   icon: 'question',
                   showCancelButton: true,
                   confirmButtonColor: '#D4A373',
                   cancelButtonColor: '#0B2920',
                   confirmButtonText: 'Yes, Approve!',
                   cancelButtonText: 'Cancel',
                   background: '#fdf6f0',
                   iconColor: '#D4A373'
               }).then((result) => {

                   if (result.isConfirmed) {

                       button.disabled = true;
                       button.innerHTML = "Approving...";

                       fetch('<?= BASE_URL ?>/index.php?url=admin/approveFarmer', {
                               method: 'POST',
                               headers: {
                                   'Content-Type': 'application/x-www-form-urlencoded'
                               },
                               body: `id=${id}`
                           })
                           .then(res => res.json())
                           .then(data => {

                               if (data.success) {

                                   const cell = button.closest('td');

                                   cell.innerHTML = `
                        <span class="status approved">
                            <i class="fas fa-check-circle"></i> Approved
                        </span>
                    `;

                                   Swal.fire('Approved!', `${name} can now login.`, 'success');

                               } else {
                                   button.disabled = false;
                                   button.innerHTML = "Approve";
                                   Swal.fire('Error!', data.error || 'Something went wrong.', 'error');
                               }

                           })
                           .catch(() => {
                               button.disabled = false;
                               button.innerHTML = "Approve";
                               Swal.fire('Error!', 'Request failed.', 'error');
                           });
                   }
               });
           }

           // ========== PROFILE UPDATE ==========
           // function handleProfileUpdate(e) {
           //     e.preventDefault();
           //     let old = document.getElementById('old-pw').value,
           //         n = document.getElementById('new-pw').value,
           //         c = document.getElementById('confirm-pw').value;
           //     if (n || c || old) {
           //         if (old === '') {
           //             alert('Enter old password');
           //             return;
           //         }
           //         if (old !== 'admin123') {
           //             alert('Old password incorrect');
           //             return;
           //         }
           //         if (n !== c || n === '') {
           //             alert('Passwords mismatch/empty');
           //             return;
           //         }
           //     }
           //     alert('Profile updated.');
           //     document.getElementById('old-pw').value =
           //         document.getElementById('new-pw').value =
           //         document.getElementById('confirm-pw').value = '';
           //     showView('dashboard');
           // }

           function markFarmersSeen() {
               fetch('<?= BASE_URL ?>/index.php?url=admin/markfarmersSeen', {
                       method: 'POST'
                   })
                   .then(res => res.json())
                   .then(data => {
                       if (data.success) {
                           const badge = document.getElementById('farmerBadge');
                           if (badge) badge.remove();
                       } else {
                           console.error('Failed to mark farmers seen:', data.error);
                       }
                   })
                   .catch(err => console.error('Error marking farmers seen:', err));
           }

           function markCustomersSeen() {
               fetch('<?= BASE_URL ?>/index.php?url=admin/markcustomerSeen', {
                       method: 'POST'
                   })
                   .then(res => res.json())
                   .then(data => {
                       if (data.success) {
                           const badge = document.getElementById('customerBadge');
                           if (badge) badge.remove();
                       } else {
                           console.error('Failed to mark customers seen:', data.error);
                       }
                   })
                   .catch(err => console.error('Error marking customers seen:', err));
           }

           function markPaymentsSeen() {
               fetch('<?= BASE_URL ?>/index.php?url=admin/markPaymentsSeen', {
                       method: 'POST'
                   })
                   .then(res => res.json())
                   .then(data => {
                       if (data.success) {
                           const badge = document.getElementById('paymentBadge');
                           if (badge) badge.remove();
                       } else {
                           console.error('Failed to mark payments seen:', data.error);
                       }
                   })
                   .catch(err => console.error('Error marking payments seen:', err));
           }

           function showSubAlert(name, months) {
               if (typeof Swal === 'undefined') {
                   alert('SweetAlert2 is not loaded!');
                   return;
               }

               Swal.fire({
                   title: 'Subscription Details',
                   html: `<strong>${escapeHtml(name)}</strong><br>${escapeHtml(months)} months remaining`,
                   icon: 'info',
                   confirmButtonText: 'OK',
                   background: '#f3f1e7',
                   color: '#333',
                   confirmButtonColor: '#0B2920',
                   iconColor: '#2b5c1a'
               });
           }

           function confirmDelete(farmerId, farmerName) {
               Swal.fire({
                   title: 'Are you sure?',
                   html: `You are about to delete <strong>${escapeHtml(farmerName)}</strong>!`,
                   icon: 'warning',
                   showCancelButton: true,
                   confirmButtonColor: '#D4A373',
                   cancelButtonColor: '#0B2920',
                   confirmButtonText: 'Yes, delete!',
                   cancelButtonText: 'Cancel',
                   background: '#fdf6f0',
                   iconColor: '#D4A373'
               }).then((result) => {
                   if (result.isConfirmed) {
                       fetch('<?= BASE_URL ?>/index.php?url=admin/deleteFarmer', {
                               method: 'POST',
                               headers: {
                                   'Content-Type': 'application/x-www-form-urlencoded'
                               },
                               body: `id=${farmerId}`
                           })
                           //             .then(res => res.text())
                           // .then(data => console.log(data))
                           .then(res => res.json())
                           .then(data => {
                               if (data.success) {

                                   document.getElementById('farmer-row-' + farmerId).remove();
                                   Swal.fire('Deleted!', `${farmerName} has been removed.`, 'success');
                               } else {
                                   Swal.fire('Error!', data.error || 'Something went wrong.', 'error');
                               }
                           })
                           .catch(() => {
                               Swal.fire('Error!', 'Failed to send request.', 'error');
                           });
                   }
               });
           }

           function confirmDeleteUser(CustomerId, CustomerName) {
               Swal.fire({
                   title: 'Are you sure?',
                   html: `You are about to delete <strong>${escapeHtml(CustomerName)}</strong>!`,
                   icon: 'warning',
                   showCancelButton: true,
                   confirmButtonColor: '#D4A373',
                   cancelButtonColor: '#0B2920',
                   confirmButtonText: 'Yes, delete!',
                   cancelButtonText: 'Cancel',
                   background: '#fdf6f0',
                   iconColor: '#D4A373'
               }).then((result) => {
                   if (result.isConfirmed) {
                       fetch('<?= BASE_URL ?>/index.php?url=admin/deleteCustomer', {
                               method: 'POST',
                               headers: {
                                   'Content-Type': 'application/x-www-form-urlencoded'
                               },
                               body: `id=${CustomerId}`
                           })
                           //             .then(res => res.text())
                           // .then(data => console.log(data))
                           .then(res => res.json())
                           .then(data => {
                               if (data.success) {

                                   document.getElementById('row-cust-' + CustomerId).remove();
                                   Swal.fire('Deleted!', `${CustomerName} has been removed.`, 'success');
                               } else {
                                   Swal.fire('Error!', data.error || 'Something went wrong.', 'error');
                               }
                           })
                           .catch(() => {
                               Swal.fire('Error!', 'Failed to send request.', 'error');
                           });
                   }
               });
           }

           function MakeSuperAdmin(id) {

               Swal.fire({
                   title: "Promote to Super Admin?",
                   text: "This admin will gain full system control.",
                   icon: "warning",
                   showCancelButton: true,
                   confirmButtonColor: '#D4A373',
                   cancelButtonColor: '#0B2920',
                   confirmButtonText: 'Yes, promote!',
                   cancelButtonText: 'Cancel',
                   background: '#fdf6f0',
                   iconColor: '#D4A373'
               }).then((result) => {

                   if (result.isConfirmed) {

                       fetch('<?= BASE_URL ?>/index.php?url=admin/MakeSuperAdmin', {
                               method: 'POST',
                               headers: {
                                   'Content-Type': 'application/x-www-form-urlencoded'
                               },
                               body: `id=${id}`
                           })
                           .then(response => response.json())
                           .then(data => {

                               if (data.success) {

                                   Swal.fire(
                                       'Promoted!',
                                       'Admin is now a Super Admin.',
                                       'success'
                                   ).then(() => {
                                       location.reload(); // reload to update badge
                                   });

                               } else {
                                   Swal.fire('Error!', data.message, 'error');
                               }

                           });

                   }

               });
           }

           // ========== LOGOUT ==========
           function handleLogout() {
               Swal.fire({
                   title: 'Are you sure?',
                   text: "You will be logged out.",
                   icon: 'warning',
                   showCancelButton: true,
                   confirmButtonColor: 'var(--gold-harvest)',
                   cancelButtonColor: 'var(--primary-deep)',
                   confirmButtonText: 'Yes, logout',
                   cancelButtonText: 'Cancel'
               }).then((result) => {
                   if (result.isConfirmed) {
                       if (result.isConfirmed) {
                           window.location.href = '<?= BASE_URL ?>/auth/logout';
                       }
                   }
               });
           }

           // ========== DELETE CUSTOMER ==========
           function deleteUser(id, name) {
               if (confirm(`Delete ${name}?`)) {
                   let row = document.getElementById('row-cust-' + id);
                   if (row) row.remove();
               }
           }

           // ========== FILTER FARMER TABLE ==========
           function filterTable() {
               let input = document.getElementById('farmerSearch').value;
               let filter = input.trim().toUpperCase();
               let rows = document.querySelectorAll('#farmerTable tbody tr');
               for (let r of rows) {
                   let name = r.cells[0]?.innerText.toUpperCase() || '';
                   let phone = r.cells[1]?.innerText.toUpperCase() || '';
                   let address = r.cells[2]?.innerText.toUpperCase() || '';
                   let monthsSpan = r.cells[4]?.innerText.replace('mo', '').trim() || '';
                   let monthsMatch = monthsSpan.includes(filter) || (filter.length > 0 && monthsSpan === filter);
                   let textMatch = (name + phone + address).includes(filter);
                   if (textMatch || monthsMatch) {
                       r.style.display = '';
                   } else {
                       r.style.display = 'none';
                   }
               }
           }

           // ========== ADMIN MANAGEMENT ==========
           function openCreateAdminModal() {
               document.getElementById('createAdminModal').classList.add('active');
           }

           function closeCreateAdminModal() {
               document.getElementById('createAdminModal').classList.remove('active');
               document.getElementById('createAdminForm').reset();
           }

           // Create new admin (Full Control)
           function createAdmin(event) {
               event.preventDefault();

               let name = document.getElementById('newAdminName').value.trim();
               let email = document.getElementById('newAdminEmail').value.trim();
               let pw = document.getElementById('newAdminPw').value;
               let confirmPw = document.getElementById('newAdminConfirmPw').value;

               // Validation
               if (!name || !email || !pw || !confirmPw) {
                   alert('All fields are required');
                   return;
               }
               if (pw !== confirmPw) {
                   alert('Passwords do not match');
                   return;
               }
               if (pw.length < 6) {
                   alert('Password must be at least 6 characters');
                   return;
               }
               if (!email.includes('@') || !email.includes('.')) {
                   alert('Please enter a valid email');
                   return;
               }

               // Generate a new admin ID
               let newId = Date.now();
               let today = new Date().toISOString().split('T')[0];

               // Create admin row in the UI
               let adminList = document.getElementById('adminUsersList');
               let newRow = document.createElement('div');
               newRow.className = 'admin-user-row';
               newRow.id = 'admin-row-' + newId;
               newRow.innerHTML = `
                    <div class="admin-user-info">
                        <div class="admin-avatar-small">${name.charAt(0)}</div>
                        <div>
                            <strong>${name}</strong>
                            <span class="badge" style="background:#2d6a4f; color:white; margin-left:10px;">New</span>
                            <br>
                            <small style="color: #666;">
                                <i class="fas fa-envelope"></i> ${email} · 
                                <i class="fas fa-calendar-alt"></i> Joined: ${today} · 
                                <i class="fas fa-clock"></i> Online
                            </small>
                        </div>
                    </div>
                    <div>
                        <button class="btn-edit" onclick="editAdmin(${newId})"><i class="fas fa-edit"></i> Edit</button>
                        <button class="btn-delete" onclick="deleteAdmin(${newId}, '${name.replace(/'/g, "\\'")}')"><i class="fas fa-trash"></i></button>
                    </div>
                `;

               adminList.appendChild(newRow);

               // Update admin count in dashboard (simplified - would need PHP refresh in real app)
               let adminCountElement = document.querySelector('.stat-card:last-child h2');
               if (adminCountElement) {
                   let currentCount = parseInt(adminCountElement.innerText) || 4;
                   adminCountElement.innerText = currentCount + 1;
               }

               // Success message
               alert(`✅ Admin "${name}" created successfully with FULL CONTROL access!\nTemporary password: ${pw} (Please ask them to change on first login)`);

               // Close modal and reset
               closeCreateAdminModal();
           }

           // Edit admin
           function editAdmin(id) {
               alert(`Edit admin ID: ${id}\nYou can modify name, email, or reset password.`);
           }

           // Delete admin
           function deleteAdmin(id, name) {

               if (id == <?= $superAdminId ?>) {
                   Swal.fire({
                       icon: 'warning',
                       title: 'Not Allowed',
                       text: 'Cannot delete the primary Super Admin!'
                   });
                   return;
               }

               Swal.fire({
                   title: `Remove ${name}?`,
                   text: "This admin will be permanently deleted!",
                   icon: "warning",
                   showCancelButton: true,
                   confirmButtonColor: '#D4A373',
                   cancelButtonColor: '#0B2920',
                   confirmButtonText: 'Yes, delete!',
                   cancelButtonText: 'Cancel',
                   background: '#fdf6f0',
                   iconColor: '#D4A373'
               }).then((result) => {

                   if (result.isConfirmed) {

                       fetch('<?= BASE_URL ?>/index.php?url=admin/deleteAdmin', {
                               method: 'POST',
                               headers: {
                                   'Content-Type': 'application/x-www-form-urlencoded'
                               },
                               body: `id=${id}`
                           })
                           .then(response => response.json())
                           .then(data => {

                               if (data.success) {

                                   let row = document.getElementById('admin-row-' + id);
                                   if (row) row.remove();

                                   Swal.fire(
                                       'Deleted!',
                                       `${name} has been removed.`,
                                       'success'
                                   );

                               } else {
                                   Swal.fire(
                                       'Error!',
                                       data.message || 'Something went wrong.',
                                       'error'
                                   );
                               }

                           })
                           .catch(() => {
                               Swal.fire('Error!', 'Server error occurred.', 'error');
                           });

                   }

               });
           }

           // ========== SUBSCRIPTION MANAGEMENT ==========
           (function() {
               const priceForm = document.getElementById('subscriptionPriceForm');
               if (priceForm) {
                   priceForm.addEventListener('submit', function(e) {
                       e.preventDefault();
                       const btn = document.getElementById('saveMonthlyPriceBtn');
                       const input = document.getElementById('monthlyPriceInput');
                       const raw = parseInt(input.value, 10);
                       if (!Number.isFinite(raw) || raw < 1) {
                           Swal.fire('Invalid Price', 'Enter a monthly price greater than zero.', 'warning');
                           return;
                       }
                       btn.disabled = true;
                       fetch('<?= BASE_URL ?>/index.php?url=admin/saveSubscriptionSettings', {
                           method: 'POST',
                           headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                           body: 'monthly_price=' + encodeURIComponent(raw)
                       })
                       .then(res => res.json())
                       .then(data => {
                           btn.disabled = false;
                           if (!data.success) {
                               Swal.fire('Error!', data.message || 'Unable to save the price.', 'error');
                               return;
                           }
                           const text = data.formatted + ' MMK';
                           document.getElementById('currentMonthlyPrice').textContent = text;
                           document.getElementById('summaryMonthlyPrice').textContent = text;
                           Swal.fire('Saved!', 'Monthly subscription price is now ' + text + '.', 'success');
                       })
                       .catch(() => {
                           btn.disabled = false;
                           Swal.fire('Error!', 'Request failed.', 'error');
                       });
                   });
               }
           })();

           function updateFarmerSubscription(button, farmerId) {
               const row = button.closest('tr');
               const input = row ? row.querySelector('.sub-months-input') : null;
               const months = input ? parseInt(input.value, 10) : NaN;
               if (!Number.isFinite(months) || months < 1 || months > 120) {
                   Swal.fire('Invalid Period', 'Enter between 1 and 120 months.', 'warning');
                   return;
               }
               button.disabled = true;
               fetch('<?= BASE_URL ?>/index.php?url=admin/updateFarmerSubscription', {
                   method: 'POST',
                   headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                   body: 'id=' + encodeURIComponent(farmerId) + '&months=' + encodeURIComponent(months)
               })
               .then(res => res.json())
               .then(data => {
                   button.disabled = false;
                   if (!data.success) {
                       Swal.fire('Error!', data.message || 'Unable to update subscription.', 'error');
                       return;
                   }
                   if (row) {
                       const badge = row.querySelector('.sub-months-badge');
                       if (badge) badge.textContent = data.months + ' mo';
                       const total = row.querySelector('.sub-total');
                       if (total) total.innerHTML = '<strong>' + data.formatted_total + '</strong> MMK';
                       const monthly = row.querySelector('.sub-monthly');
                       if (monthly) monthly.textContent = data.formatted_monthly + ' MMK';
                   }
                   Swal.fire('Updated!', 'Subscription updated to ' + data.months + ' month(s) — ' + data.formatted_total + ' MMK.', 'success');
               })
               .catch(() => {
                   button.disabled = false;
                   Swal.fire('Error!', 'Request failed.', 'error');
               });
           }

           // ========== DEEP LINK (e.g. after saving the admin profile) ==========
           (function() {
               function applyHashView() {
                   const hash = window.location.hash || '';
                   const m = hash.match(/^#view-([a-z-]+)$/);
                   if (m && document.getElementById('view-' + m[1])) {
                       showView(m[1]);
                   }
               }
               applyHashView();
               window.addEventListener('hashchange', applyHashView);
           })();

           // ========== CHART INIT ==========
           window.onload = function() {
               const ctx = document.getElementById('growthChart')?.getContext('2d');
               if (ctx) {
                   new Chart(ctx, {
                       type: 'line',
                       data: {
                           labels: <?= json_encode($growthData['labels']) ?>,
                           datasets: [{
                               label: 'Farmers',
                               data: <?= json_encode($growthData['farmers']) ?>,
                               borderColor: '#0B2920',
                               tension: 0.2
                           }, {
                               label: 'Customers',
                               data: <?= json_encode($growthData['customers']) ?>,
                               borderColor: '#D4A373',
                               tension: 0.2
                           }]
                       },
                       options: {
                           responsive: true,
                           maintainAspectRatio: false
                       }
                   });
               }

               // Close modal if clicked outside
               window.onclick = function(event) {
                   let modal = document.getElementById('createAdminModal');
                   if (event.target == modal) {
                       closeCreateAdminModal();
                   }
               }
           };
       </script>
   </body>

   </html>
