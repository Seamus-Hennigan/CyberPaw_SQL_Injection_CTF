<?php
// app/dashboard.php -- formal audit overview. KPI tiles + breakdown + recent
// activity, all from read-only COUNT/GROUP BY queries (constant SQL, not an
// injection point). Profile lives in the modal opened from the username chip.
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

// ---- metrics (constant SQL; safe, read-only) ----
function scalar(PDO $pdo, string $sql) {
    try { $r = $pdo->query($sql)->fetch(); return $r ? reset($r) : null; }
    catch (Throwable $e) { return null; }
}
function rows(PDO $pdo, string $sql): array {
    try { return $pdo->query($sql)->fetchAll(); } catch (Throwable $e) { return []; }
}

$total   = (int) (scalar($pdo, "SELECT COUNT(*) FROM logs") ?? 0);
$errors  = (int) (scalar($pdo, "SELECT COUNT(*) FROM logs WHERE level='ERROR'") ?? 0);
$warns   = (int) (scalar($pdo, "SELECT COUNT(*) FROM logs WHERE level='WARN'") ?? 0);
$users   = (int) (scalar($pdo, "SELECT COUNT(*) FROM users") ?? 0);
$srcCnt  = (int) (scalar($pdo, "SELECT COUNT(DISTINCT source) FROM logs") ?? 0);
$latest  = (string) (scalar($pdo, "SELECT MAX(ts) FROM logs") ?? '—');

$bySource = rows($pdo, "SELECT source, COUNT(*) c FROM logs GROUP BY source ORDER BY c DESC");
$maxSrc   = 0; foreach ($bySource as $r) { $maxSrc = max($maxSrc, (int) $r['c']); }
$recent   = rows($pdo, "SELECT ts, level, source, message FROM logs ORDER BY ts DESC LIMIT 8");

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function lvl_class(string $lvl): string {
    $l = strtolower(trim($lvl));
    return in_array($l, ['info','warn','error'], true) ? "lvl lvl-$l" : 'lvl';
}
function paw_svg(): string {
    return '<svg class="brand-mark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">'
         . '<circle cx="6.5" cy="9" r="2"/><circle cx="11" cy="6.4" r="2.1"/>'
         . '<circle cx="16" cy="6.8" r="2"/><circle cx="19" cy="11" r="1.8"/>'
         . '<path d="M12.3 11.3c-2.9-.5-5.4 1.3-6 3.6-.5 1.9.9 3 2.6 2.8.9-.1 1.6-.6 2.6-.7 1-.1 1.8.3 2.7.3 1.7.1 2.8-1.2 2.4-3-.4-2-1.9-2.8-4.3-3z"/></svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overview · CyberPaw Audit Console</title>
    <link rel="stylesheet" href="assets/auth.css">
</head>
<body>
<div class="page">
    <header class="topbar">
        <a href="dashboard.php" class="brand brand-link" title="Back to dashboard">
            <?= paw_svg() ?>
            <div><div class="brand-name">CyberPaw</div><div class="brand-sub">AUDIT CONSOLE</div></div>
        </a>
        <div class="topbar-right">
            <button class="user-chip" id="profileBtn" type="button" title="View your profile">
                <span class="user-name"><?= e($username) ?></span>
                <span class="role-pill"><?= e($role) ?></span>
            </button>
            <a href="logout.php">Log out</a>
        </div>
    </header>

    <main class="content">
        <div class="dash-head">
            <h1>Audit Overview</h1>
            <span class="dash-asof">last event: <?= e($latest) ?></span>
        </div>

        <div class="kpi-row">
            <div class="kpi k-accent">
                <div class="kpi-value"><?= number_format($total) ?></div>
                <div class="kpi-label">Total events</div>
                <div class="kpi-sub">all sources</div>
            </div>
            <div class="kpi k-error">
                <div class="kpi-value"><?= number_format($errors) ?></div>
                <div class="kpi-label">Errors</div>
                <div class="kpi-sub">needs review</div>
            </div>
            <div class="kpi k-warn">
                <div class="kpi-value"><?= number_format($warns) ?></div>
                <div class="kpi-label">Warnings</div>
                <div class="kpi-sub">monitor</div>
            </div>
            <div class="kpi">
                <div class="kpi-value"><?= number_format($users) ?></div>
                <div class="kpi-label">Directory users</div>
                <div class="kpi-sub">provisioned</div>
            </div>
            <div class="kpi">
                <div class="kpi-value"><?= number_format($srcCnt) ?></div>
                <div class="kpi-label">Log sources</div>
                <div class="kpi-sub">reporting</div>
            </div>
        </div>

        <div class="dash-grid">
            <section class="panel">
                <div class="panel-head"><h2 class="panel-title">Events by source</h2></div>
                <div class="bar-list">
                    <?php foreach ($bySource as $r):
                        $c = (int) $r['c'];
                        $pct = $maxSrc > 0 ? round($c / $maxSrc * 100) : 0; ?>
                        <div class="bar-row">
                            <span class="bar-label"><?= e((string) $r['source']) ?></span>
                            <span class="bar-track"><span class="bar-fill" style="width: <?= $pct ?>%"></span></span>
                            <span class="bar-val"><?= number_format($c) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$bySource): ?><p class="kpi-sub">No data.</p><?php endif; ?>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Recent activity</h2>
                    <a class="panel-link" href="logs.php">View all</a>
                </div>
                <table class="mini-table">
                    <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td class="m-ts"><?= e((string) $r['ts']) ?></td>
                            <td><span class="<?= lvl_class((string) $r['level']) ?>"><?= e((string) $r['level']) ?></span></td>
                            <td class="m-msg"><?= e((string) $r['message']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recent): ?><tr><td class="kpi-sub">No recent events.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </section>
        </div>

        <section class="card">
            <div class="panel-head"><h2 class="panel-title">Audit Log Viewer</h2></div>
            <p style="color:var(--muted);font-size:.9rem;margin:0 0 14px;">Search and review the full system event log.</p>
            <a class="btn" href="logs.php">Open Audit Log Viewer</a>
        </section>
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
