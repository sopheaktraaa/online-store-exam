<?php
declare(strict_types=1);

// admin only restriction
if (!isset($_SESSION['reg']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo "<div class='alert alert-danger'>Access denied, only for admin!</div>";
    return;
}

// hanldes add product
if (isset($_POST['addbtn'])) {
    $name = trim($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $pricein = (float)($_POST['pricein'] ?? 0);
    $pricesale = (float)($_POST['pricesale'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);

    // check required fields
    if ($name === '' || $category_id <= 0) {
        echo "<div class='alert alert-danger'>Fill all required fields!</div>";

        // check price and stock
    } elseif ($pricein < 0 || $pricesale < 0 || $stock <0) {
        echo "<div class='alert alert-danger'>Price and stock cannot be negative!</div>";
    } else {
        // upload image for each product
        $path = '';

        if (is_uploaded_file($_FILES['image']['tmp_name'] ?? '')) {

            // create unique image name
            $imageName = time() . '_' . basename($_FILES['image']['name']);

            $path = 'images/' . $imageName;

            // move image to project folder
            move_uploaded_file(
                $_FILES['image']['tmp_name'], __DIR__ . '/../' . $path
            );
        }

        // check image path
        if ($path === '') {
            echo "<div class='alert alert-danger'>Select an image for product!</div>";
        } else {
            // create new product
            $item = new Item(
                $name,
                $category_id,
                $description,
                $path,
                $pricein,
                $pricesale,
                $stock
            );

            $item->intoDB();
            echo "<div class='alert alert-success'>New Product Added!</div>";
        }
    }
} elseif (isset($_POST['catbtn'])) {
    $category = trim($_POST['category'] ?? '');

    // check category name
    if ($category === '') {
        echo "<div class='alert alert-danger'>Enter a category name!</div>";
    } elseif (strlen($category) > 64) {
        echo "<div class='alert alert-danger'>Category name cannot exceed 64 chars!</div>";
    } else {
        try {
            $ps = Tools::connect()->prepare(
                'INSERT INTO categories (name) VALUES (?)'
            );

            $ps->execute([$category]);
            echo "<div class='alert alert-success'>New Category Added!</div>";
        } catch (PDOException $e) {
            echo "<div class='alert alert-danger'>Category already exist!</div>";
        }
    }
}
?>

<div class="container mt-4">
    <hr>
    <!-- admin heading -->
    <div class="mb-4">
        <h2>Admin Dashboard</h2>
        <p class="text-muted">Manage Product, category and images</p>
    </div>

    <!-- add new product form -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h4 class="mb-4">Add New Product</h4>

            <form action="index.php?page=4" method="POST" enctype="multipart/form-data">
                <!-- product name -->
                <div class="mb-3">
                    <label class="form-label">Product Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <!-- prod category -->
                <div class="mb-3">
                    <label class="form-label">Select Category</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select category</option>
                        <?php foreach (Tools::connect()->query('SELECT * FROM categories') as $row): ?>
                        <option value="<?= (int)$row['id'] ?>"><?= htmlspecialchars($row['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- product description -->
                <div class="mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2"></textarea>
                </div>

                <!-- product image -->
                <div class="mb-3">
                    <label class="form-label">Product Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*" required>
                </div>

                <!-- price and stock -->
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Cost Price</label>
                        <input type="number" name="pricein" class="form-control" min="0" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Sale Price</label>
                        <input type="number" name="pricesale" class="form-control" min="0" required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Stock</label>
                        <input type="number" name="stock" class="form-control" min="0" required>
                    </div>
                </div>

                <!-- add new product button -->
                <button type="submit" name="addbtn" class="btn btn-primary">Add Product</button>
            </form>
        </div>
    </div>

    <!-- add category form -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h4 class="mb-3">Add New Category</h4>
            <form action="index.php?page=4" method="POST">
                <div class="d-flex gap-2 align-items-end">
                    <div style="width: 50%;">
                        <label class="form-label">Category Name</label>
                        <input type="text" name="category" class="form-control" maxlength="64" required>
                    </div>
                    <button type="submit" name="catbtn" class="btn btn-primary">Add Category</button>
                </div>
            </form>
        </div>
    </div>
</div>