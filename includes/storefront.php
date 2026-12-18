<?php
function homeView(): void
{
    $categories = query('SELECT id,name FROM categories WHERE active=1 ORDER BY id')->fetchAll();
    $featured = query('SELECT ' . PRODUCT_FIELDS . ' ' . PRODUCT_FROM . ' WHERE ' . AVAILABLE . ' AND p.featured=1 ORDER BY p.id LIMIT 4')->fetchAll();
    $new = query('SELECT ' . PRODUCT_FIELDS . ' ' . PRODUCT_FROM . ' WHERE ' . AVAILABLE . ' ORDER BY p.created_at DESC,p.id DESC LIMIT 4')->fetchAll();
    $recommended = query('SELECT ' . PRODUCT_FIELDS . ' ' . PRODUCT_FROM . ' WHERE ' . AVAILABLE . ' AND p.stock>0 ORDER BY p.stock DESC,p.id LIMIT 4')->fetchAll();
    ?>
<section class="hero">
<div class="hero-copy"><p class="eyebrow">THE ADDORA STORE</p><h1>Add what<br>you <em>adore.</em></h1><p>Little upgrades for the way you live, work, and unwind.</p><a class="button primary" href="<?= e(url('catalog')) ?>">Explore the shop <?= icon('arrow-right') ?></a></div>
<div class="hero-image"><img src="<?= e(imageUrl('headphones')) ?>" alt="Over-ear headphones" width="1000" height="750" fetchpriority="high"></div>
</section>
<section class="section"><div class="section-head"><h2>Shop by category</h2><a class="detail-link" href="<?= e(url('catalog')) ?>">View all <?= icon('arrow-right') ?></a></div>
<nav aria-label="Product categories" class="category-list"><?php foreach ($categories as $category): ?><a class="glass" href="<?= e(url('catalog',['category'=>$category['id']])) ?>"><?= e($category['name']) ?></a><?php endforeach; ?></nav></section>
<?php foreach (['Featured picks'=>$featured, 'New arrivals'=>$new, 'Recommended'=>$recommended] as $title => $rows): ?>
<?php if ($rows): ?><section class="section"><div class="section-head"><h2><?= e($title) ?></h2></div><?php productGrid($rows); ?></section><?php endif; ?>
<?php endforeach;
    if (!$new) {
        emptyState('The shop is empty', 'Check back for new products.', 'home', 'Back to home');
    }
}

function catalogView(): void
{
    $search = mb_substr(trim(input($_GET,'q')), 0, 100);
    $category = (int)input($_GET,'category');
    $sorts = ['new'=>'p.created_at DESC,p.id DESC','low'=>'p.price,p.id','high'=>'p.price DESC,p.id','name'=>'p.name,p.id'];
    $sort = input($_GET,'sort','new');
    $from = PRODUCT_FROM . ' WHERE ' . AVAILABLE;
    $args = [];
    if ($search !== '') {
        $from .= ' AND p.name LIKE ?';
        $args[] = '%' . $search . '%';
    }
    if ($category > 0) {
        $from .= ' AND p.category_id=?';
        $args[] = $category;
    }
    [$rows,$page,$pages] = paginated($from,$args,PRODUCT_FIELDS,$sorts[$sort] ?? $sorts['new']);
    heading('Shop all', 'Find something worth adding to your day.');
    ?><form class="glass filters" action="index.php"><input type="hidden" name="page" value="catalog">
<label>Search<input name="q" value="<?= e($search) ?>" maxlength="100" placeholder="Product name"></label>
<label>Category<select name="category"><option value="">All categories</option>
<?php foreach (query('SELECT id,name FROM categories WHERE active=1 ORDER BY name')->fetchAll() as $row): ?><option value="<?= e($row['id']) ?>" <?= $category === (int)$row['id'] ? 'selected' : '' ?>><?= e($row['name']) ?></option><?php endforeach; ?></select></label>
<label>Sort by<select name="sort"><?php foreach (['new'=>'Newest','low'=>'Price ascending','high'=>'Price descending','name'=>'Product name'] as $value=>$label): ?><option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
<button class="button primary">Apply filters</button></form><?php
    if ($rows) {
        productGrid($rows);
        pagination('catalog',$page,$pages);
    } else {
        emptyState('No matching products', 'Try a different search or clear your filters.', 'catalog', 'Clear filters');
    }
}

function productView(array $product): void
{
    $related = query('SELECT ' . PRODUCT_FIELDS . ' ' . PRODUCT_FROM . ' WHERE ' . AVAILABLE . ' AND p.category_id=? AND p.id<>? ORDER BY p.id DESC LIMIT 4', [$product['category_id'],$product['id']])->fetchAll();
    ?><nav class="breadcrumb-line"><a href="<?= e(url('catalog')) ?>">Shop all</a> / <a href="<?= e(url('catalog',['category'=>$product['category_id']])) ?>"><?= e($product['category']) ?></a></nav>
<section class="glass panel detail"><div class="product-picture"><img src="<?= e(imageUrl($product['image'])) ?>" alt="<?= e($product['name']) ?>" width="960" height="720"></div>
<div><p class="eyebrow"><?= e($product['category']) ?></p><h1><?= e($product['name']) ?></h1><strong class="price large"><?= money($product['price']) ?></strong>
<p><?= e($product['description']) ?></p><p><?= badge(stockLabel((int)$product['stock'])) ?> <span class="muted"><?= e($product['stock']) ?> available</span></p>
<?php if ($product['stock'] && (me()['role'] ?? '') !== 'admin'): ?><form method="post" action="<?= e(url('cart-action')) ?>" data-fetch><?= csrf() ?>
<input type="hidden" name="product" value="<?= e($product['id']) ?>">
<?php fieldView('quantity','Quantity','1','number',['min'=>1,'max'=>$product['stock'],'required'=>'required']); ?>
<div class="actions"><button class="button" name="action" value="add"><?= icon('shopping-bag') ?> Add to cart</button><button class="button primary" name="action" value="buy" data-native>Buy now</button></div></form><?php endif; ?>
</div></section>
<?php if ($related): ?><section class="section"><div class="section-head"><h2>Related products</h2></div><?php productGrid($related); ?></section><?php endif;
}

function authView(string $page, string $error): void
{
    $register = $page === 'register';
    ?><section class="auth-card glass panel"><?= icon($register ? 'user-round-plus' : 'circle-user-round') ?>
<?php heading($register ? 'Create an account' : 'Welcome back', $register ? 'Start adding what you adore.' : 'Sign in to your Addora account.'); ?>
<?php if ($error): ?><p class="error" id="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="<?= e(url($page)) ?>" <?= $error ? 'aria-describedby="form-error"' : '' ?>><?= csrf() ?>
<?php if ($register) fieldView('name','Full name',input($_POST,'name'),'text',['maxlength'=>100,'autocomplete'=>'name','required'=>'required']); ?>
<?php fieldView('email','Email',input($_POST,'email'),'email',['maxlength'=>254,'autocomplete'=>'email','required'=>'required']); ?>
<?php fieldView('password','Password','','password',['autocomplete'=>$register?'new-password':'current-password','required'=>'required']); ?>
<?php if ($register): ?><p class="muted">Use at least 12 characters.</p><?php fieldView('confirm','Confirm password','','password',['autocomplete'=>'new-password','required'=>'required']); endif; ?>
<button class="button primary full"><?= $register ? 'Create account' : 'Sign in' ?></button></form>
<p class="auth-switch"><?= $register ? 'Already have an account?' : 'New to Addora?' ?> <a href="<?= e(url($register ? 'login' : 'register')) ?>"><?= $register ? 'Sign in' : 'Create an account' ?></a></p></section><?php
}
