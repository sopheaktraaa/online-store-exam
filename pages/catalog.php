<?php
declare(strict_types=1);
?>

<div class="container mb-4">
    <!-- catalog heading -->
    <div class="mb-4">
        <hr>
        <h2 class="mb-1">Product Catalog</h2>
        <p class="text-muted">Browse Our Products</p>
    </div>

    <!-- search product -->
    <div class="mb-3" style="max-width: 400px;">
        <input type="text" id="search" class="form-control" placeholder="Search our products">
    </div>

    <!-- Catalog filter -->
    <div class="mb-4" style="max-width: 300px;">
        <label class="form-label">Select category</label>

        <select class="form-select" id="catid">
            <option value="0">All categories</option>

            <?php foreach (Tools::connect()->query('SELECT * FROM categories') as $row): ?>
                <option value="<?= (int)$row['id'] ?>"><?= htmlspecialchars($row['name'])?></option>    
            <?php endforeach; ?>
        </select>
    </div>

    <!-- product card -->
    <div class="row g-4" id="result">
        <?php foreach (Item::getItems() as $item): ?>
            <?php $item->draw(); ?>
        <?php endforeach; ?>
    </div>
</div>

<script>
    // ajax category filter + search
    async function loadItems() {
        const res = await fetch('pages/lists.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({ 
                cat: document.getElementById('catid').value,
                search: document.getElementById('search').value
            })
    });
        document.getElementById('result').innerHTML = await res.text();
    }

    // fitler by cat
    document.getElementById('catid').addEventListener('change', loadItems);
    // filter by search
    document.getElementById('search').addEventListener('input', loadItems);
</script>