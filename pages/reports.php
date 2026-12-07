<?php
// check if user is logged in and has admin role
if (!isset($_SESSION['reg']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo "<div class='alert alert-danger'>Access denied. Admin only.</div>";
    return;
}

// db connection and retrieve all customer orders for admin

$pdo = Tools::connect();
$stmt = $pdo->prepare('
        SELECT  orders.id AS order_id,
            users.name AS customer,
            orders.total,
            orders.status,
            orders.created_at,
            products.name AS product_name,
            order_items.quantity
        FROM orders
        INNER JOIN users ON orders.user_id = users.id
        INNER JOIN order_items ON orders.id = order_items.order_id
        INNER JOIN products ON order_items.product_id = products.id
        ORDER BY orders.id DESC
    ');

$stmt->execute();
$orders = $stmt->fetchAll();
?>

<h2>Order Report</h2>

<?php if (count($orders) > 0): ?>
    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Order Date</th>
                <th>Total</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= $order['order_id'] ?></td>
                    <td><?= htmlspecialchars($order['customer']) ?></td>
                    <td><?= htmlspecialchars($order['product_name']) ?></td>
                    <td><?= htmlspecialchars($order['quantity']) ?></td>
                    <td><?= htmlspecialchars($order['created_at']) ?></td>
                    <td>$<?= number_format((float)$order['total'], 2) ?></td>
                    <td><?= htmlspecialchars($order['status']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p>No orders found.</p>
<?php endif; ?>