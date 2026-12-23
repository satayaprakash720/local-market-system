<?php if (empty($orders)): ?>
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
<?php endif; ?>