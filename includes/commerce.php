<?php
const PRODUCT_FIELDS = 'p.id,p.name,p.description,p.price,p.stock,p.image,p.category_id,p.active,p.featured,p.created_at,p.updated_at,c.name AS category';
const PRODUCT_FROM = 'FROM products p JOIN categories c ON c.id=p.category_id';
const AVAILABLE = 'p.active=1 AND c.active=1';

function cartCount(int $id): int
{
    return (int)query('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE user_id=?', [$id])->fetchColumn();
}

function mutateCart(int $id, string $action): void
{
    $product = integer($_POST['product'] ?? null, 'Product', 1, 4294967295);
    transaction(function () use ($id, $product, $action) {
        query('SELECT id FROM users WHERE id=? FOR UPDATE', [$id]);
        if ($action === 'remove') {
            query('DELETE FROM cart_items WHERE user_id=? AND product_id=?', [$id,$product]);
            return;
        }
        $quantity = integer($_POST['quantity'] ?? null, 'Quantity');
        $stock = query('SELECT p.stock ' . PRODUCT_FROM . ' WHERE p.id=? AND ' . AVAILABLE . ' FOR UPDATE', [$product])->fetchColumn();
        $current = query('SELECT quantity FROM cart_items WHERE user_id=? AND product_id=?', [$id,$product])->fetchColumn();
        if ($action === 'update' && $current === false) {
            throw new InputError('This item is no longer in your cart.');
        }
        if ($action === 'add' || $action === 'buy') {
            $quantity += (int)$current;
        }
        if ($stock === false || $quantity > (int)$stock) {
            throw new InputError('Quantity exceeds available stock.');
        }
        query('INSERT INTO cart_items (user_id,product_id,quantity) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)', [$id,$product,$quantity]);
    });
}

function cartRows(int $id, array $selected = [], bool $lock = false): array
{
    $args = [$id];
    $where = '';
    if ($selected) {
        $where = ' AND ci.product_id IN (' . implode(',', array_fill(0, count($selected), '?')) . ')';
        $args = array_merge($args, $selected);
    }
    return query('SELECT ' . PRODUCT_FIELDS . ',ci.quantity,c.active AS category_active '
        . PRODUCT_FROM . ' JOIN cart_items ci ON ci.product_id=p.id WHERE ci.user_id=?'
        . $where . ' ORDER BY p.id' . ($lock ? ' FOR UPDATE' : ''), $args)->fetchAll();
}

function selectedIds(mixed $values): array
{
    if (!is_array($values) || !$values || count($values) > 500) {
        throw new InputError('Select between 1 and 500 cart items.');
    }
    return array_values(array_unique(array_map(
        fn($value) => integer($value, 'Product', 1, 4294967295), $values
    )));
}

function cartTotal(array $items): int
{
    return array_sum(array_map(fn($item) => cents($item['price']) * (int)$item['quantity'], $items));
}

function checkoutSnapshot(array $items): array
{
    return array_map(
        fn($item) => [(int)$item['id'], (int)$item['quantity'], cents($item['price'])],
        $items
    );
}

function checkout(int $id): string
{
    $key = input($_POST, 'checkout_token');
    return transaction(function () use ($id, $key) {
        query('SELECT id FROM users WHERE id=? FOR UPDATE', [$id]);
        $existing = query('SELECT reference FROM orders WHERE user_id=? AND checkout_token=?', [$id,$key])->fetchColumn();
        if ($existing) {
            return $existing;
        }
        $selection = $_SESSION['checkout'] ?? [];
        if (!$selection || !hash_equals($selection['token'], $key)) {
            throw new InputError('Checkout expired. Select your items again from the cart.');
        }
        $recipient = field('recipient', 'Recipient name', 100);
        $email = emailField();
        $phone = field('phone', 'Phone', 32);
        if (!preg_match('/^[+0-9() .-]{7,32}$/D', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7) {
            throw new InputError('Enter a valid delivery phone number.');
        }
        $address = field('address', 'Delivery address', 500);
        $rows = cartRows($id, $selection['items'], true);
        if (count($rows) !== count($selection['items'])) {
            throw new InputError('Your cart changed. Review your selected items.');
        }
        if (checkoutSnapshot($rows) !== ($selection['snapshot'] ?? [])) {
            throw new InputError('Prices or quantities changed. Review the updated order summary before placing the order.');
        }
        foreach ($rows as $row) {
            if (!$row['active'] || !$row['category_active'] || $row['quantity'] > $row['stock']) {
                throw new InputError($row['name'] . ' is unavailable in the requested quantity.');
            }
        }
        $reference = 'AD-' . strtoupper(bin2hex(random_bytes(8)));
        query('INSERT INTO orders (user_id,reference,checkout_token,recipient,email,phone,address,total) VALUES (?,?,?,?,?,?,?,?)',
            [$id,$reference,$key,$recipient,$email,$phone,$address,decimal(cartTotal($rows))]);
        $order = db()->lastInsertId();
        foreach ($rows as $row) {
            query('INSERT INTO order_items (order_id,product_id,product_name,unit_price,quantity) VALUES (?,?,?,?,?)',
                [$order,$row['id'],$row['name'],$row['price'],$row['quantity']]);
            if (!query('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?',
                [$row['quantity'],$row['id'],$row['quantity']])->rowCount()) {
                throw new InputError('Stock changed. Review your cart and try again.');
            }
            query('DELETE FROM cart_items WHERE user_id=? AND product_id=?', [$id,$row['id']]);
        }
        return $reference;
    });
}

function setOrderStatus(string $reference, string $next, ?int $owner): void
{
    transaction(function () use ($reference, $next, $owner) {
        $where = $owner !== null ? ' AND user_id=?' : '';
        $args = $owner !== null ? [$reference,$owner] : [$reference];
        $order = query('SELECT id,status FROM orders WHERE reference=?' . $where . ' FOR UPDATE', $args)->fetch();
        $allowed = $owner !== null ? ['Pending' => ['Cancelled']] :
            ['Pending' => ['Processing','Cancelled'], 'Processing' => ['Completed','Cancelled']];
        if (!$order || !in_array($next, $allowed[$order['status']] ?? [], true)) {
            throw new InputError('This order cannot make that status change.');
        }
        if ($next === 'Cancelled') {
            $items = query('SELECT product_id,quantity FROM order_items WHERE order_id=? ORDER BY product_id', [$order['id']])->fetchAll();
            foreach ($items as $item) {
                query('UPDATE products SET stock=stock+? WHERE id=?', [$item['quantity'],$item['product_id']]);
            }
        }
        query('UPDATE orders SET status=? WHERE id=?', [$next,$order['id']]);
    });
}
