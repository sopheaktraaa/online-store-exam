<?php
declare(strict_types=1);

// admin only restriction
if (!isset($_SESSION['reg']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo "<div class='alert alert-danger'>Access denied, only for admin!</div>";
    return;
}

// handles get product info for editing (prefil edit form)
$editItem = null;
if (isset($_GET['edit_product'])) {
    $editId = (int)$_GET['edit_product'];
    $editItem = Item::fromDb($editId);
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
    // handles add category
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

    // handles update category
} elseif (isset($_POST['updateCatbtn'])) {
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $categoryName = trim($_POST['category'] ?? '');

    if ($categoryId <= 0 || $categoryName === '') {
        echo "<div id='categoryMessage' class='alert alert-danger'>Invalid Category Info!</div";
    } elseif (strlen($categoryName) > 64) {
        echo "<div id ='categoryMessage' class='alert alert-danger'>Category name cannot exceed 64 chars!</div";
    } else {
        $pdo = Tools::connect();

        $ps = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
        $ps->execute([$categoryName, $categoryId]);
        echo "<div id='categoryMessage' class='alert alert-success'>Category updated!</div";
    }
    
    // handles delete category
} elseif (isset($_POST['deleteCatbtn'])) {
    $categoryId = (int)($_POST['category_id'] ?? 0);

    if ($categoryId <= 0) {
        echo "<div id='categoryMessage' class='alert alert-danger'>Invalid category id!</div>";
    } else {
        $pdo = Tools::connect();

        // check if category has products
        $ps = $pdo->prepare(
            'SELECT COUNT(*) FROM products WHERE category_id = ?'
        );
        $ps->execute([$categoryId]);

        if ($ps->fetchColumn() > 0) {
            echo "<div id='categoryMessage' class='alert alert-danger'>Cannot delete. This category still has products!</div>";
        } else {
            $ps = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $ps->execute([$categoryId]);

            echo "<div id='categoryMessage' class='alert alert-success'>Category deleted!</div>";
        }
    }
    // handles update product
} elseif (isset($_POST['updatebtn'])) {
    $productId = (int)($_POST['product_id'] ?? 0);

    // get existing product
    $oldItem = Item::fromDb($productId);

    if ($oldItem === null) {
        echo "<div class='alert alert-danger'>Product not found!</div>";
    } else {
        $name = trim($_POST['name'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $pricein = (float)($_POST['pricein'] ?? 0);
        $pricesale = (float)($_POST['pricesale'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);

        // check required fields
        if ($name === '' || $category_id <= 0) {
            echo "<div class='alert alert-danger'>Required all fields!</div>";

            // check price and stock
        } elseif ($pricein < 0 || $pricesale < 0 || $stock < 0) {
            echo "<div class='alert alert-danger'>Price and stock cannot be lest than 0!</div>";
        } else {
            // keep existing image by default
            $imagePath = $oldItem->image;
            $uploadError = '';

            // check if admin upload new image
            if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    $uploadError = 'Image upload has failed!';
                } elseif ($_FILES['image']['size'] > 15 * 1024 * 1024) {
                    $uploadError = 'Image must not exceed 15 MB!';
                } else {
                    // check image type
                    $imageInfo = getimagesize($_FILES['image']['tmp_name']);

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/gif' => 'gif',
                        'image/webp' => 'webp',
                    ];

                    if ($imageInfo === false || !isset($allowedTypes[$imageInfo['mime']])) {
                        $uploadError = 'Only JPG, PNG, GIF and WEBP allowed!';
                    } else {
                        // create unique image name
                        $imageName = uniqid('product_', true) . '.' . $allowedTypes[$imageInfo['mime']];
                        $newImagePath = 'images/' . $imageName;

                        // move them to project folder
                        if (move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../' . $newImagePath)) {
                            $imagePath = $newImagePath;
                        } else {
                            $uploadError = 'Cannot save your upload image!';
                        }
                    }
                }
            }

            if ($uploadError !== '') {
                echo "<div class='alert alert-danger'>" . htmlspecialchars($uploadError) . "</div>";
            } else {
                // update prod info
                $ps = Tools::connect()->prepare(
                    'UPDATE products SET name = ?, category_id = ?, description = ?, image = ?, pricein = ?, pricesale = ?, stock = ?
                    WHERE id = ?'
                );
                $ps->execute([
                    $name,
                    $category_id,
                    $description,
                    $imagePath,
                    $pricein,
                    $pricesale,
                    $stock,
                    $productId
                ]);

                // delete old image after successfully uplaod new and replace
                if ($imagePath !== $oldItem->image && str_starts_with($oldItem->image, 'images/')) {
                    $oldImageFile = __DIR__ . '/../' . $oldItem->image;
                    
                    if (is_file($oldImageFile)) {
                        unlink($oldImageFile);
                    }
                }

                echo "<div id='successMessage' class='alert alert-success'>Product updated!</div>";
                $editItem = null;
                unset($_GET['edit_product']);
            }
        }
    }

    // handles delete product
} elseif (isset($_POST['deletebtn'])) {
    $productId = (int)($_POST['product_id'] ?? 0);

    $pdo = Tools::connect();

    // check if product has been ordered, if yes, we dont remove from order history
    $ps = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
    $ps->execute([$productId]);

    if ($ps->fetchColumn() > 0) {
        echo "<div class='alert alert-danger'>Cannot delete product. Product exist in order history!</div>";
    } else {
        // get product image
        $item = Item::fromDb($productId);

        if ($item !== null) {
            // delele all product images
            $ps = $pdo->prepare('SELECT image FROM product_images WHERE product_id = ?');
            $ps->execute([$productId]);
            $images = $ps->fetchAll();

            foreach ($images as $image) {
                $imageFile = __DIR__ . '/../' . $image['image'];
                if (is_file($imageFile)) {
                    unlink($imageFile);
                }
            }

            // delete product iamage
            $imageFile = __DIR__ . '/../' . $item->image;
            if (is_file($imageFile)) {
                unlink($imageFile);
            }

            // delete product form db
            $ps = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $ps->execute([$productId]);

            echo "<div id='successMessage' class='alert alert-success'>Product deleted.</div>";
        } else {
            echo "<div class='alert alert-danger'>Product not found.</div>";
        }
    }
}

// get product serach + cat filter, for admin prod + cat management (view, edit, delete)
$manageCat = (int)($_GET['product_category'] ?? 0);
$manageSearch = trim($_GET['product_search'] ?? '');

// get filtered product
$products = Item::getItems($manageCat, $manageSearch);
?>

<div class="container mt-4">
    <hr>
    <!-- admin heading -->
    <div class="mb-4">
        <h2>Admin Dashboard</h2>
        <p class="text-muted">Manage product, categories and images</p>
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

    <!-- manage categories -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h4 class="mb-3">Manage Categories</h4>

            <?php
            $pdo = Tools::connect();
            $ps = $pdo->query('SELECT id, name FROM categories ORDER BY id');
            $categories = $ps->fetchAll();
            ?>

            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Category Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category) { ?>
                            <tr>
                                <td><?= $category['id'] ?></td>
                                <td><?= htmlspecialchars($category['name']) ?></td>
                                <td>
                                    <!-- using bootstrap modal for pop edit form -->
                                    <button type="button" class="btn btn-sm btn-warning"
                                    data-bs-toggle="modal" data-bs-target="#editCategory<?= $category['id'] ?>">Edit</button>
                                    <form action="index.php?page=4" method="POST" style="display: inline;">
                                        <input type="hidden" name="category_id" value="<?= $category['id'] ?>">
                                        <button type="submit" name="deleteCatbtn" class="btn btn-sm btn-danger" 
                                        onclick="return confirm('Delete this category?')">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>

                            <!-- edit category modal -->
                            <div class="modal fade" id="editCategory<?= $category['id'] ?>"tabindex="-1">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">

                                        <form action="index.php?page=4" method="POST">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Category</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>

                                            <div class="modal-body">
                                                <input type="hidden" name="category_id" value="<?= $category['id']?>">
                                                <label class="form-label">Category Name</label>
                                                <input type="text" name="category" class="form-control" value="<?= htmlspecialchars($category['name']) ?>" maxlength="64" required>
                                            </div>

                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" name="updateCatbtn" class="btn btn-primary">Save Change</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                    <?php } ?>
                </tbody>
            </table>
        </div>

    </div>

    <!-- edit product form -->
    <?php if ($editItem !== null): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <h4 class="mb-4">Edit Product</h4>
                <form action="index.php?page=4&edit_product=<?= $editItem->id ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="product_id" value="<?= $editItem->id ?>">

                    <!-- prod name -->
                    <div class="mb-3">
                        <label class="form-label">Product Name</label>
                        <input type="text" name="name" class="form-control"
                        value="<?= htmlspecialchars($editItem->name) ?>" required>
                    </div>

                    <!-- prod cat -->
                    <div class="mb-3">
                        <label class="form-label">Select Category</label>
                        <select name="category_id" class="form-select" required>
                            <?php foreach (Tools::connect()->query('SELECT * FROM categories') as $row): ?>
                                <option value="<?= (int)$row['id'] ?>"
                                    <?= $editItem->category_id === (int)$row['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($row['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- prod description -->
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2">
                            <?= htmlspecialchars($editItem->description) ?>
                        </textarea>
                    </div>

                    <!-- prod image -->
                    <div class="mb-3">
                        <label class="form-label">Product Image</label>
                        <div>
                            <img src="<?= htmlspecialchars($editItem->image) ?>" alt="Product"
                            width="100" height="100" style="object-fit: contain;">
                        </div>
                    </div>

                    <!-- replace prod image -->
                    <div class="mb-3">
                        <label class="form-label">Change Product Image (Optional)</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>

                    <!-- price and stock -->
                    <div class="mb-3">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Cost Price</label>
                            <input type="number" name="pricein" class="form-control" min="0" value="<?= $editItem->pricein ?>" required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Sale Price</label>
                            <input type="number" name="pricesale" class="form-control" min="0" value="<?= $editItem->pricesale ?>" required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Stock</label>
                            <input type="number" name="stock" class="form-control" min="0" value="<?= $editItem->stock ?>" required>
                        </div>
                    </div>

                    <button type="submit" name="updatebtn" class="btn btn-primary">Save Changes</button>

                    <a href="index.php?page=4" class="btn btn-secondary">Cancel</a>

                </form>
            </div>
            
        </div>
    <?php elseif (isset($_GET['edit_product'])): ?>
        <div class="alert alert-danger">Product not found!</div>
    <?php endif; ?>
    <!-- manage products table-->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <h4 class="mb-4">Manage Products</h4>
            <!-- search + category filter -->
            <form action="index.php" method="GET" class="row g-3 mb-4">
                <input type="hidden" name="page" value="4">
                <div class="col-md-5">
                    <input type="text" name="product_search" class="form-control" placeholder="Search product.." value="<?= htmlspecialchars($manageSearch) ?>">
                </div>

                <div class="col-md-4">
                    <select name="product_category" class="form-select">
                        <option value="0">All categories</option>
                        <?php foreach (Tools::connect()->query(
                            'SELECT * FROM categories'
                        ) as $row): ?>
                            <option value="<?= (int)$row['id'] ?>"
                                <?= $manageCat === (int)$row['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($row['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="index.php?page=4" class="btn btn-secondary">Reset</a>
                </div>
            </form>

            <!-- product table -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Cost Price</th>
                            <th>Sale Price</th>
                            <th>Stock</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (count($products) > 0): ?>
                            <?php foreach ($products as $item): ?>
                                <tr>
                                    <td>
                                        <img src="<?= htmlspecialchars($item->image) ?>" alt="product"
                                        width="60" height="60" style="object-fit: cover;">
                                    </td>
                                    <td><?= htmlspecialchars($item->name) ?></td>
                                    <td><?= $item->category_id ?></td>
                                    <td><?= number_format($item->pricein, 2) ?></td>
                                    <td><?= number_format($item->pricesale, 2) ?></td>
                                    <td><?= $item->stock ?></td>
                                    <td>
                                        <!-- reload as normal page, no AJAX here-->
                                        <!-- return confirm is built in function -->
                                        <a href="index.php?page=4&edit_product=<?= $item->id ?>" class="btn btn-sm btn-warning me-2"
                                        onclick="return confirm('Edit this product?')">
                                            Edit
                                        </a>
                                        <form action="index.php?page=4" method="POST" style="display: inline;">
                                            <input type="hidden" name="product_id" value="<?= $item->id ?>">
                                            <button type="submit" name="deletebtn" class="btn btn-sm btn-danger"
                                            onclick="return confirm('Delete this product?')">Delete</button>
                                        </form>
                                    </td>
                                    
                                </tr>
                            <?php endforeach; ?>

                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted">No product found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            </div>
        </div>
    </div>
</div>