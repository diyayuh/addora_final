<?php
const SAMPLE_IMAGES = ['headphones','mug','backpack','shoes','notebook','bottle','lead','coffee','balm'];
function icon(string $name): string
{
    return '<i data-lucide="' . e($name) . '" aria-hidden="true"></i>';
}
function imageUrl(string $image): string
{
    if (in_array($image,SAMPLE_IMAGES,true)) {
        return 'assets/images/' . $image . '.webp';
    }
    return preg_match('/^[a-f0-9]{32}\.webp$/D',$image) ? 'uploads/products/'.$image : 'assets/icons/logo.svg';
}
function stockLabel(int $stock): string
{
    return $stock === 0 ? 'Out of stock' : ($stock <= LOW_STOCK ? "$stock left" : 'In stock');
}
function badge(string $value): string
{
    return '<span class="tag ' . e(strtolower(str_replace(' ','-',$value))) . '">' . e($value) . '</span>';
}
function headerView(string $title, string $page, bool $admin = false): void
{
    $user = me();
    $count = ($user['role']??'') === 'customer' ? cartCount($user['id']) : 0;
    $flash = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Addora</title><link rel="icon" href="assets/icons/logo.svg" type="image/svg+xml">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&amp;display=swap">
<link rel="stylesheet" href="assets/css/app.css">
<script defer src="https://cdn.jsdelivr.net/npm/lucide@0.468.0/dist/umd/lucide.min.js"></script>
<script defer src="assets/js/app.js"></script></head>
<body class="<?= in_array($page,['login','register'],true)?'auth-background':'' ?> <?= $admin?'admin-body':'' ?>">
<a class="skip" href="#main">Skip to content</a><header class="top glass">
<a class="wordmark" href="<?= e(url($admin?'admin':'home')) ?>"><img src="assets/icons/logo.svg" alt="" width="38" height="38">addora<span>.</span></a>
<?php if (!$admin): ?><form class="nav-search" action="index.php" role="search"><input type="hidden" name="page" value="catalog">
<?= icon('search') ?><input aria-label="Search products" name="q" maxlength="100" placeholder="Search for something you adore…" value="<?= e(input($_GET,'q')) ?>"></form><?php endif; ?>
<nav class="top-actions" aria-label="Account">
<?php if (!$admin && ($user['role']??'') !== 'admin'): ?><a href="<?= e(url('cart')) ?>" class="cart-link" aria-label="Shopping cart"><?= icon('shopping-bag') ?><span data-cart-count><?= $count ?></span></a><?php endif; ?>
<?php if ($user): ?><a class="account-link" aria-label="Account" href="<?= e(url($user['role']==='admin'?'admin':'profile')) ?>"><?= icon('circle-user-round') ?><span><?= e($user['name']) ?></span></a>
<form method="post" action="<?= e(url('logout')) ?>"><?= csrf() ?><button class="quiet" aria-label="Sign out" title="Sign out"><?= icon('log-out') ?></button></form>
<?php else: ?><a class="login-link" href="<?= e(url('login')) ?>">Sign in</a><a class="button primary small" href="<?= e(url('register')) ?>">Join Addora</a><?php endif; ?></nav></header>
<?php if ($admin): ?><div class="admin-layout"><aside class="sidebar glass"><details open><summary><?= icon('menu') ?> Management</summary><nav aria-label="Administration">
<?php foreach (['admin'=>['layout-dashboard','Overview'],'admin-products'=>['package','Products'],'admin-categories'=>['shapes','Categories'],'admin-inventory'=>['boxes','Inventory'],'admin-orders'=>['receipt-text','Orders'],'admin-customers'=>['users','Customers']] as $route=>[$symbol,$label]): ?>
<a class="<?= $route===$page?'current':'' ?>" href="<?= e(url($route)) ?>"><?= icon($symbol) ?><?= e($label) ?></a><?php endforeach; ?>
<a href="<?= e(url()) ?>"><?= icon('store') ?> Storefront</a></nav></details></aside><?php endif; ?>
<main id="main" tabindex="-1" class="<?= $admin?'admin-main':'wrap' ?>">
<div id="toast" class="notice glass" role="status" <?= $flash===''?'hidden':'' ?>><?= e($flash) ?></div><?php
}
function footerView(bool $admin = false): void
{
    $adminAccount = (me()['role']??'') === 'admin';
    ?></main><?php if ($admin): ?></div><?php else: ?>
<footer class="wrap footer"><div><a class="wordmark" href="<?= e(url()) ?>"><img src="assets/icons/logo.svg" alt="" width="34" height="34">addora<span>.</span></a><p>Add What You Adore.</p></div>
<nav aria-label="Footer"><a href="<?= e(url('catalog')) ?>">Shop all</a><?php if ($adminAccount): ?><a href="<?= e(url('admin')) ?>">Administration</a><?php else: ?><a href="<?= e(url('orders')) ?>">My orders</a><a href="<?= e(url('profile')) ?>">My account</a><?php endif; ?></nav><small>© <?= date('Y') ?> Addora</small></footer>
<nav class="bottom-nav glass" aria-label="Mobile navigation">
<?php $links = ['home'=>['house','Home'],'catalog'=>['search','Shop']];
    $links += $adminAccount ? ['admin'=>['layout-dashboard','Admin']] : ['cart'=>['shopping-bag','Cart'],'orders'=>['receipt-text','Orders'],'profile'=>['circle-user-round','Account']];
    foreach ($links as $route=>[$symbol,$label]): ?><a href="<?= e(url($route)) ?>"><?= icon($symbol) ?><span><?= e($label) ?></span></a><?php endforeach; ?></nav>
<?php endif; ?><dialog id="confirm-dialog" class="glass panel"><form method="dialog"><h2>Confirm action</h2><p data-confirm-message></p><div class="actions"><button value="cancel" class="button">Go back</button><button value="confirm" class="button primary">Confirm</button></div></form></dialog></body></html><?php
}
function heading(string $title, string $description = ''): void
{
    ?><div class="page-heading"><h1><?= e($title) ?></h1><?php if ($description !== ''): ?><p><?= e($description) ?></p><?php endif; ?></div><?php
}
function emptyState(string $title, string $message, string $page = 'catalog', string $action = 'Browse products'): void
{
    ?><section class="glass panel empty"><?= icon('package-open') ?><h2><?= e($title) ?></h2><p><?= e($message) ?></p><a class="button primary" href="<?= e(url($page)) ?>"><?= e($action) ?></a></section><?php
}
function pagination(string $page, int $current, int $pages): void
{
    if ($pages < 2) return;
    $params = array_filter($_GET,'is_string');
    unset($params['page'],$params['p']);
    ?><nav class="pagination-line" aria-label="Pagination">
<?php if ($current>1): ?><a class="button" rel="prev" href="<?= e(url($page,['p'=>$current-1]+$params)) ?>">Previous</a><?php endif; ?>
<span>Page <?= $current ?> of <?= $pages ?></span>
<?php if ($current<$pages): ?><a class="button" rel="next" href="<?= e(url($page,['p'=>$current+1]+$params)) ?>">Next</a><?php endif; ?></nav><?php
}
function fieldView(string $name, string $label, string $value = '', string $type = 'text', array $attributes = []): void
{
    ?><div class="field"><label for="field-<?= e($name) ?>"><?= e($label) ?></label><span class="input-shell">
<input id="field-<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($type==='password'?'':$value) ?>"
<?php foreach ($attributes as $key=>$attribute): ?> <?= e($key) ?>="<?= e($attribute) ?>"<?php endforeach; ?>>
<?php if ($type==='password'): ?><button type="button" class="quiet password-toggle" aria-label="Show <?= e(strtolower($label)) ?>" aria-pressed="false"><?= icon('eye') ?></button><?php endif; ?></span></div><?php
}
function productGrid(array $products): void
{
    ?><div class="product-grid"><?php foreach ($products as $product): ?><article class="product-card glass">
<a class="product-picture" href="<?= e(url('product',['id'=>$product['id']])) ?>" aria-label="<?= e($product['name']) ?>"><img src="<?= e(imageUrl($product['image'])) ?>" loading="lazy" alt="" width="640" height="480"></a>
<div class="product-content"><div class="product-meta"><span><?= e($product['category']) ?></span><?= badge(stockLabel((int)$product['stock'])) ?></div>
<h3><a href="<?= e(url('product',['id'=>$product['id']])) ?>"><?= e($product['name']) ?></a></h3><strong class="price"><?= money($product['price']) ?></strong>
<div class="card-actions"><a class="detail-link" href="<?= e(url('product',['id'=>$product['id']])) ?>">View details <?= icon('arrow-up-right') ?></a>
<?php if ($product['stock']>0 && (me()['role']??'')!=='admin'): ?><form method="post" action="<?= e(url('cart-action')) ?>" data-fetch><?= csrf() ?>
<input type="hidden" name="product" value="<?= e($product['id']) ?>"><input type="hidden" name="quantity" value="1">
<button class="button primary small" name="action" value="add" aria-label="Add <?= e($product['name']) ?> to cart"><?= icon('plus') ?> Add to cart</button></form><?php endif; ?></div></div></article><?php endforeach; ?></div><?php
}
