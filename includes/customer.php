<?php
function cartView(int $id): void
{
    heading('Shopping cart');
    $rows = cartRows($id);
    if (!$rows) {
        emptyState('Your cart is empty', 'Find something you adore and add it to your cart.');
        return;
    }
    ?><div class="split" data-cart>
<section class="glass panel">
<label class="checkbox-line"><input type="checkbox" data-toggle-all> Select all available items</label>
<?php foreach ($rows as $row):
        $eligible = $row['active'] && $row['category_active'] && $row['quantity'] <= $row['stock']; ?>
<article class="cart-row" data-cart-row data-unit="<?= cents($row['price']) ?>">
<label><input type="checkbox" name="items[]" value="<?= e($row['id']) ?>" form="checkout-select" aria-label="Select <?= e($row['name']) ?>" <?= $eligible ? 'checked' : 'disabled' ?>></label>
<img src="<?= e(imageUrl($row['image'])) ?>" alt="" loading="lazy" width="74" height="74">
<div><strong><?php if ($row['active'] && $row['category_active']): ?><a href="<?= e(url('product',['id'=>$row['id']])) ?>"><?= e($row['name']) ?></a><?php else: ?><?= e($row['name']) ?><?php endif; ?></strong>
<p class="muted"><?= money($row['price']) ?> each</p><?php if (!$eligible): ?><p class="error">Unavailable in this quantity</p><?php endif; ?></div>
<div class="cart-controls">
<?php if ($row['active'] && $row['category_active'] && $row['stock'] > 0): ?>
<form method="post" action="<?= e(url('cart-action')) ?>" data-fetch data-cart-update><?= csrf() ?>
<input type="hidden" name="product" value="<?= e($row['id']) ?>">
<input type="number" name="quantity" aria-label="Quantity for <?= e($row['name']) ?>" min="1" max="<?= e($row['stock']) ?>" value="<?= e($row['quantity']) ?>" required>
<button class="button small" name="action" value="update">Update</button></form>
<?php endif; ?>
<strong data-subtotal data-quantity="<?= e($row['quantity']) ?>"><?= money(decimal(cents($row['price'])*(int)$row['quantity'])) ?></strong>
<form method="post" action="<?= e(url('cart-action')) ?>" data-fetch data-cart-remove data-confirm="Remove this product from your cart?"><?= csrf() ?>
<input type="hidden" name="product" value="<?= e($row['id']) ?>"><button class="quiet" name="action" value="remove" aria-label="Remove <?= e($row['name']) ?>"><?= icon('trash-2') ?></button></form></div>
</article><?php endforeach; ?></section>
<?php
    $eligibleRows = array_filter($rows, fn($row) => $row['active'] && $row['category_active'] && $row['quantity'] <= $row['stock']);
    ?>
<aside class="glass panel summary"><h2>Cart summary</h2><p><span data-selected-count><?= array_sum(array_column($eligibleRows,'quantity')) ?></span> selected units</p>
<p class="total">Total <strong data-selected-total><?= money(decimal(cartTotal($eligibleRows))) ?></strong></p>
<form id="checkout-select" method="post" action="<?= e(url('checkout-select')) ?>"><?= csrf() ?><button class="button primary full" <?= $eligibleRows ? '' : 'disabled' ?>>Go to checkout <?= icon('arrow-right') ?></button></form></aside></div><?php
}

function checkoutView(int $id): void
{
    $selected = $_SESSION['checkout'] ?? null;
    if (!$selected) {
        emptyState('Choose items to check out', 'Select products from your shopping cart.', 'cart', 'Back to cart');
        return;
    }
    $rows = cartRows($id,$selected['items']);
    $_SESSION['checkout']['snapshot'] = checkoutSnapshot($rows);
    $eligible = count($rows) === count($selected['items']);
    foreach ($rows as $row) {
        $eligible = $eligible && $row['active'] && $row['category_active'] && $row['quantity'] <= $row['stock'];
    }
    $profile = query('SELECT name,email,phone FROM users WHERE id=?', [$id])->fetch();
    heading('Checkout', 'Simulated cash on delivery. No actual payment will be processed.');
    ?><form method="post" action="<?= e(url('checkout')) ?>" class="split" data-busy><?= csrf() ?>
<input type="hidden" name="checkout_token" value="<?= e($selected['token']) ?>">
<section class="glass panel"><h2>Delivery information</h2>
<?php fieldView('recipient','Recipient name',input($_POST,'recipient',$profile['name']),'text',['maxlength'=>100,'autocomplete'=>'name','required'=>'required']);
    fieldView('email','Email',input($_POST,'email',$profile['email']),'email',['maxlength'=>254,'autocomplete'=>'email','required'=>'required']);
    fieldView('phone','Phone',input($_POST,'phone',$profile['phone']),'tel',['maxlength'=>32,'autocomplete'=>'tel','required'=>'required']); ?>
<label class="field">Delivery address<textarea name="address" rows="3" maxlength="500" autocomplete="street-address" required><?= e(input($_POST,'address')) ?></textarea></label></section>
<aside class="glass panel summary"><h2>Order summary</h2><?php orderLines($rows,'name','price'); ?>
<p class="total">Total <strong><?= money(decimal(cartTotal($rows))) ?></strong></p><p><?= icon('banknote') ?> Cash on delivery · Simulation</p>
<?php if (!$eligible): ?><p class="error">Your selection changed. Review your <a href="<?= e(url('cart')) ?>">cart</a>.</p><?php endif; ?>
<button class="button primary full" <?= $eligible ? '' : 'disabled' ?>>Place order</button></aside></form><?php
}

function orderLines(array $rows, string $name, string $price): void
{
    ?><ul class="order-lines"><?php foreach ($rows as $row): ?><li><span><?= e($row[$name]) ?> × <?= e($row['quantity']) ?></span><strong><?= money(decimal(cents($row[$price])*(int)$row['quantity'])) ?></strong></li><?php endforeach; ?></ul><?php
}

function ordersView(?int $owner): void
{
    $admin = $owner === null;
    $route = $admin ? 'admin-orders' : 'orders';
    $status = input($_GET,'status');
    $search = mb_substr(trim(input($_GET,'q')),0,100);
    $customer = $admin ? (int)input($_GET,'customer') : 0;
    $from = 'FROM orders o JOIN users u ON u.id=o.user_id WHERE 1=1';
    $args = [];
    if ($owner !== null || $customer > 0) {
        $from .= ' AND o.user_id=?';
        $args[] = $owner ?? $customer;
    }
    if (in_array($status,STATUSES,true)) {
        $from .= ' AND o.status=?';
        $args[] = $status;
    }
    if ($admin && $search !== '') {
        $from .= ' AND (o.reference LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
        $args = array_merge($args,array_fill(0,3,'%'.$search.'%'));
    }
    [$rows,$page,$pages] = paginated($from,$args,'o.reference,o.status,o.total,o.created_at,u.name','o.id DESC');
    heading($admin ? 'Orders' : 'My orders');
    ?><form class="filters glass"><input type="hidden" name="page" value="<?= $route ?>">
<?php if ($customer): ?><input type="hidden" name="customer" value="<?= $customer ?>"><?php endif; ?>
<?php if ($admin): ?><label>Search<input name="q" maxlength="100" placeholder="Order reference or customer" value="<?= e($search) ?>"></label><?php endif; ?>
<label>Status<select name="status"><option value="">All statuses</option><?php foreach (STATUSES as $value): ?><option <?= $status === $value ? 'selected' : '' ?>><?= e($value) ?></option><?php endforeach; ?></select></label>
<button class="button primary">Apply filters</button></form><?php
    if (!$rows) {
        emptyState('No orders found','Orders matching this view will appear here.',$admin ? 'admin-orders' : 'catalog',$admin ? 'View all orders' : 'Shop all');
        return;
    }
    ?><div class="glass panel table-responsive"><table><thead><tr><th>Reference</th><?php if ($admin): ?><th>Customer</th><?php endif; ?><th>Date</th><th>Status</th><th>Total</th><th>Details</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><?= e($row['reference']) ?></td><?php if ($admin): ?><td><?= e($row['name']) ?></td><?php endif; ?><td><?= e($row['created_at']) ?></td><td><?= badge($row['status']) ?></td><td><?= money($row['total']) ?></td><td><a class="detail-link" href="<?= e(url($admin?'admin-order':'order',['ref'=>$row['reference']])) ?>">View order</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php pagination($route,$page,$pages);
}

function orderView(array $order, bool $admin): void
{
    $items = query('SELECT product_name,unit_price,quantity FROM order_items WHERE order_id=? ORDER BY product_id', [$order['id']])->fetchAll();
    $next = match ($order['status']) {
        'Pending' => $admin ? ['Processing','Cancelled'] : ['Cancelled'],
        'Processing' => $admin ? ['Completed','Cancelled'] : [],
        default => [],
    };
    ?><nav class="breadcrumb-line"><a href="<?= e(url($admin?'admin-orders':'orders')) ?>">Orders</a> / <?= e($order['reference']) ?></nav><?php
    heading('Order ' . $order['reference']);
    ?><div class="split"><section class="glass panel"><h2>Order items</h2><?php orderLines($items,'product_name','unit_price'); ?>
<p class="total">Total <strong><?= money($order['total']) ?></strong></p><p>Cash on delivery · Simulation</p></section>
<aside class="glass panel summary"><h2>Order status</h2><p><?= badge($order['status']) ?> <span class="muted"><?= e($order['created_at']) ?></span></p><h3>Delivery information</h3>
<address><?= e($order['recipient']) ?><br><?= e($order['email']) ?><br><?= e($order['phone']) ?><br><?= nl2br(e($order['address'])) ?></address>
<?php foreach ($next as $status): ?><form method="post" action="<?= e(url($admin?'admin-order':'order',['ref'=>$order['reference']])) ?>" data-confirm="<?= e($status === 'Cancelled' ? 'Cancel this order and restore its inventory?' : 'Update this order to ' . $status . '?') ?>"><?= csrf() ?>
<button class="button <?= $status === 'Cancelled' ? 'danger' : 'primary' ?>" name="status" value="<?= e($status) ?>"><?= match($status) {'Cancelled'=>'Cancel order','Processing'=>'Start processing',default=>'Mark completed'} ?></button></form><?php endforeach; ?>
</aside></div><?php
}

function profileView(int $id): void
{
    $user = query('SELECT name,email,phone,created_at FROM users WHERE id=?', [$id])->fetch();
    heading('My account');
    ?><div class="split"><section class="glass panel"><h2>Personal information</h2><form method="post" action="<?= e(url('profile')) ?>"><?= csrf() ?>
<?php fieldView('name','Full name',$user['name'],'text',['maxlength'=>100,'required'=>'required']); fieldView('email','Email',$user['email'],'email',['maxlength'=>254,'required'=>'required']);
    fieldView('phone','Phone',$user['phone'],'tel',['maxlength'=>32]); ?>
<button class="button primary" name="action" value="account">Save profile</button></form></section>
<section class="glass panel"><h2>Change password</h2><form method="post" action="<?= e(url('profile')) ?>"><?= csrf() ?>
<?php fieldView('current','Current password','','password',['autocomplete'=>'current-password','required'=>'required']); fieldView('password','New password','','password',['autocomplete'=>'new-password','required'=>'required']); fieldView('confirm','Confirm new password','','password',['autocomplete'=>'new-password','required'=>'required']); ?>
<button class="button primary" name="action" value="password">Update password</button></form></section></div><?php
}
