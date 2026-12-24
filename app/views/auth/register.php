<?php
// Handle error display
require_once __DIR__ . '/../../../core/helpers.php';
$errors = $errors ?? [];
$monthlyPrice = isset($monthlyPrice) ? (int)$monthlyPrice : subscription_monthly_price();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>AgriLink | Register</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    
    <!-- Myanmar Font -->
    <link href="https://fonts.googleapis.com/css2?family=Pyidaungsu&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        :root {
            --primary-deep: #0B2920;
            --primary-light: #1B4332;
            --gold-harvest: #D4A373;
            --earth-white: #FCFDFB;
            --input-border: #ccc;
            --input-focus: #1B4332;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', 'Pyidaungsu', sans-serif;
            background: linear-gradient(135deg,
                    rgba(11, 41, 32, 0.9),
                    rgba(27, 67, 50, 0.8)),
                url('https://images.unsplash.com/photo-1464226184884-fa280b87c399?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .auth-container {
            background: var(--earth-white);
            width: 100%;
            max-width: 520px;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.25);
            transition: 0.3s;
        }

        .auth-container:hover {
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            font-family: 'Playfair Display', 'Pyidaungsu', serif;
            font-size: 2rem;
            color: var(--primary-light);
            margin-bottom: 15px;
        }

        .logo i {
            color: var(--gold-harvest);
        }

        .subtitle {
            text-align: center;
            color: #555;
            margin-bottom: 30px;
            font-weight: 500;
        }

        .role-switch {
            display: flex;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 25px;
            border: 1px solid #ddd;
        }

        .role-switch label {
            flex: 1;
            padding: 14px;
            text-align: center;
            cursor: pointer;
            font-weight: 600;
            background: #f7f7f7;
            transition: 0.3s;
            border-right: 1px solid #ddd;
            font-family: 'Outfit', 'Pyidaungsu', sans-serif;
        }

        .role-switch label:last-child {
            border-right: none;
        }

        .role-switch input {
            display: none;
        }

        .role-switch input:checked+label {
            background: var(--primary-light);
            color: white;
        }

        form input,
        form select {
            width: 100%;
            padding: 14px 16px;
            margin-bottom: 12px;
            border-radius: 12px;
            border: 1px solid var(--input-border);
            font-size: 0.95rem;
            transition: 0.3s;
            font-family: 'Outfit', 'Pyidaungsu', sans-serif;
        }

        form input:focus,
        form select:focus {
            outline: none;
            border-color: var(--input-focus);
            box-shadow: 0 0 8px rgba(27, 67, 50, 0.3);
        }

        .field-error {
            color: #c0392b;
            font-size: 0.8rem;
            margin-bottom: 10px;
            display: block;
        }

        .error-box {
            background: #ffe6e6;
            color: #c0392b;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 600;
        }

        .price-box {
            background: #f8f8f8;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
            font-weight: 600;
            color: var(--primary-light);
            display: none;
            text-align: center;
        }

        .per-month-price {
            background: #e8f0fe;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 0.95rem;
            color: var(--primary-light);
            border-left: 4px solid var(--gold-harvest);
            text-align: center;
        }

        .btn-submit {
            width: 100%;
            padding: 16px;
            border-radius: 14px;
            border: none;
            background: var(--gold-harvest);
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
            font-family: 'Outfit', 'Pyidaungsu', sans-serif;
        }

        .btn-submit:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }

        .auth-footer {
            text-align: center;
            margin-top: 25px;
            font-size: 0.9rem;
        }

        .auth-footer a {
            color: var(--primary-light);
            font-weight: 600;
            text-decoration: none;
        }

        /* Profile Upload */
        .profile-upload {
            text-align: center;
            margin-bottom: 25px;
        }

        #profileLabel {
            display: inline-block;
            cursor: pointer;
        }

        #profilePreview {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid var(--primary-light);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
            transition: 0.3s;
        }

        #profilePreview:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 14px rgba(0, 0, 0, 0.3);
        }

        #profileName {
            margin-top: 8px;
            font-size: 0.85rem;
            color: #555;
        }

        .myanmar-text {
            font-family: 'Pyidaungsu', sans-serif;
        }

        @media (max-width: 600px) {
            .auth-container {
                padding: 40px 20px;
            }

            #profilePreview {
                width: 90px;
                height: 90px;
            }
        }
    </style>
</head>

<body>

    <div class="auth-container">

        <div class="logo">
            <span>
                <i class="fa-solid fa-leaf" style="color:#D4A373;"></i>
                <span style="color:#1B4332;">Agri</span><span style="color:#D4A373;">Link</span>
                <span style="font-size: 0.8rem; background: #1B4332; color: white; padding: 4px 10px; border-radius: 20px; margin-left: 10px;">MMK</span>
            </span>
        </div>
        <p class="subtitle">
            <span class="myanmar-text">အကောင့်အသစ်ဖွင့်ရန်</span> | Create your account
        </p>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <span class="myanmar-text">အောက်ပါအမှားများကို ပြင်ဆင်ပါ</span> | Please fix the errors below
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= base_url('auth/register') ?>" enctype="multipart/form-data">

            <div class="profile-upload">
                <label for="profile" id="profileLabel">
                    <img id="profilePreview" src="<?= base_url('uploads/profiles/placeholder.png') ?>" alt="Profile Preview">
                </label>
                <input type="file" id="profile" name="profile" accept="image/*" style="display:none;">
                <div id="profileName"></div>
                <small class="myanmar-text">ပရိုဖိုင်ပုံတင်ရန် နှိပ်ပါ</small> | <small>Click to upload</small>
                <?php if (!empty($errors['profile'])): ?><small class="field-error"><?= htmlspecialchars($errors['profile']) ?></small><?php endif; ?>
            </div>

            <!-- ROLE SWITCH -->
            <div class="role-switch">
                <input type="radio" id="farmer" name="role" value="farmer" <?= (($_POST['role'] ?? 'farmer') == 'farmer') ? 'checked' : '' ?>>
                <label for="farmer"><span class="myanmar-text">တောင်သူ</span> | Farmer</label>

                <input type="radio" id="customer" name="role" value="customer" <?= (($_POST['role'] ?? '') == 'customer') ? 'checked' : '' ?>>
                <label for="customer"><span class="myanmar-text">ဝယ်သူ</span> | Customer</label>
            </div>

            <input type="text" name="name" placeholder="အမည်အပြည့်အစုံ | Full Name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            <?php if (!empty($errors['name'])): ?><small class="field-error"><?= htmlspecialchars($errors['name']) ?></small><?php endif; ?>

            <input type="email" name="email" placeholder="Email Address" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            <?php if (!empty($errors['email'])): ?><small class="field-error"><?= htmlspecialchars($errors['email']) ?></small><?php endif; ?>

            <input type="password" name="password" placeholder="စကားဝှက် | Password" required>
            <?php if (!empty($errors['password'])): ?><small class="field-error"><?= htmlspecialchars($errors['password']) ?></small><?php endif; ?>

            <input type="password" name="confirm_password" placeholder="စကားဝှက်အတည်ပြုရန် | Confirm Password" required>
            <?php if (!empty($errors['confirm_password'])): ?><small class="field-error"><?= htmlspecialchars($errors['confirm_password']) ?></small><?php endif; ?>

            <input type="text" name="phone" placeholder="ဖုန်းနံပါတ် | Phone Number" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
            <?php if (!empty($errors['phone'])): ?><small class="field-error"><?= htmlspecialchars($errors['phone']) ?></small><?php endif; ?>

            <!-- FARMER ONLY -->
            <div id="farmerFields" style="<?= (($_POST['role'] ?? 'farmer') == 'farmer') ? 'display:block;' : 'display:none;' ?>">
                <input type="text" name="address" placeholder="လိပ်စာ | Address" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
                <?php if (!empty($errors['address'])): ?><small class="field-error"><?= htmlspecialchars($errors['address']) ?></small><?php endif; ?>

                <!-- Per Month Price Display -->
                <div class="per-month-price">
                    <span class="myanmar-text">လစဉ်ကြေး</span> | Per Month Price: 
                    <strong><?= number_format($monthlyPrice) ?> MMK</strong>
                </div>

                <input type="number" 
                       name="months" 
                       id="months" 
                       min="1" 
                       value="<?= htmlspecialchars($_POST['months'] ?? '1') ?>"
                       placeholder="လအရေအတွက် | Number of months"
                       onkeydown="return event.keyCode !== 69 && event.keyCode !== 189 && event.keyCode !== 109"
                       oninput="this.value = this.value < 1 ? 1 : this.value">
                <?php if (!empty($errors['months'])): ?><small class="field-error"><?= htmlspecialchars($errors['months']) ?></small><?php endif; ?>

                <div class="price-box" id="priceBox" style="display: block;">
                    <span class="myanmar-text">စုစုပေါင်းကြေး</span> | Subscription Total: 
                    <span id="totalPrice"><?= number_format(max(1, (int)($_POST['months'] ?? 1)) * $monthlyPrice) ?></span> MMK
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <span class="myanmar-text">ဆက်လုပ်ရန်</span> | Continue
            </button>
        </form>

        <div class="auth-footer">
            <span class="myanmar-text">အကောင့်ရှိပြီးသားလား။</span> | Already have an account? 
            <a href="<?= base_url('auth/login') ?>">
                <span class="myanmar-text">ဝင်ရောက်ရန်</span> | Login
            </a>
        </div>

    </div>

    <script>
        // ROLE SWITCH & PRICE
        const farmerRadio = document.getElementById('farmer');
        const customerRadio = document.getElementById('customer');
        const farmerFields = document.getElementById('farmerFields');
        const priceBox = document.getElementById('priceBox');
        const monthsInput = document.getElementById('months');
        const totalPrice = document.getElementById('totalPrice');
        const PRICE_PER_MONTH = <?= (int)$monthlyPrice ?>;

        function updatePrice() {
            const months = parseInt(monthsInput.value) || 1;
            totalPrice.textContent = (months * PRICE_PER_MONTH).toLocaleString();
        }

        function toggleRole() {
            if (farmerRadio.checked) {
                farmerFields.style.display = 'block';
                priceBox.style.display = 'block';
                updatePrice();
            } else {
                farmerFields.style.display = 'none';
            }
        }

        farmerRadio.addEventListener('change', toggleRole);
        customerRadio.addEventListener('change', toggleRole);
        monthsInput.addEventListener('input', updatePrice);
        toggleRole();

        const profileInput = document.getElementById('profile');
        const profilePreview = document.getElementById('profilePreview');
        const profileName = document.getElementById('profileName');

        profileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    profilePreview.src = e.target.result;
                }
                reader.readAsDataURL(file);
                profileName.textContent = file.name;
            }
        });
    </script>

</body>

</html>