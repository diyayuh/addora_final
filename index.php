<?php
declare(strict_types=1);
require __DIR__ . '/config/bootstrap.php';
foreach (['auth','commerce','ui','storefront','customer','admin'] as $module) {
    require __DIR__ . '/includes/' . $module . '.php';
}

$page = input($_GET,'page','home');
$titles = [
    'home'=>'Add What You Adore','catalog'=>'Shop all','product'=>'Product details',
    'login'=>'Sign in','register'=>'Join Addora','cart'=>'Shopping cart','checkout'=>'Checkout',
    'orders'=>'My orders','order'=>'Order details','profile'=>'My account',
    'admin'=>'Store overview','admin-products'=>'Products','admin-product'=>'Product editor',
    'admin-categories'=>'Categories','admin-inventory'=>'Inventory','admin-orders'=>'Orders',
    'admin-order'=>'Order details','admin-customers'=>'Customers',
];
$actions = ['logout','cart-action','checkout-select'];
$admin = str_starts_with($page,'admin');
$fetch = $page === 'cart-action' && ($_SERVER['HTTP_X_ADDORA_FETCH'] ?? '') === '1';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = 0;
$error = '';
$bufferLevel = ob_get_level();

function jsonReply(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}

function findOrder(bool $admin, int $id): array
{
    $ref = input($_GET,'ref');
    $order = query('SELECT id,reference,status,recipient,email,phone,address,total,created_at FROM orders WHERE reference=?'
        . ($admin ? '' : ' AND user_id=?'), $admin ? [$ref] : [$ref,$id])->fetch();
    if (!$order) {
        http_response_code(404);
        throw new InputError('Order could not be found.');
    }
    return $order;
}

try {
    if (!isset($titles[$page]) && !in_array($page,$actions,true)) {
        http_response_code(404);
        throw new InputError('This page could not be found.');
    }
    if ($admin) {
        $id = requireRole('admin');
    }
    if (in_array($page,['cart','checkout','checkout-select','cart-action','orders','order','profile'],true)) {
        if ($fetch && !me()) {
            jsonReply(['redirect'=>url('login')],401);
        }
        $id = requireRole('customer');
    }
    if (in_array($page,['login','register'],true) && me()) {
        go(me()['role'] === 'admin' ? 'admin' : 'home');
    }
    if (!$post && in_array($page,$actions,true)) {
        http_response_code(405);
        header('Allow: POST');
        throw new InputError('Use the corresponding form to perform this action.');
    }
    if ($post) {
        verifyCsrf();
        try {
            switch ($page) {
                case 'login':
                    authenticate();
                case 'register':
                    saveAccount();
                    flash('Account created. Sign in to start shopping.');
                    go('login');
                case 'logout':
                    $_SESSION = [];
                    $cookie = session_get_cookie_params();
                    setcookie(session_name(),'',time()-3600,$cookie['path'],$cookie['domain'],$cookie['secure'],true);
                    session_destroy();
                    go('home');
                case 'cart-action':
                    $action = input($_POST,'action');
                    if (!in_array($action,['add','buy','update','remove'],true)) throw new InputError('Invalid cart action.');
                    mutateCart($id,$action);
                    if ($action === 'buy') {
                        $_SESSION['checkout'] = ['token'=>bin2hex(random_bytes(32)),'items'=>selectedIds([$_POST['product']])];
                        go('checkout');
                    }
                    $message = match ($action) {'add'=>'Added to your cart.','update'=>'Cart quantity updated.',default=>'Item removed.'};
                    if ($fetch) jsonReply(['message'=>$message,'count'=>cartCount($id)]);
                    flash($message);
                    go('cart');
                case 'checkout-select':
                    $_SESSION['checkout'] = ['token'=>bin2hex(random_bytes(32)),'items'=>selectedIds($_POST['items']??null)];
                    go('checkout');
                case 'checkout':
                    $reference = checkout($id);
                    if (hash_equals($_SESSION['checkout']['token']??'',input($_POST,'checkout_token'))) unset($_SESSION['checkout']);
                    flash('Order placed successfully.');
                    go('order',['ref'=>$reference]);
                case 'order':
                case 'admin-order':
                    $ref = input($_GET,'ref');
                    setOrderStatus($ref,input($_POST,'status'),$admin ? null : $id);
                    flash('Order status updated.');
                    go($page,['ref'=>$ref]);
                case 'profile':
                    match (input($_POST,'action')) {
                        'password'=>changePassword($id),
                        'account'=>saveAccount($id),
                        default=>throw new InputError('Invalid profile action.'),
                    };
                    flash('Account updated.');
                    go('profile');
                case 'admin-product':
                    $product = integer(input($_GET,'id','0'),'Product',0,4294967295);
                    if (input($_POST,'action') === 'archive') {
                        if (!$product) throw new InputError('Choose a product to archive.');
                        query('UPDATE products SET active=0 WHERE id=?',[$product]);
                        flash('Product archived.');
                    } else {
                        saveProduct($product);
                        flash('Product saved.');
                    }
                    go('admin-products');
                case 'admin-categories':
                    categorySave(integer(input($_GET,'id','0'),'Category',0,4294967295));
                    flash('Category changes saved.');
                    go('admin-categories');
                case 'admin-inventory':
                    $product = integer($_POST['id']??null,'Product',1,4294967295);
                    $stock = integer($_POST['stock']??null,'Stock',0);
                    query('UPDATE products SET stock=? WHERE id=?',[$stock,$product]);
                    flash('Stock quantity saved.');
                    go('admin-inventory');
                default:
                    http_response_code(405);
                    throw new InputError('This page does not accept form submissions.');
            }
        } catch (InputError $exception) {
            if ($fetch) jsonReply(['message'=>$exception->getMessage()],422);
            $error = $exception->getMessage();
            if (http_response_code() < 400) http_response_code(422);
            if ($page === 'cart-action' || $page === 'checkout-select') $page = 'cart';
        }
    }
    ob_start();
    headerView($titles[$page],$page,$admin);
    if ($error && !in_array($page,['login','register'],true)) {
        echo '<p class="glass panel error" role="alert">' . e($error) . '</p>';
    }
    switch ($page) {
        case 'home': homeView(); break;
        case 'catalog': catalogView(); break;
        case 'login':
        case 'register': authView($page,$error); break;
        case 'product':
            $product = query('SELECT '.PRODUCT_FIELDS.' '.PRODUCT_FROM.' WHERE p.id=? AND '.AVAILABLE,
                [input($_GET,'id')])->fetch();
            if (!$product) {
                http_response_code(404);
                throw new InputError('Product could not be found.');
            }
            productView($product);
            break;
        case 'cart': cartView($id); break;
        case 'checkout': checkoutView($id); break;
        case 'orders': ordersView($id); break;
        case 'admin-orders': ordersView(null); break;
        case 'order':
        case 'admin-order': orderView(findOrder($admin,$id),$admin); break;
        case 'profile': profileView($id); break;
        case 'admin': adminDashboard(); break;
        case 'admin-products': adminProducts(false); break;
        case 'admin-inventory': adminProducts(true); break;
        case 'admin-product': adminProductForm(integer(input($_GET,'id','0'),'Product',0,4294967295)); break;
        case 'admin-categories': adminCategories(); break;
        case 'admin-customers': adminCustomers(); break;
    }
    footerView($admin);
    ob_end_flush();
} catch (Throwable $exception) {
    while (ob_get_level() > $bufferLevel) ob_end_clean();
    if ($exception instanceof InputError) {
        $code = http_response_code() >= 400 ? http_response_code() : 400;
        $message = $exception->getMessage();
    } else {
        $code = 503;
        error_log('Addora request failed: ' . get_class($exception) . ' (' . $exception->getCode() . ')');
        $message = 'Addora could not complete this request. Please try again shortly.';
    }
    if ($fetch) jsonReply(['message'=>$message],$code);
    http_response_code($code);
    ?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Request error · Addora</title><link rel="stylesheet" href="assets/css/app.css">
<main class="wrap"><section class="glass panel empty"><h1><?= e($code) ?></h1><p role="alert"><?= e($message) ?></p><a class="button primary" href="<?= e(url()) ?>">Back to Addora</a></section></main></html><?php
}
