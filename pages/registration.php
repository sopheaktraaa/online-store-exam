<?php 
declare(strict_types=1);
?>

<div class="container mt-4">
    <div class="mb-4">
        <h2 class="mb-1">Registration</h2>
        <p class="text-muted mb-0">Create a new user account</p>
    </div>

    <div class="card shadow-sm border-0" style="max-width: 650px;">
        <div class="card-body p-4">
            <?php if (!isset($_POST['regbtn'])): ?>
                <h4 class="mb-4">Registration Form:</h4>

                <!-- reg form -->
                <form action="index.php?page=3" method="post">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="pass1" class="form-control" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Confirm Pass</label>
                        <input type="password" name="pass2" class="form-control" required>
                    </div>

                    <button type="submit" name="regbtn" class="btn btn-primary">Register</button>
                </form>

            <?php else:
                // check pass1 & 2 match
                if (($_POST['pass1'] ?? '') !== ($_POST['pass2'] ?? '')) {
                    echo "<div class='alert alert-danger mb-0'>Pass must match!</div>";
                } elseif (Tools::register(
                    $_POST['name'] ?? '',
                    $_POST['pass1'] ?? ''
                )) {
                    echo "<div class='alert alert-success mb-0'>User added!</div>";
                }
            endif; ?>
        </div>
    </div>
</div>