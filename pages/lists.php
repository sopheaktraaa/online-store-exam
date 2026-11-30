<?php
declare(strict_types=1);

require_once __DIR__ . '/classes.php';

// get selected category + search
$cat = (int)($_POST['cat'] ?? 0);
$search = trim($_POST['search'] ?? '');

// display products
foreach (Item::getItems($cat, $search) as $item) {
    $item->draw();
}
