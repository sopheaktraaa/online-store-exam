<?php
declare(strict_types=1);

// get current user or guest cart
$ruser = $_SESSION['reg'] ?? 'cart';


// handles cart action
if (isset($_POST['remove'])) {
    $id = (int)$_POST['remove'];
    $cookieName = $ruser . '_' . $id;

    setcookie($cookieName, '', time() - 3600, '/');

    header('Location: index.php?page=2&removed=1');
    exit;
} elseif (isset(($_POST['updateCart']))) {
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

// display messages
if (isset($_GET['removed'])) {
    echo "<div id='cartMessage' class='alert alert-success'>Product is removed from cart.</div>";
} else {
    echo "<div id='cartMessage' class='alert alert-success'>Cart has been updated.</div>";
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
                        $quantity = ((int)$v === $id) ? 1 : max(1,(int)$v);
                        $total += $item->pricesale * $quantity;
                        $item->drawForCart($quantity);
                    }
                }
                ?>
            </tbody>
        </table>

        <div class="d-flex justify-content-between align-items-center">
            <button type="submit" name="updateCart" class="btn btn-primary">
                Update Cart
            </button>
        </div>
    </form>
    <h5 class="text-end">Total: $<?= number_format($total, 2) ?></h5>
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