<?php
declare(strict_types=1);

// get current user or guest cart
$ruser = $_SESSION['reg'] ?? 'cart';

$orderItems = [];
$orderTotal = 0;

// handles checkout function, only logged in user can checkout
if (isset($_POST['checkoutbtn'])) {
    if (!isset($_SESSION['reg'])) {
        $checkoutMessage = "Login to checkout";
    } else {
        // get customer id from db
        $pdo = Tools::connect();
        $ps = $pdo->prepare('SELECT id FROM users WHERE name = ?');
        $ps->execute([$_SESSION['reg']]);
        $userId = $ps->fetchColumn();

        // check customer id
        if ($userId === false) {
            $checkoutMessage = "Account not found!";
        } else {
            // check cart products and stock
            foreach ($_COOKIE as $k => $v) {
                if (!str_starts_with($k, $ruser . '_')) {
                    continue;
                }

                $id = (int)substr($k, strlen($ruser) + 1);
                $quantity = max(1, (int)$v);

                $item = Item::fromDb($id);

                if ($item === null) {
                    $checkoutMessage = "A product in your cart no longer exist";
                    break;
                }

                if ($quantity > $item->stock) {
                    $checkoutMessage = $item->name . " is out of stock.";
                    break;
                }

                // collet order product detaisl
                $orderItems[] = [
                    'product_id' => $id,
                    'quantity' => $quantity,
                    'price' => $item->pricesale
                ];

                // calculate order total
                $orderTotal += $item->pricesale * $quantity;
            }

            // check if cart is empty
            if (empty($orderItems) && !isset($checkoutMessage)) {
                $checkoutMessage = "Your cart is empty.";
            }

            // craete order if validation succes
            if (!isset($checkoutMessage)) {
                $ps = $pdo->prepare(
                'INSERT INTO orders (user_id, total) VALUES (?, ?)'
                );

                $ps->execute([$userId, $orderTotal]);
                $orderId = (int)$pdo->lastInsertId();

                // insert order items into db
                foreach ($orderItems as $item) {
                    $ps = $pdo->prepare(
                        'INSERT INTO order_items (order_id, product_id, quantity, price) 
                        VALUES (?, ?, ?, ?)'
                    );
                    $ps->execute([
                        $orderId,
                        $item['product_id'],
                        $item['quantity'],
                        $item['price']
                    ]);
                }

                // deduct product stock
                foreach ($orderItems as $items) {
                    $ps = $pdo->prepare(
                        'UPDATE products SET stock = stock - ? WHERE id = ?'
                    );
                    $ps->execute([
                        $items['quantity'], 
                        $items['product_id']
                    ]);
                }

                // clear cart cookies
                foreach ($orderItems as $item) {
                    $cookieName = $ruser . '_' . $item['product_id'];
                    setcookie($cookieName, '', time() - 3600, '/');
                }

                // redirect to order confirmation page
                header('Location: index.php?page=2&orderId=' . $orderId);
                exit;
            }
        }
    }
}

// handles cart action
if (isset($_POST['remove'])) {
    $id = (int)$_POST['remove'];
    $cookieName = $ruser . '_' . $id;

    setcookie($cookieName, '', time() - 3600, '/');

    header('Location: index.php?page=2&removed=1');
    exit;
} elseif (isset($_POST['updateCart'])) {
    foreach ($_POST['quantity'] as $id => $quantity) {
        $id = (int)$id;
        $quantity = (int)$quantity;

        if ($id > 0 && $quantity >0) {
            $cookieName = $ruser . '_' . $id;
            setcookie($cookieName, (string)$quantity, time() +2000, '/');
        }
    }

    header('Location: index.php?page=2&updated=1');
    exit;
}

// get customrs order history for that logged in user
$customerOrders = [];

if (isset($_SESSION['reg'])) {
    $pdo = Tools::connect();
    $ps = $pdo->prepare('
        SELECT  orders.id AS order_id,
                orders.total,
                orders.status,
                orders.created_at,
                products.name AS product_name,
                order_items.quantity,
                order_items.price
        FROM orders
        INNER JOIN order_items ON orders.id = order_items.order_id
        INNER JOIN products ON order_items.product_id = products.id
        INNER JOIN users ON orders.user_id = users.id
        WHERE users.name = ?
        ORDER BY orders.id DESC
    ');

    $ps->execute([$_SESSION['reg']]);
    $customerOrders = $ps->fetchAll();
}

// display messages
if (isset($_GET['removed'])) {
    echo "<div id='cartMessage' class='alert alert-success'>Product is removed from cart.</div>";
} elseif (isset($_GET['updated'])) {
    echo "<div id='cartMessage' class='alert alert-success'>Cart has been updated.</div>";
} elseif (isset($_GET['orderId'])) {
    echo "<div id='cartMessage' class='alert alert-success'>Order placed successfully.</div>";
}

$total = 0;
?>

<div class="container mt-4">
    <hr>
    <h2>My Cart</h2>
    <p class="text-muted">Your cart</p>

    <form action="index.php?page=2" method="post">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Remove</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // get cart products from cookie
                foreach ($_COOKIE as $k => $v) {
                    if (!str_starts_with($k, $ruser . '_')) {
                        continue;
                    }
                    $id = (int)substr($k, strlen($ruser) + 1);
                    $item = Item::fromDb($id);
                    // check if product exists
                    if ($item !== null) {
                        $quantity = max(1, (int)$v);
                        $total += $item->pricesale * $quantity;
                        $item->drawForCart($quantity);
                    }
                }
                ?>
            </tbody>
        </table>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="d-flex gap-2">
                <button type="submit" name="updateCart" class="btn btn-primary">
                    Update Cart
                </button>
                <button type="submit" name="checkoutbtn" class="btn btn-success">
                    Checkout
                </button>
            </div>
            <h5 class="text-end">Total: $<?= number_format($total, 2) ?></h5>    
        </div>
        
    </form>
    
    <!-- checkout login warning -->
    <?php if (isset($checkoutMessage)) { ?>
        <div id="cartMessage" class="alert alert-danger">
            <?= htmlspecialchars($checkoutMessage) ?>
        </div>
    <?php } ?>

    <!-- display logged in customer order history -->
        <hr class="my-5">
        <h2>My Order History</h2>
        <p class="text-muted">Previous Orders</p>

        <?php if (empty($customerOrders)) { ?>
            <p class="text-muted">No previous orders found.</p>
        <?php } else { ?>
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Order ID</th>
                        <th>Date</th>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customerOrders as $order) { ?>
                        <tr>
                            <td><?= $order['order_id'] ?></td>
                            <td><?= htmlspecialchars($order['created_at']) ?></td>
                            <td><?= htmlspecialchars($order['product_name']) ?></td>
                            <td><?= $order['quantity'] ?></td>
                            <td>$<?= number_format((float)$order['price'], 2) ?></td>
                            <td>$<?= number_format((float)$order['total'], 2) ?></td>
                            <td><?= htmlspecialchars($order['status']) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
    <?php } ?>
</div>

<!-- cart remove + updated message timeout -->
<script>
    setTimeout(function() {
        const message = document.getElementById('cartMessage');

        if (message) {
            message.remove();
        }
    }, 3000);
</script>