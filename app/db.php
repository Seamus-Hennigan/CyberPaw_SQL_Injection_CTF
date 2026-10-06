<?php
// app/db.php
// Single PDO connection, shared by every page. Reads connection details from
// environment variables set in docker-compose.yml (host is the 'db' service,
// NOT localhost/XAMPP).
//
// NOTE: ERRMODE_EXCEPTION is on. Pages catch the exception and -- for this
// challenge -- echo the message to the screen on purpose. That echo is what
// makes error-based SQL injection possible. In a real app you would never do
// that; here it is a deliberate vulnerability.

declare(strict_types=1);

$DB_HOST = getenv('DB_HOST') ?: 'db';
$DB_NAME = getenv('DB_NAME') ?: 'ctf';
$DB_USER = getenv('DB_USER') ?: 'ctf_app';
$DB_PASS = getenv('DB_PASS') ?: 'devpassword';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => true,   // keeps injected SQL behaving like classic mysql_query
];

// The web container can start before MySQL is ready to accept connections.
// Retry a few times so the first page load doesn't just error out.
$pdo = null;
$lastErr = null;
for ($i = 0; $i < 10; $i++) {
    try {
        $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
        break;
    } catch (PDOException $e) {
        $lastErr = $e;
        sleep(1);
    }
}
if ($pdo === null) {
    http_response_code(503);
    exit('Database unavailable: ' . ($lastErr ? $lastErr->getMessage() : 'unknown error'));
}
