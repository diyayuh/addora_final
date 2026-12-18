<?php
function adminDashboard(): void
{
    $inventory = query('SELECT COUNT(*) total, COALESCE(SUM(stock BETWEEN 1 AND 5),0) low,
        COALESCE(SUM(stock=0),0) unavailable,COALESCE(SUM(stock),0) units FROM products WHERE active=1')->fetch();
    $orderData = query("SELECT status,COUNT(*) count,COALESCE(SUM(total),0) value FROM orders GROUP BY status")->fetchAll();
    $statuses = array_fill_keys(STATUSES,0);
    $value = 0;
    foreach ($orderData as $row) {
        $statuses[$row['status']] = (int)$row['count'];
        if ($row['status'] === 'Completed') {
            $value = $row['value'];
        }
    }
    $trend = query('SELECT DATE(created_at) day,COUNT(*) count FROM orders WHERE created_at>=CURRENT_DATE-INTERVAL 6 DAY GROUP BY DATE(created_at)')->fetchAll();
    $byDay = array_column($trend,'count','day');
    $maximum = max(1,...array_values($byDay));
    $today = new DateTimeImmutable((string)query('SELECT CURRENT_DATE')->fetchColumn());
    $recent = query('SELECT reference,recipient,status,total FROM orders ORDER BY id DESC LIMIT 5')->fetchAll();
    $low = query('SELECT id,name,stock FROM products WHERE active=1 AND stock<=? ORDER BY stock,id LIMIT 5',[LOW_STOCK])->fetchAll();
    $metrics = [
        'Products'=>query('SELECT COUNT(*) FROM products')->fetchColumn(),
        'Categories'=>query('SELECT COUNT(*) FROM categories')->fetchColumn(),
        'Customers'=>query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn(),
        'Orders'=>array_sum($statuses), 'Pending orders'=>$statuses['Pending'],
        'Completed orders'=>$statuses['Completed'],'Low-stock products'=>$inventory['low'],
        'Out-of-stock products'=>$inventory['unavailable'],'Completed order value'=>money($value),
    ];
    heading('Store overview','A live snapshot of your catalog, orders, and inventory.');
    ?><div class="metric-grid"><?php foreach ($metrics as $label=>$value): ?><div class="glass panel metric"><span><?= e($label) ?></span><strong><?= e($value) ?></strong></div><?php endforeach; ?></div>
<div class="dashboard-grid section"><section class="glass panel"><h2>Orders in the last 7 days</h2>
<div class="chart"><?php for ($i=6;$i>=0;$i--):
        $day = $today->modify("-$i days");
        $count = (int)($byDay[$day->format('Y-m-d')] ?? 0); ?>
<div class="chart-bar"><span><?= $count ?></span><meter min="0" max="<?= $maximum ?>" value="<?= $count ?>" aria-label="<?= e($day->format('M j')) ?>"></meter><small><?= e($day->format('D')) ?></small></div><?php endfor; ?></div></section>
<section class="glass panel"><h2>Order status distribution</h2><ul class="order-lines"><?php foreach ($statuses as $status=>$count): ?><li><?= badge($status) ?><meter min="0" max="<?= max(1,array_sum($statuses)) ?>" value="<?= $count ?>" aria-label="<?= e($status) ?> share"></meter><strong><?= $count ?></strong></li><?php endforeach; ?></ul></section>
<section class="glass panel"><h2>Recent orders</h2><?php if (!$recent): ?><p class="muted">No orders yet.</p><?php endif; ?><ul class="order-lines"><?php foreach ($recent as $row): ?><li><a href="<?= e(url('admin-order',['ref'=>$row['reference']])) ?>"><?= e($row['reference']) ?></a><?= badge($row['status']) ?><strong><?= money($row['total']) ?></strong></li><?php endforeach; ?></ul></section>
<section class="glass panel"><
h2>Inventory summary</h2><p><?= e($inventory['units']) ?> units across <?= e($inventory['total']) ?> active products</p><h3>Low-stock alerts</h3><?php if (!$low): ?><p class="muted">No low-stock alerts.</p><?php endif; ?><ul class="order-lines"><?php foreach ($low as $row): ?><li><a href="<?= e(url('admin-product',['id'=>$row['id']])) ?>"><?= e($row['name']) ?></a><?= badge(stockLabel((int)$row['stock'])) ?></li><?php endforeach; ?></ul></section></div><?php
}

function uploadedProductImage(): ?string
{
    $file = $_FILES['image'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5*1024*1024 || !is_uploaded_file($file['tmp_name'])) {
        throw new InputError('Product image must be at most 5 MB and uploaded successfully.');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP];
    if (!$info || !in_array($info[2],$types,true) || $info[0]*$info[1] > 12000000) {
        throw new InputError('Use a JPEG, PNG, or WebP image of at most 12 megapixels.');
    }
    if (!function_exists('imagewebp')) {
        throw new InputError('Enable the PHP GD extension with WebP support to upload images.');
    }
    $image = @imagecreatefromstring(file_get_contents($file['tmp_name']));
    if (!$image) {
        throw new InputError('The uploaded image cannot be decoded.');
    }
    $scale = min(1,1200/max($info[0],$info[1]));
    $scaled = imagescale($image,max(1,(int)round($info[0]*$scale)),max(1,(int)round($info[1]*$scale)));
    $name = bin2hex(random_bytes(16)) . '.webp';
    $path = ROOT . '/uploads/products/' . $name;
    if (!$scaled || !imagewebp($scaled,$path,85) || !is_file($path) || filesize($path) === 0) {
        if (is_file($path)) unlink($path);
        throw new InputError('Unable to save the product image.');
    }
    return $name;
}

function saveProduct(int $id): void
{
    $name = field('name','Product name',150);
    $description = field('description','Description',5000);
    $price = field('price','Price',11);
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$price) || cents($price) < 1) {
        throw new InputError('Enter a positive price with up to two decimal places.');
    }
    $stock = integer($_POST['stock'] ?? null,'Stock',0);
    $category = integer($_POST['category'] ?? null,'Category',1,4294967295);
    $status = input($_POST,'active') === '1' ? 1 : 0;
    $featured = input($_POST,'featured') === '1' ? 1 : 0;
    $image = uploadedProductImage();
    try {
        $old = transaction(function () use ($id,$category,$name,$description,$price,$stock,$image,$status,$featured) {
            if (!query('SELECT id FROM categories WHERE id=? FOR UPDATE',[$category])->fetchColumn()) {
                throw new InputError('Choose an existing category.');
            }
            $args = [$category,$name,$description,$price,$stock,$status,$featured];
            if (!$id) {
                query('INSERT INTO products (category_id,name,description,price,stock,active,featured,image) VALUES (?,?,?,?,?,?,?,?)',
                    [...$args,$image ?? '']);
                return '';
            }
            $old = query('SELECT image FROM products WHERE id=? FOR UPDATE',[$id])->fetchColumn();
            if ($old === false) throw new InputError('Product could not be found.');
            query('UPDATE products SET category_id=?,name=?,description=?,price=?,stock=?,active=?,featured=?,image=? WHERE id=?',
                [...$args,$image ?? $old,$id]);
            return $old;
        });
    } catch (Throwable $error) {
        if ($image) unlink(ROOT . '/uploads/products/' . $image);
        throw $error;
    }
    if ($image && preg_match('/^[a-f0-9]{32}\.webp$/D',$old) && is_file(ROOT . '/uploads/products/' . $old)) {
        unlink(ROOT . '/uploads/products/' . $old);
    }
}

function categorySave(int $id): void
{
    try {
        if (input($_POST,'action') === 'delete') {
            query('DELETE FROM categories WHERE id=?',[$id]);
            return;
        }
        $values = [field('name','Category name',100),field('description','Description',500,false),input($_POST,'active') === '1' ? 1 : 0];
        if ($id) {
            query('UPDATE categories SET name=?,description=?,active=? WHERE id=?',[...$values,$id]);
        } else {
            query('INSERT INTO categories (name,description,active) VALUES (?,?,?)',$values);
        }
    } catch (PDOException $error) {
        throw match ((int)($error->errorInfo[1] ?? 0)) {
            1062 => new InputError('Category name is already in use.'),
            1451 => new InputError('Reassign products before deleting this category.'),
            default => $error,
        };
    }
}

function adminProducts(bool $inventory): void
{
    $route = $inventory ? 'admin-inventory' : 'admin-products';
    $q = mb_substr(trim(input($_GET,'q')),0,100);
    $category = (int)input($_GET,'category');
    $stock = input($_GET,'stock');
    $status = input($_GET,'status');
    $grid = !$inventory && input($_GET,'view') === 'grid';
    $from = PRODUCT_FROM . ' WHERE 1=1';
    $args = [];
    if ($q !== '') {
        $from .= ' AND p.name LIKE ?';
        $args[] = '%'.$q.'%';
    }
    if ($category > 0) {
        $from .= ' AND p.category_id=?';
        $args[] = $category;
    }
    $from .= match ($stock) {
        'low' => ' AND p.stock BETWEEN 1 AND '.LOW_STOCK,
        'out' => ' AND p.stock=0',
        'ok' => ' AND p.stock>'.LOW_STOCK,
        default => '',
    };
    if (in_array($status,['active','archived'],true)) {
        $from .= ' AND p.active=?';
        $args[] = $status === 'active' ? 1 : 0;
    }
    [$rows,$page,$pages] = paginated($from,$args,PRODUCT_FIELDS,'p.id DESC');
    heading($inventory?'Inventory':'Products');
    if (!$inventory): ?><div class="actions"><a class="button primary" href="<?= e(url('admin-product')) ?>"><?= icon('plus') ?> Add product</a>
<a class="button" href="<?= e(url($route,['view'=>$grid?'table':'grid'] + array_filter($_GET,'is_string'))) ?>"><?= icon($grid?'list':'layout-grid') ?> <?= $grid?'Table view':'Grid view' ?></a></div><?php endif; ?>
<form class="glass filters"><input type="hidden" name="page" value="<?= $route ?>"><input type="hidden" name="view" value="<?= $grid?'grid':'table' ?>">
<label>Search<input name="q" maxlength="100" value="<?= e($q) ?>"></label><label>Category<select name="category"><option value="">All categories</option>
<?php foreach (query('SELECT id,name FROM categories ORDER BY name')->fetchAll() as $row): ?><option value="<?= e($row['id']) ?>" <?= $category === (int)$row['id']?'selected':'' ?>><?= e($row['name']) ?></option><?php endforeach; ?></select></label>
<label>Stock<select name="stock"><?php foreach ([''=>'All stock','low'=>'Low stock','out'=>'Out of stock','ok'=>'Healthy stock'] as $key=>$label): ?><option value="<?= $key ?>" <?= $stock===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
<label>Visibility<select name="status"><?php foreach ([''=>'All products','active'=>'Active','archived'=>'Archived'] as $key=>$label): ?><option value="<?= $key ?>" <?= $status===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label><button class="button primary">Apply filters</button></form>
<?php if (!$rows) {
        emptyState('No products found','Try changing the filters.',$route,'Clear filters');
    } elseif ($grid) { ?>
<div class="product-grid"><?php foreach ($rows as $row): ?><article class="product-card glass"><div class="product-picture"><img src="<?= e(imageUrl($row['image'])) ?>" alt="" loading="lazy" width="640" height="480"></div><div class="product-content"><p class="muted"><?= e($row['category']) ?> · <?= $row['active']?'Active':'Archived' ?></p><h3><?= e($row['name']) ?></h3><p><?= money($row['price']) ?> · <?= e($row['stock']) ?> units</p><a class="button" href="<?= e(url('admin-product',['id'=>$row['id']])) ?>">Edit product</a></div></article><?php endforeach; ?></div>
<?php } else { ?><div class="glass panel table-responsive"><table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Manage</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><span class="table-product"><img src="<?= e(imageUrl($row['image'])) ?>" alt="" loading="lazy" width="44" height="44"><?= e($row['name']) ?></span></td><td><?= e($row['category']) ?></td><td><?= money($row['price']) ?></td><td><?= e($row['stock']) ?> · <?= badge(stockLabel((int)$row['stock'])) ?></td><td><?= $row['active']?'Active':'Archived' ?></td>
<td><?php if ($inventory): ?><form method="post" action="<?= e(url($route)) ?>" class="inline-form"><?= csrf() ?><input type="hidden" name="id" value="<?= e($row['id']) ?>"><input type="number" name="stock" min="0" max="1000000" value="<?= e($row['stock']) ?>" aria-label="Stock for <?= e($row['name']) ?>" required><button class="button small">Save stock</button></form>
<?php else: ?><a href="<?= e(url('admin-product',['id'=>$row['id']])) ?>">Edit product</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php }
    pagination($route,$page,$pages);
}

function adminProductForm(int $id): void
{
    $product = $id ? query('SELECT '.PRODUCT_FIELDS.' '.PRODUCT_FROM.' WHERE p.id=?',[$id])->fetch() : [];
    if ($id && !$product) throw new InputError('Product could not be found.');
    $categories = query('SELECT id,name,active FROM categories ORDER BY name')->fetchAll();
    heading($id?'Edit product':'Add product');
    ?><div class="split"><section class="glass panel"><form method="post" enctype="multipart/form-data" action="<?= e(url('admin-product',['id'=>$id])) ?>" data-busy><?= csrf() ?>
<?php fieldView('name','Product name',input($_POST,'name',$product['name']??''),'text',['maxlength'=>150,'required'=>'required']); ?>
<label class="field">Category<select name="category" required><option value="">Select category</option><?php foreach ($categories as $row): ?><option value="<?= e($row['id']) ?>" <?= (int)input($_POST,'category',(string)($product['category_id']??0))===(int)$row['id']?'selected':'' ?>><?= e($row['name']) ?><?= $row['active']?'':' (inactive)' ?></option><?php endforeach; ?></select></label>
<label class="field">Description<textarea name="description" maxlength="5000" rows="4" required><?= e(input($_POST,'description',$product['description']??'')) ?></textarea></label>
<?php fieldView('price','Price (PHP)',input($_POST,'price',(string)($product['price']??'')),'number',['min'=>'0.01','max'=>'99999999.99','step'=>'0.01','required'=>'required']);
    fieldView('stock','Stock quantity',input($_POST,'stock',(string)($product['stock']??0)),'number',['min'=>0,'max'=>1000000,'required'=>'required']); ?>
<label class="field">Product image<input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input><small>JPEG, PNG or WebP, up to 5 MB.</small></label>
<label class="checkbox-line"><input type="checkbox" name="active" value="1" <?= ($_POST ? input($_POST,'active')==='1' : ($product['active']??1))?'checked':'' ?>> Active product</label>
<label class="checkbox-line"><input type="checkbox" name="featured" value="1" <?= ($_POST ? input($_POST,'featured')==='1' : ($product['featured']??0))?'checked':'' ?>> Feature on storefront</label><button class="button primary">Save product</button></form></section>
<aside class="glass panel summary"><h2>Image preview</h2><div class="product-picture"><img data-image-preview src="<?= e(imageUrl($product['image']??'')) ?>" alt="Product preview" width="640" height="480"></div>
<?php if ($id): ?><p class="muted">Created <?= e($product['created_at']) ?><br>Updated <?= e($product['updated_at']) ?></p>
<?php if ($product['active']): ?><form method="post" action="<?= e(url('admin-product',['id'=>$id])) ?>" data-confirm="Archive this product and remove it from the store?"><?= csrf() ?><button class="button danger" name="action" value="archive">Archive product</button></form><?php endif; endif; ?></aside></div><?php
}

function adminCategories(): void
{
    $id = (int)input($_GET,'id');
    $category = $id ? query('SELECT id,name,description,active FROM categories WHERE id=?',[$id])->fetch() : [];
    if ($id && !$category) throw new InputError('Category could not be found.');
    [$rows,$page,$pages] = paginated('FROM categories c',[],
        'c.id,c.name,c.description,c.active,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) product_count','c.name,c.id');
    heading('Categories');
    ?><div class="split"><section class="glass panel table-responsive"><table><thead><tr><th>Category</th><th>Products</th><th>Status</th><th>Manage</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><strong><?= e($row['name']) ?></strong><br><small><?= e($row['description']) ?></small></td><td><?= e($row['product_count']) ?></td><td><?= $row['active']?'Active':'Inactive' ?></td><td><a href="<?= e(url('admin-categories',['id'=>$row['id']])) ?>">Edit</a>
<?php if (!$row['product_count']): ?><form method="post" action="<?= e(url('admin-categories',['id'=>$row['id']])) ?>" data-confirm="Delete this category?"><?= csrf() ?><button class="quiet danger" name="action" value="delete">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table><?php if (!$rows): ?><p>No categories yet.</p><?php endif; ?></section>
<aside class="glass panel summary"><h2><?= $id?'Edit category':'Add category' ?></h2><form method="post" action="<?= e(url('admin-categories',['id'=>$id])) ?>"><?= csrf() ?>
<?php fieldView('name','Category name',input($_POST,'name',$category['name']??''),'text',['maxlength'=>100,'required'=>'required']); ?>
<label class="field">Description<textarea name="description" maxlength="500"><?= e(input($_POST,'description',$category['description']??'')) ?></textarea></label>
<label class="checkbox-line"><input type="checkbox" name="active" value="1" <?= ($_POST ? input($_POST,'active')==='1' : ($category['active']??1))?'checked':'' ?>> Active category</label><button class="button primary">Save category</button></form>
<?php if ($id): ?><a class="button" href="<?= e(url('admin-categories')) ?>">Add a category instead</a><?php endif; ?></aside></div><?php
    pagination('admin-categories',$page,$pages);
}

function adminCustomers(): void
{
    $q = mb_substr(trim(input($_GET,'q')),0,100);
    [$rows,$page,$pages] = paginated("FROM users WHERE role='customer' AND (name LIKE ? OR email LIKE ?)",
        ['%'.$q.'%','%'.$q.'%'],'id,name,email,phone,created_at','id DESC');
    heading('Customers');
    ?><form class="glass filters"><input type="hidden" name="page" value="admin-customers"><label>Search<input name="q" value="<?= e($q) ?>" placeholder="Name or email" maxlength="100"></label><button class="button primary">Search</button></form>
<div class="glass panel table-responsive"><table><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>History</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><?= e($row['name']) ?></td><td><?= e($row['email']) ?></td><td><?= e($row['phone']) ?></td><td><?= e($row['created_at']) ?></td><td><a href="<?= e(url('admin-orders',['customer'=>$row['id']])) ?>">View orders</a></td></tr><?php endforeach; ?></tbody></table>
<?php if (!$rows): ?><p>No customers found.</p><?php endif; ?></div><?php pagination('admin-customers',$page,$pages);
}
