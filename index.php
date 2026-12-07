<?php
declare(strict_types=1);

// start session
session_start();
ob_start();

require_once __DIR__ . '/pages/classes.php';

// get current page
$page = (int)($_GET['page'] ?? 1);

// handles login
if (isset($_POST['loginbtn'])) {

    if (Customer::login(
        $_POST['name'] ?? '',
        $_POST['pass'] ?? '',
    )) {
        header('Location: index.php');
        exit;
    } else {
        $msg = "Incorrect username or password!";
    }
}

// handles logout
if (isset($_GET['logout'])) {
    unset($_SESSION['reg'], $_SESSION['role']);

    header('Location: index.php?page=1');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Store</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet">
</head>
<body>
    <div class="container mt-3">

        <!-- login -->
        <div class="d-flex justify-content-end mb-3">
            <?php if (isset($_SESSION['reg'])): ?>

                <span class="me-3">Welcome, <?= htmlspecialchars($_SESSION['reg']) ?>!</span>
                <a href="index.php?logout=1" class="btn btn-outline-danger btn-sm">Logout</a>

            <?php else: ?>

                <!-- login form -->
                <form action="index.php?page=<?= $page ?>" method="POST" class="d-flex gap-2">
                    <input type="text" name="name" class="form-control form-control-sm" required>
                    <input type="password" name="pass" class="form-control form-control-sm" required>
                    <button type="submit" name="loginbtn" class="btn btn-primary btn-sm">Login</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- nav pills -->
        <?php require_once __DIR__ . '/pages/menu.php'; ?>

        <!-- main content -->
        <?php
        match ($page) {
            1       =>  require __DIR__ . '/pages/catalog.php',
            2       =>  require __DIR__ . '/pages/cart.php',
            3       =>  require __DIR__ . '/pages/registration.php',
            4       =>  require __DIR__ . '/pages/admin.php',
            5       =>  require __DIR__ . '/pages/reports.php',
            default =>  print 'Page not found.'
        };
        ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // get current user or guest cart
        const uname = <?= json_encode($_SESSION['reg'] ?? 'cart') ?>;

        // create cart for cookie, store for 30 minutes
        function createCookie(uname, id) {
            const expires = new Date(Date.now() + 30 * 60 * 1000).toUTCString();
            document.cookie = `${uname}=${id}; path=/; expires=${expires}`;
        }

        function eraseCookie(uname) {
            for (const c of document.cookie.split('; ')) {
                const [key] = c.split('=');

                if (key.startsWith(uname)) {
                    document.cookie = `${key}=; path=/; expires=Thu, 01 Jan 1900 00:00:00 GMT`;
                }
            }
        }

        // add product to cart
        function addToCart(id) {
            createCookie(`${uname}_${id}`, 1);
            alert('Product added to cart!');
        }
    </script>

    <!-- edit product success message timer -->
    <script>
        setTimeout(function() {
            const message = document.getElementById('successMessage');

            if (message) {
                message.remove();
            }
        }, 3000);
    </script>
    
    <!-- edit category msg time -->
    <script>
        setTimeout(function() {
            const message = document.getElementById('categoryMessage');

            if (message) {
                message.remove();
            }
        }, 3000);
    </script>
</body>
</html>