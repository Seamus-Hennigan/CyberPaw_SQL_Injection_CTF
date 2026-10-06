<?php
// app/logs.php -- POINT 2 injection point (Audit Log Viewer).
// Search term concatenated into WHERE ... LIKE, SQL error echoed. 4 columns.
// Intended: %' UNION SELECT cfg_key, cfg_value, 'x', 'y' FROM app_config-- -
// Default (no search) shows all logs.
declare(strict_types=1);
require __DIR__ . '/db.php';
session_start();

if (!isset($_SESSION['uid'])) {
    header('Location: login.php');
    exit;
}

$username = (string) ($_SESSION['username'] ?? '');
$role     = (string) ($_SESSION['role'] ?? '');
$bio      = (string) ($_SESSION['bio'] ?? '');

$search = (string) ($_GET['q'] ?? '');
$rows   = [];
$error  = '';

// >>> VULNERABLE QUERY -- 4 columns, LIKE concatenation. <<<
$sql = "SELECT ts, level, source, message FROM logs "
     . "WHERE message LIKE '%$search%' ORDER BY ts DESC";
try {
    $stmt = $pdo->query($sql);
    $rows = $stmt ? $stmt->fetchAll() : [];
} catch (PDOException $e) {
    $error = 'SQL error: ' . $e->getMessage();
}

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function paw_svg(): string {
    return '<svg class="brand-mark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
         . '<circle cx="6.5" cy="9" r="2"/><circle cx="11" cy="6.4" r="2.1"/>'
         . '<circle cx="16" cy="6.8" r="2"/><circle cx="19" cy="11" r="1.8"/>'
         . '<path d="M12.3 11.3c-2.9-.5-5.4 1.3-6 3.6-.5 1.9.9 3 2.6 2.8.9-.1 1.6-.6 2.6-.7 1-.1 1.8.3 2.7.3 1.7.1 2.8-1.2 2.4-3-.4-2-1.9-2.8-4.3-3z"/></svg>';
}
function lvl_class(string $lvl): string {
    $l = strtolower(trim($lvl));
    return in_array($l, ['info','warn','error'], true) ? "lvl lvl-$l" : 'lvl';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log Viewer · CyberPaw</title>
    <link rel="stylesheet" href="assets/auth.css">
</head>
<body>
<div class="page">
    <header class="topbar">
        <a href="dashboard.php" class="brand brand-link" title="Back to dashboard">
            <?= paw_svg() ?>
            <div><div class="brand-name">CyberPaw</div><div class="brand-sub">AUDIT LOG VIEWER</div></div>
        </a>
        <div class="topbar-right">
            <button class="user-chip" id="profileBtn" type="button" title="View your profile">
                <span class="user-name"><?= e($username) ?></span>
                <span class="role-pill"><?= e($role) ?></span>
            </button>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Log out</a>
        </div>
    </header>

    <main class="content">
        <form class="search-form" method="get" action="logs.php">
            <div class="search-shell">
                <span class="search-prompt">&rsaquo;</span>
                <input class="search-input" type="text" name="q" autocomplete="off"
                       placeholder="filter the event log — e.g. login success, ERROR, cron"
                       value="<?= e($search) ?>">
            </div>
            <button class="btn" type="submit">Run</button>
        </form>

        <?php if ($error !== ''): ?>
            <div class="server-error" role="alert"><?= e($error) ?></div>
        <?php else: ?>
            <p class="result-meta">
                <?php if ($search === ''): ?>
                    showing all <?= count($rows) ?> log entries
                <?php else: ?>
                    <?= count($rows) ?> match(es) for "<?= e($search) ?>"
                <?php endif; ?>
            </p>
            <div class="table-scroll">
                <table class="log-table">
                    <thead>
                        <tr><th>TIMESTAMP</th><th>LEVEL</th><th>SOURCE</th><th>MESSAGE</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="col-ts"><?= e((string) $r['ts']) ?></td>
                            <td><span class="<?= lvl_class((string) $r['level']) ?>"><?= e((string) $r['level']) ?></span></td>
                            <td class="col-src"><?= e((string) $r['source']) ?></td>
                            <td class="col-msg"><?= e((string) $r['message']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</div>

<!-- profile modal -->
<div class="modal-overlay" id="profileModal" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="pmTitle">
        <div class="modal-head">
            <h2 id="pmTitle">User profile</h2>
            <button class="modal-close" id="profileClose" aria-label="Close profile">&times;</button>
        </div>
        <dl class="kv">
            <div><dt>User</dt><dd><?= e($username) ?></dd></div>
            <div><dt>Role</dt><dd><?= e($role) ?></dd></div>
            <div><dt>Bio</dt><dd><?= e($bio) ?></dd></div>
        </dl>
    </div>
</div>

<script src="assets/auth.js"></script>
</body>
</html>
