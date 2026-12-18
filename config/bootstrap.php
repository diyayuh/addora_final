<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const STATUSES = ['Pending', 'Processing', 'Completed', 'Cancelled'];
const LOW_STOCK = 5;

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('X-Frame-Options: DENY');
    header('Cache-Control: no-store');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
    ]);
    session_start();
}

final class InputError extends RuntimeException {}

function db(): PDO
{
    static $pdo;
    return $pdo ??= new PDO(
        getenv('ADDORA_DSN') ?: 'mysql:host=127.0.0.1;dbname=addora_v2;charset=utf8mb4',
        getenv('ADDORA_DB_USER') ?: 'root',
        getenv('ADDORA_DB_PASSWORD') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
}

function query(string $sql, array $args = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement;
}

function transaction(callable $work): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $work();
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $data, string $key, string $default = ''): string
{
    return isset($data[$key]) && is_string($data[$key]) ? $data[$key] : $default;
}

function field(string $key, string $label, int $max, bool $required = true): string
{
    $value = trim(input($_POST, $key));
    if (($required && $value === '') || mb_strlen($value) > $max) {
        throw new InputError("$label must " . ($required ? 'be provided and ' : '') . "use at most $max characters.");
    }
    return $value;
}

function integer(mixed $value, string $label, int $minimum = 1, int $maximum = 1000000): int
{
    $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimum, 'max_range' => $maximum]]);
    if ($number === false) {
        throw new InputError("$label must be a whole number from $minimum to $maximum.");
    }
    return $number;
}

function emailField(): string
{
    $email = strtolower(field('email', 'Email', 254));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InputError('Enter a valid email address.');
    }
    return $email;
}

function newPassword(): string
{
    $password = input($_POST, 'password');
    if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new InputError('Password must contain 12 to 72 bytes.');
    }
    if ($password !== input($_POST, 'confirm')) {
        throw new InputError('Password confirmation must match.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function url(string $page = 'home', array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function go(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params), true, 303);
    exit;
}

function me(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireRole(string $role): int
{
    $user = me();
    if (!$user) {
        go('login');
    }
    if ($user['role'] !== $role) {
        http_response_code(403);
        throw new InputError('You do not have access to this page.');
    }
    return $user['id'];
}

function token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(token()) . '">';
}

function verifyCsrf(): void
{
    if (!hash_equals(token(), input($_POST, 'csrf'))) {
        http_response_code(403);
        throw new InputError('Your form expired. Refresh the page and try again.');
    }
}

function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function money(mixed $value): string
{
    return '₱' . number_format((float)$value, 2);
}

function cents(string $value): int
{
    [$whole, $decimal] = array_pad(explode('.', $value, 2), 2, '');
    return (int)$whole * 100 + (int)str_pad($decimal, 2, '0');
}

function decimal(int $amount): string
{
    return intdiv($amount, 100) . '.' . str_pad((string)($amount % 100), 2, '0', STR_PAD_LEFT);
}

function paginated(string $from, array $args, string $columns, string $order, int $size = 12): array
{
    $count = (int)query('SELECT COUNT(*) ' . $from, $args)->fetchColumn();
    $pages = max(1, (int)ceil($count / $size));
    $page = min($pages, max(1, (int)input($_GET, 'p', '1')));
    $offset = ($page - 1) * $size;
    $rows = query("SELECT $columns $from ORDER BY $order LIMIT $size OFFSET $offset", $args)->fetchAll();
    return [$rows, $page, $pages];
}
