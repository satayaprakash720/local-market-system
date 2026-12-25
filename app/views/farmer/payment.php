<?php
// app/views/farmer/payment.php
require_once __DIR__ . '/../../../core/helpers.php';

// Data from controller
$months = (int)$subscriptionMonths;
$total  = (int)$subscriptionPrice;
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>AgriLink Payment</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background:
                linear-gradient(rgba(11, 41, 32, .6), rgba(27, 67, 50, .6)),
                url('https://images.unsplash.com/photo-1464226184884-fa280b87c399');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }

        .container {
            background: #fff;
            max-width: 600px;
            width: calc(100% - 24px);
            padding: 30px;
            border-radius: 20px;
            box-sizing: border-box;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        }

        /* --- UPDATED LOGO CSS --- */
        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            /* Space between logo and text */
            font-size: 28px;
            font-weight: 700;
            color: #1B4332;
            margin-bottom: 5px;
        }

        .logo img {
            height: 40px;
            /* Adjust height to match your text size */
            width: auto;
            object-fit: contain;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 20px;
        }

        .summary {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
        }

        .summary div {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
            font-weight: 600;
        }

        /* --- PAYMENT SELECTION --- */
        .payment-box {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .payment-box input {
            display: none;
        }

        .method {
            border: 2px solid #ddd;
            border-radius: 14px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            font-size: 18px;
            font-weight: 700;
            transition: all 0.2s ease;
        }

        #kbz:checked+.method {
            border-color: #00A651;
            background: #f0fff4;
            color: #00A651;
        }

        #wave:checked+.method {
            border-color: #5D2E8C;
            background: #f6f0ff;
            color: #5D2E8C;
        }

        .qr-container {
            grid-column: span 2;
            display: none;
            text-align: center;
            padding: 20px;
            border: 1px solid #eee;
            border-radius: 12px;
            margin-top: 10px;
            background: #fafafa;
        }

        #kbz:checked~.qr-kbz {
            display: block;
        }

        #wave:checked~.qr-wave {
            display: block;
        }

        .qr-container img {
            width: 180px;
            border-radius: 8px;
        }

        .qr-label {
            display: block;
            font-size: 12px;
            color: #888;
            margin-top: 8px;
        }

        .upload {
            margin-top: 25px;
        }

        .upload label {
            font-size: 14px;
            color: #444;
        }

        input[type="file"] {
            width: 100%;
            margin-top: 10px;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .btn {
            flex: 1;
            padding: 16px;
            border: none;
            border-radius: 14px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            box-sizing: border-box;
        }

        .btn-confirm {
            background: #D4A373;
            color: white;
        }

        .btn-cancel {
            background: #e0e0e0;
            color: #555;
        }

        .btn:hover {
            opacity: 0.9;
        }

        @media (max-width: 480px) {
            .container {
                padding: 22px 16px;
                border-radius: 16px;
            }

            .logo {
                font-size: 24px;
            }

            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

    <div class="container">

        <div class="logo">
            <span>
                <i class="fa-solid fa-leaf" style="color:#D4A373;"></i>
                <span style="color:#1B4332;">Agri</span><span style="color:#D4A373;">Link</span>
            </span>
        </div>



        <div class="subtitle">Scan QR & Confirm Payment</div>

        <?php if (!empty($_SESSION['error'])): ?>
            <div style="background:#fdecea;color:#b71c1c;padding:12px 15px;border-radius:10px;margin-bottom:15px;text-align:center;">
                <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="summary">
            <div><span>Plan</span><span>Farmer Subscription</span></div>
            <div><span>Monthly Rate</span><span><?= number_format((int)($monthlyPrice ?? subscription_monthly_price())) ?> MMK</span></div>
            <div><span>Duration</span><span><?= $months ?> Month(s)</span></div>
            <div><span>Total</span><span><?= number_format($total) ?> MMK</span></div>
        </div>

        <form method="POST"
        id="paymentForm"
            action="<?= base_url('farmer/confirmPayment') ?>"
            enctype="multipart/form-data">

            <div class="payment-box">
                <input type="radio" id="kbz" name="payment_method" value="kbz" checked>
                <label for="kbz" class="method">KBZ Pay</label>

                <input type="radio" id="wave" name="payment_method" value="wave">
                <label for="wave" class="method">Wave Pay</label>

                <div class="qr-container qr-kbz">
                    <img src="https://cdn.shopify.com/s/files/1/0762/8917/9936/files/KBZ-MMQR.jpg?v=1765864237">
                    <span class="qr-label">Scan with KBZ Pay App</span>
                </div>

                <div class="qr-container qr-wave">
                    <img src="https://www.moi.gov.mm/sites/default/files/announcement-image/2024-09/09.JPG">
                    <span class="qr-label">Scan with Wave Pay App</span>
                </div>
            </div>

            <div class="upload">
                <label><strong>Upload Transaction Screenshot</strong></label>
                <input type="file" name="screenshot" required>
            </div>

            <div class="btn-group">
                <a href="<?= base_url('auth/register') ?>" class="btn btn-cancel">Cancel</a>
                <button type="submit" class="btn btn-confirm">Confirm Payment</button>
            </div>

        </form>

    </div>

    <script>
document.getElementById("paymentForm").addEventListener("submit", function(e) {
    e.preventDefault(); 

    Swal.fire({
        title: 'Confirm Payment?',
        text: "Please make sure you uploaded the correct screenshot.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#1B4332',
        cancelButtonColor: '#D4A373',
        confirmButtonText: 'Yes, Submit',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            this.submit(); 
        }
    });
});
</script>
</body>

</html>