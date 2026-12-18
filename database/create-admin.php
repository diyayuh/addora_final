<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../config/bootstrap.php';
$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
    fwrite(STDERR, "Usage: php database/create-admin.php admin@example.com\n");
    exit(1);
}
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 16 || strlen($password) > 72 || str_contains($password, "\0")) {
    fwrite(STDERR, "Supply a 16–72 byte password through standard input.\n");
    exit(1);
}
try {
    query("INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,'admin')",
        ['Administrator',$email,password_hash($password,PASSWORD_DEFAULT)]);
    echo "Administrator created.\n";
} catch (Throwable) {
    fwrite(STDERR, "Unable to create the administrator. Check the database connection and email uniqueness.\n");
    exit(1);
}
