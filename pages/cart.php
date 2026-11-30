<?php
declare(strict_types=1);

// get current user or guest cart
$ruser = $_SESSION['reg'] ?? 'cart';

$total = 0;
?>

<div class="container mt-4">
    <hr>
    <h2>My Cart</h2>
    <p class="text-muted">Your cart</p>

    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th>Image</th>
                <th>Product</th>
                <th>Price</th>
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
                    $total += $item->pricesale;
                    $item->drawForCart();
                }
            }
            ?>
        </tbody>
    </table>
    <h5 class="text-end">Total: $<?= number_format($total, 2) ?></h5>
</div>