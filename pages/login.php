<?php
$item = [
    1 => 'Catalog',
    2 => 'My Cart',
    3 => 'Registration',
    4 => 'Admin',
    5 => 'Reports'
];
?>

<ul class="nav nav-pills nav-fill">

    <?php foreach ($item as $n => $title): ?>

        <li class="nav-item">
            <a class="nav-link<?= $page === $n ? ' active' : '' ?>"
            href="index.php?page=<?= $n ?>">
                <?= $title ?>
            </a>
        </li>

    <?php endforeach; ?>

</ul>