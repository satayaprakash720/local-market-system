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
            <p>Status: <?= ucfirst($order['payment_status'] ?? 'pending') ?></p>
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