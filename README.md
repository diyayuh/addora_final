# Addora: A Web-Based E-Commerce Product Catalog with Shopping Cart and Simulated Checkout System

**Add What You Adore.** The name combines *add* and *adore*. Addora is a single-store general merchandise catalog with a persistent shopping cart, inventory management, and simulated cash-on-delivery checkout. Prices are in Philippine pesos.

## Run with XAMPP

1. Place the project in XAMPP’s `htdocs/addora` directory and start Apache and MySQL in the XAMPP Control Panel.
2. Import [database/addora_v2.sql](database/addora_v2.sql) once with phpMyAdmin. It creates `addora_v2` and seeds nine categories and nine products.
3. Use PHP 8.1+ with PDO MySQL and mbstring. Enable GD with WebP support for product uploads. Ensure Apache can write to `uploads/products` and honors the project’s `.htaccess` files.
4. Open [http://localhost/addora/](http://localhost/addora/) and register a customer account. Use the same path on the configured Apache port if yours differs.

The local default connects to `127.0.0.1` with XAMPP’s default database user. To override this, set `ADDORA_DSN`, `ADDORA_DB_USER`, and `ADDORA_DB_PASSWORD` in the PHP/Apache environment. For example, the DSN can be `mysql:host=127.0.0.1;port=3306;dbname=addora_v2;charset=utf8mb4`. For shared deployments, use a dedicated database account with SELECT, INSERT, UPDATE, and DELETE privileges on this database, enable HTTPS, keep secrets outside the document root, and turn off PHP error display. Import the schema with a separate database administration account. The sample product photography is bundled as WebP. Bootstrap, Lucide, and Manrope are CDN-hosted. The primary flows run directly in PHP without a build step.

### Provision the initial administrator

Run the following from the project directory with PHP and the database connection available in your shell. The command uses masked input and supplies the password through standard input. Choose a password of 16–72 bytes.

```powershell
$addoraAdminSecret = Read-Host 'New Addora administrator password' -AsSecureString
try {
    [System.Net.NetworkCredential]::new('', $addoraAdminSecret).Password |
        php database/create-admin.php admin@example.com
} finally {
    Remove-Variable addoraAdminSecret
}
```

Replace the example email with the administrator’s address. The CLI command creates a new account and rejects an existing email. Sign in through the same form as customers to enter the admin portal.

## Features

- **Storefront** — browse featured picks, new arrivals and recommendations, search by product name, filter by category, sort, and open product details. Categories and stock come from the database.
- **Customer** — register, sign in, manage a persistent cart, check out selected lines, view order confirmations and order history, cancel pending orders, and change account details or password.
- **Administrator** — review live sales and inventory metrics, create and archive products, upload product imagery, maintain categories, edit stock, review customers and orders, and process or cancel eligible orders.
- **Order lifecycle** — pending orders can move to processing or cancellation. Administrators can complete or cancel processing orders. Completed and cancelled orders are terminal.

The low-stock threshold is five units. Recommendations show available products with the most stock.

## Database and relationships

| Relationship | Cardinality | Behavior |
| --- | --- | --- |
| Categories → products | 1 to 0..many | Every product has one category. Referenced categories must be reassigned before deletion. |
| Users → cart items | 1 to 0..many | Each cart line has one customer. The user/product pair is the primary key. |
| Products → cart items | 1 to 0..many | Each cart line references one product. |
| Users → orders | 1 to 0..many | Every order belongs to one customer. The order stores delivery contact and address snapshots. |
| Orders → order items | 1 to 1..many at checkout | Each line belongs to one order. The transaction creates the order and its selected lines together. |
| Products → order items | 1 to 0..many | Each line stores a name and unit price snapshot. Archiving preserves historical references. |

`login_limits` stores expiring hashed email and IP buckets independently of user accounts. Monetary values use DECIMAL storage and checkout arithmetic uses integer centavos.

## Security and performance

- Passwords use PHP password hashing and verification. Sign-in regenerates the session ID. Cookies use HttpOnly and SameSite=Lax, with Secure enabled over HTTPS.
- Protected routes enforce role checks and customer order ownership. State changes use POST and CSRF tokens. PDO binds SQL parameters, and templates escape user-provided text.
- Sign-in attempts are limited by email and IP. Product uploads must decode as JPEG, PNG, or WebP and are re-encoded as size-limited WebP files with randomized names. Apache serves only the expected WebP filenames from the upload directory.
- Checkout locks customer and inventory records, calculates current prices, and writes the order, line snapshots, stock deductions, and selected cart deletions in one transaction. A unique checkout token makes retries return the existing order. Cancellation locks the order before restoring inventory.
- Catalog, inventory, customer, and order lists use paginated queries. Database indexes cover common filters and relationships. Product cards lazy-load size-appropriate images. Cart operations use Fetch and update totals in place. CSS includes reduced-motion and opaque glass fallbacks.

## Testing checklist

- [ ] Import the SQL into an empty MariaDB/MySQL instance and provision an admin through the CLI.
- [ ] Register a customer, reject a duplicate email and a mismatched password, sign in and out, change profile and password, and check rate limiting.
- [ ] Verify that customers cannot open admin routes or view or cancel another customer’s order.
- [ ] Search, filter, and sort the catalog. Check empty results, unavailable products, and a quantity above current stock.
- [ ] Add multiple products, update quantities, remove a line and check out a subset. Verify calculated totals and the remaining cart.
- [ ] Lower stock after cart selection, then verify failed checkout rolls back. Resubmit a successful checkout and verify it returns the original order.
- [ ] Cancel a pending order twice and verify stock restores once. Complete another order and verify it cannot be cancelled.
- [ ] Create, edit, and archive products, test image uploads and negative stock, and try deleting a referenced category.
- [ ] Inspect storefront, account, cart and administration screens at 360, 390, 768, 1024, and 1440 CSS pixels. Check keyboard navigation, confirmation dialogs and page overflow.
- [ ] Verify Apache forbids direct requests to the schema and included files, disables directory listing for uploads, and serves valid product images.

