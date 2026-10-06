<?php
// app/login.php  --  POINT 1 injection point.
// Concatenated auth query + echoed SQL error are deliberate vulnerabilities.
declare(strict_types=1);
require __DIR__ . '/db.php';
session_start();

if (isset($_SESSION['uid'])) {
    header('Location: dashboard.php');
    exit;
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = (string) ($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    // >>> VULNERABLE QUERY -- the challenge. <<<
    $sql = "SELECT id, username, role, bio FROM users "
         . "WHERE username = '$username' AND password = '$password'";

    try {
        $stmt = $pdo->query($sql);
        $row  = $stmt ? $stmt->fetch() : false;
        if ($row) {
            $_SESSION['uid']      = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role']     = $row['role'];
            $_SESSION['bio']      = $row['bio'];
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Those credentials were not accepted.';
    } catch (PDOException $e) {
        $error = 'SQL error: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CyberPaw Audit Console</title>
    <link rel="stylesheet" href="assets/auth.css">
</head>
<body>
<div class="login-container">
    <div class="login-card">

        <div class="login-header">
            <div class="brand">
                <svg class="brand-mark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <circle cx="6.5" cy="9" r="2"/><circle cx="11" cy="6.4" r="2.1"/>
                    <circle cx="16" cy="6.8" r="2"/><circle cx="19" cy="11" r="1.8"/>
                    <path d="M12.3 11.3c-2.9-.5-5.4 1.3-6 3.6-.5 1.9.9 3 2.6 2.8.9-.1 1.6-.6 2.6-.7 1-.1 1.8.3 2.7.3 1.7.1 2.8-1.2 2.4-3-.4-2-1.9-2.8-4.3-3z"/>
                </svg>
                <div>
                    <div class="brand-name">CyberPaw</div>
                    <div class="brand-sub">AUDIT CONSOLE</div>
                </div>
            </div>
            <p class="auth-tagline">Sign in to access the audit log.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="server-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form class="login-form" method="post" action="login.php" novalidate>
            <div class="form-group">
                <label for="username">Username</label>
                <div class="input-wrapper">
                    <input type="text" id="username" name="username" autocomplete="username"
                           value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrapper password-wrapper">
                    <input type="password" id="password" name="password" autocomplete="current-password">
                    <button type="button" class="password-toggle" id="passwordToggle" aria-label="Show password"></button>
                </div>
            </div>

            <button type="submit" class="login-btn">Sign in</button>
        </form>

        <div class="auth-foot">node: audit-01 &nbsp;|&nbsp; region: internal &nbsp;|&nbsp; status: online</div>

    </div>
</div>
<script src="assets/auth.js"></script>
</body>
</html>
