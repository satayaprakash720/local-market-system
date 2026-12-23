<?php if (empty($cartItems)): ?>
    <div class="empty-state">
        <i class="fa-solid fa-shopping-cart"></i>
        <h2>Your cart is empty</h2>
        <p>Looks like you haven't added any products yet.</p>
        <a href="<?= $base_url ?>/marketplace" class="continue-shopping">
            <i class="fa-solid fa-arrow-left"></i> Continue Shopping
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
<?php endif; ?>