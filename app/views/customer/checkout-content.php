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
                <option value="kbz">KBZ Pay</option>
                <option value="wave">Wave Money</option>
            </select>
        </div>

        <div class="form-group">
            <label>Order Notes (Optional)</label>
            <textarea name="notes" rows="3" placeholder="Any special instructions?"></textarea>
        </div>

        <button type="submit" class="checkout-btn">Place Order</button>
    </form>

    <div class="order-summary" style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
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

        <div class="summary-total" style="font-weight: 700; font-size: 1.2rem; color: var(--gold-harvest); padding-top: 15px; display: flex; justify-content: space-between;">
            <span>Total</span>
            <span><?= number_format($total) ?> MMK</span>
        </div>
    </div>
</div>