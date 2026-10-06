<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

start_session();

// Already signed in? Skip the form.
if (current_user() !== null) {
    header('Location: dashboard.php');
    exit;
}

$error    = '';
$username    = '';
$notice   = isset($_GET['registered']) ? 'Account created. Sign in below.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Enter both your username and password.';
    } else {
        try {
            $user = find_user_by_username($username);

            // password_verify on a real hash only; the same message either way
            // so the form never reveals which usernames exist.
            if ($user !== null && password_verify($password, $user['password_hash'])) {
                log_in($user, $remember);
                header('Location: dashboard.php');
                exit;
            }

            $error = 'Username or password is incorrect.';
        } catch (PDOException $e) {
            error_log('Login DB error: ' . $e->getMessage());
            $error = 'Could not reach the database. Is MySQL running in XAMPP?';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In</title>
    <link rel="stylesheet" href="assets/auth.css">
</head>
<body>
<div class="login-container">
    <div class="login-card">

        <div class="login-header">
            <h2>Sign In</h2>
            <p>Sign in to your account</p>
        </div>

        <?php if ($notice !== ''): ?>
            <div class="server-notice" role="status">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#2e7d32">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15l-5-5 1.41-1.41L11 14.17l6.59-6.59L19 9l-8 8z"/>
                </svg>
                <span><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="server-error" role="alert">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="#d32f2f">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                </svg>
                <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <form class="login-form" id="loginForm" method="post" action="login.php" novalidate>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <div class="input-wrapper">
                    <input type="text" id="username" name="username" required autocomplete="username"
                           value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="username">Username</label>
                    <div class="input-line"></div>
                    <div class="ripple-container"></div>
                </div>
                <span class="error-message" id="usernameError"></span>
            </div>

            <div class="form-group">
                <div class="input-wrapper password-wrapper">
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                    <label for="password">Password</label>
                    <div class="input-line"></div>
                    <button type="button" class="password-toggle" id="passwordToggle" aria-label="Toggle password visibility">
                        <div class="toggle-ripple"></div>
                        <span class="toggle-icon"></span>
                    </button>
                    <div class="ripple-container"></div>
                </div>
                <span class="error-message" id="passwordError"></span>
            </div>

            <div class="form-options">
                <div class="checkbox-wrapper">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember" class="checkbox-label">
                        <div class="checkbox-material">
                            <div class="checkbox-ripple"></div>
                            <svg class="checkbox-icon" viewBox="0 0 24 24">
                                <path class="checkbox-path" d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                            </svg>
                        </div>
                        Keep me signed in
                    </label>
                </div>
                <a href="forgot-password.php" class="forgot-password">Forgot password?</a>
            </div>

            <button type="submit" class="login-btn material-btn">
                <div class="btn-ripple"></div>
                <span class="btn-text">SIGN IN</span>
                <div class="btn-loader">
                    <svg class="loader-circle" viewBox="0 0 50 50">
                        <circle class="loader-path" cx="25" cy="25" r="12"
                                fill="none" stroke="currentColor" stroke-width="3"/>
                    </svg>
                </div>
            </button>
        </form>

        <div class="signup-link">
            <p>Don't have an account? <a href="register.php" class="create-account">Create account</a></p>
        </div>

    </div><!-- /.login-card -->
</div><!-- /.login-container -->

<script src="assets/auth.js"></script>
</body>
</html>
