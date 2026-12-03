<?php
declare(strict_types=1);

// handles db conn
final class Tools {
    // connect php to mysql
    public static function connect(
        string  $host = 'localhost',
        string  $user = 'root',
        string  $pass = '',
        string  $dbname = 'online_store_exam',
        int     $port = 3306
    ): PDO {
        // conn string
        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        // return db conn
        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    // register new user
    public static function register(string $name, string $pass): bool {
        $name = trim($name);
        $pass = trim($pass);

        // check if empty field
        if ($name === '' || $pass === '') {
            echo "<h3 style='color:red;'>Fill all required fields!</h3>";
            return false;
        }

        // check length
        if (strlen($name) < 3 || strlen($name) > 30 || strlen($pass) < 3 || strlen($pass) > 30) {
            echo "<h3 style='color:red;'>Length must be between 3 and 30!</h3>";
            return false;
        }

        // save new users
        try {
            return (new Customer($name, $pass))->intoDB();
        } catch (PDOException $e) {
            // check if duplicate user name
            if (($e->errorInfo[1] ?? 0) === 1062) {
                echo "<h3 style='color:red;'>Name already taken!</h3>";
                return false;
            }

            throw $e;
        }
    }
}

class Customer {
    // customer infor
    public function __construct(
        public string $name,
        public string $pass,
        public string $role = 'user',
        public int $id = 0
    ) {}

    // save + add to db
    public function intoDB(): bool {
        $ps = Tools::connect()->prepare(
            'INSERT INTO users (name, password, role)
            VALUES (?, ?, ?)'
        );

        $ps->execute([
            $this->name,
            password_hash($this->pass, PASSWORD_DEFAULT),
            $this->role
        ]);
        return true;
    }

    // check customer login info
    public static function login(string $name, string $pass): bool {
        $ps = Tools::connect()->prepare(
            'SELECT * FROM users WHERE name = ?'
        );

        $ps->execute([$name]);
        $row = $ps->fetch();

        // check customer and pass
        if ($row === false || !password_verify($pass, $row['password'])) {
            return false;
        }

        // save customer info to session
        $_SESSION['reg'] = $row['name'];
        $_SESSION['role'] = $row['role'];

        return true;
    }
}

class Item {
    // product info
    public function __construct(
        public string $name,
        public int $category_id,
        public string $description,
        public string $image,
        public float $pricein,
        public float $pricesale,
        public int $stock =0,
        public int $id = 0
    ) {}

    // return list all product by category & search
    public static function getItems(int $category_id = 0, string $search = ''): array {
        $pdo = Tools::connect();

        // list all products
        if ($category_id === 0 && $search === '') {
            $ps = $pdo->prepare('SELECT * FROM products');
            $ps->execute();
        

        // filter by cat + search
        } elseif ($category_id > 0 && $search !== '') {
            $ps = $pdo->prepare(
                'SELECT * FROM products WHERE category_id = ? AND name LIKE ?'
            );
            $ps->execute([$category_id, '%' . $search . '%']);

        // filter by cat only
        } elseif ($category_id > 0) {
            $ps = $pdo->prepare(
                'SELECT * FROM products WHERE category_id = ?'
            );
            $ps->execute([$category_id]);
        
        // filter by search only    
        } else {
            $ps = $pdo->prepare(
                'SELECT * FROM products WHERE name LIKE ?'
            );
            $ps->execute(['%' . $search . '%']);
        }

        $items = [];
        while ($row = $ps->fetch()) {
            $items[] = new Item(
                $row['name'],
                (int)$row['category_id'],
                $row['description'],
                $row['image'],
                (float)$row['pricein'],
                (float)$row['pricesale'],
                (int)$row['stock'],
                (int)$row['id']
            );
        }
        return $items;
    }

    // get product by id
    public static function fromDb(int $id): ?Item {
        $ps = Tools::connect()->prepare(
            'SELECT * FROM products WHERE id = ?'
        );

        $ps->execute([$id]);
        $row = $ps->fetch();

        // check if product exists
        if ($row === false) {
            return null;
        }

        return new Item(
            $row['name'],
            (int)$row['category_id'],
            $row['description'] ?? '',
            $row['image'],
            (float)$row['pricein'],
            (float)$row['pricesale'],
            (int)$row['stock'],
            (int)$row['id']
        );
    }

    // save new product to db
    public function intoDB(): bool {
        $ps = Tools::connect()->prepare(
            'INSERT INTO products
            (name, category_id, description, image, pricein, pricesale, stock)
            VALUE (?, ?, ?, ?, ?, ?, ?)'
        );

        $ps->execute([
            $this->name,
            $this->category_id,
            $this->description,
            $this->image,
            $this->pricein,
            $this->pricesale,
            $this->stock
        ]);

        return true;
    }

    // display product card
    public function draw(): void {
        $name = htmlspecialchars($this->name);
        $description = htmlspecialchars($this->description);
        $image = htmlspecialchars($this->image);

        // layout of each product card
        echo <<<HTML
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">

                <img src="{$image}"
                    class="card-img-top"
                    alt="{$name}"
                    style="height: 220px; object-fit: contain; padding: 10px;">

                <div class="card-body d-flex flex-column">

                    <h5 class="card-title text-primary">
                        {$name}
                    </h5>

                    <p class="card-text">{$description}</p>

                    <h5 class="mt-auto mb-2">
                        \${$this->pricesale}
                    </h5>

                    <small class="text-muted mb-3">
                        Stock: {$this->stock}
                    </small>

                    <button class="btn btn-primary" onclick="addToCart({$this->id})">Add To Cart
                    </button>

                </div>
            </div>
        </div>
        HTML;
    }

    // display product to cart
    public function drawForCart(int $quantity): void {
        $name = htmlspecialchars($this->name);
        $image = htmlspecialchars($this->image);

        //cart product rows
        echo <<<HTML
        <tr>
            <td>
                <img src="{$image}" alt="{$name}"
                    style="width: 70px; height: 70px; object-fit: contain;">
            </td>
            <td>{$name}</td>
            <td>\${$this->pricesale}</td>
            <td>
                <input type="number" name="quantity[{$this->id}]" value="{$quantity}" min="1"
                class="form-control" style="width: 80px;">
            </td>
            <td>
                <button class="btn btn-outline-danger btn-sm"
                        onclick="eraseCookie(uname + '_{$this->id}')">
                    Remove
                </button>
            </td>
        </tr>
        HTML;
    }
}