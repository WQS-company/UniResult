<?php
/**
 * /database/migrate.php
 * ─────────────────────────────────────────────────────────────────────────
 * FUD Academic Result SMS Portal — Web Migration Runner
 *
 * Access: http://localhost/dashboard/UniResult/database/migrate.php
 *
 * Actions (via POST ?action=...):
 *   migrate   — Run all pending migrations
 *   rollback  — Roll back the last migration
 *   status    — Show migration status table (default view)
 *   reset     — Drop DB and re-run everything from scratch (DANGER)
 * ─────────────────────────────────────────────────────────────────────────
 */

require_once __DIR__ . '/Migrator.php';

// ── DB credentials (mirrors includes/db.php) ─────────────────────────────
$host   = '127.0.0.1';
$dbName = 'fud_sms_portal';
$user   = 'root';
$pass   = '';
$port   = '3306';

$migrator = new Migrator($host, $dbName, $user, $pass, $port);

// ── Handle POST actions ───────────────────────────────────────────────────
$action   = $_POST['action'] ?? 'status';
$result   = null;
$ranCount = 0;
$errCount = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($action) {
        case 'migrate':
            $result   = $migrator->migrate();
            $ranCount = $result['ran'];
            $errCount = $result['errors'];
            break;

        case 'rollback':
            $steps = (int) ($_POST['steps'] ?? 1);
            $steps = max(1, min($steps, 20));
            $ranCount = $migrator->rollback($steps);
            break;

        case 'reset':
            // Drop the entire database then re-run
            try {
                $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
                $tmp = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $tmp->exec("DROP DATABASE IF EXISTS `{$dbName}`");
                $migrator2 = new Migrator($host, $dbName, $user, $pass, $port);
                $result    = $migrator2->migrate();
                $ranCount  = $result['ran'];
                $errCount  = $result['errors'];
                // Merge logs
                foreach ($migrator2->log as $entry) {
                    $migrator->log[] = $entry;
                }
                array_unshift($migrator->log, ['level' => 'warn', 'msg' => '⚠ Database was dropped and rebuilt from scratch.']);
            } catch (Throwable $e) {
                $migrator->log[] = ['level' => 'error', 'msg' => '✘ Reset failed: ' . $e->getMessage()];
                $errCount++;
            }
            break;
    }
}

// ── Fetch status for display ──────────────────────────────────────────────
try {
    $statusList = $migrator->status();
} catch (Throwable $e) {
    $statusList = [];
    $migrator->log[] = ['level' => 'error', 'msg' => $e->getMessage()];
}

$totalMigrations = count($statusList);
$totalRan        = count(array_filter($statusList, fn($m) => $m['status'] === 'ran'));
$totalPending    = $totalMigrations - $totalRan;

// ── Helpers ───────────────────────────────────────────────────────────────
function levelColor(string $level): string {
    return match($level) {
        'success' => '#22c55e',
        'error'   => '#ef4444',
        'warn'    => '#f59e0b',
        default   => '#94a3b8',
    };
}
function levelIcon(string $level): string {
    return match($level) {
        'success' => '✔',
        'error'   => '✘',
        'warn'    => '⚠',
        default   => 'ℹ',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FUD Database Migration Runner</title>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --green:      #006633;
    --green-dark: #004d26;
    --green-glow: rgba(0,102,51,.25);
    --gold:       #C9A227;
    --gold-dark:  #a8841f;
    --gold-glow:  rgba(201,162,39,.25);
    --bg:         #0b1a10;
    --surface:    #111f16;
    --surface2:   #192b1e;
    --border:     rgba(255,255,255,.08);
    --text:       #e2e8f0;
    --muted:      #64748b;
    --success:    #22c55e;
    --danger:     #ef4444;
    --warning:    #f59e0b;
    --info:       #38bdf8;
    --radius:     12px;
  }

  body {
    font-family: 'Outfit', sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    padding: 0 0 60px;
  }

  /* ── Header ── */
  .mig-header {
    background: linear-gradient(135deg, var(--green-dark) 0%, #0b1a10 100%);
    border-bottom: 1px solid var(--border);
    padding: 28px 40px;
    display: flex;
    align-items: center;
    gap: 20px;
  }
  .mig-logo {
    width: 52px; height: 52px;
    background: var(--green);
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 1.1rem; color: var(--gold);
    border: 2px solid var(--gold);
    flex-shrink: 0;
    box-shadow: 0 0 20px var(--green-glow);
  }
  .mig-header h1 { font-size: 1.45rem; font-weight: 700; color: #fff; }
  .mig-header p  { font-size: .85rem; color: var(--muted); margin-top: 2px; }
  .mig-header-back {
    margin-left: auto;
    text-decoration: none;
    color: var(--gold);
    font-size: .85rem;
    font-weight: 500;
    opacity: .8;
    transition: opacity .2s;
  }
  .mig-header-back:hover { opacity: 1; }

  /* ── Layout ── */
  .mig-container { max-width: 1100px; margin: 0 auto; padding: 36px 24px 0; }

  /* ── Stat Cards ── */
  .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 32px; }
  .stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px 24px;
    position: relative;
    overflow: hidden;
    transition: transform .2s;
  }
  .stat-card::before {
    content: '';
    position: absolute; top: 0; left: 0; right: 0;
    height: 3px;
    border-radius: var(--radius) var(--radius) 0 0;
  }
  .stat-card.total::before    { background: var(--info); }
  .stat-card.ran::before      { background: var(--success); }
  .stat-card.pending::before  { background: var(--warning); }
  .stat-card.db::before       { background: var(--gold); }
  .stat-value { font-size: 2.2rem; font-weight: 800; line-height: 1; margin-bottom: 6px; }
  .stat-card.total   .stat-value { color: var(--info); }
  .stat-card.ran     .stat-value { color: var(--success); }
  .stat-card.pending .stat-value { color: var(--warning); }
  .stat-card.db      .stat-value { color: var(--gold); }
  .stat-label { font-size: .82rem; color: var(--muted); font-weight: 500; }

  /* ── Action Buttons ── */
  .actions-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 28px;
    align-items: center;
  }
  .btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 22px;
    border-radius: 10px;
    font-family: 'Outfit', sans-serif;
    font-size: .9rem;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: all .2s;
    text-decoration: none;
  }
  .btn-primary {
    background: var(--green);
    color: #fff;
    box-shadow: 0 4px 15px var(--green-glow);
  }
  .btn-primary:hover { background: #007a3d; transform: translateY(-2px); box-shadow: 0 8px 20px var(--green-glow); }
  .btn-gold {
    background: var(--gold);
    color: #0b1a10;
    box-shadow: 0 4px 15px var(--gold-glow);
  }
  .btn-gold:hover { background: var(--gold-dark); transform: translateY(-2px); }
  .btn-danger {
    background: transparent;
    color: var(--danger);
    border: 1px solid var(--danger);
  }
  .btn-danger:hover { background: rgba(239,68,68,.1); transform: translateY(-2px); }
  .btn-muted {
    background: var(--surface2);
    color: var(--muted);
    border: 1px solid var(--border);
  }
  .btn-muted:hover { color: var(--text); border-color: rgba(255,255,255,.2); }

  .rollback-form { display: flex; align-items: center; gap: 8px; }
  .rollback-form input[type=number] {
    width: 60px;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 8px;
    color: var(--text);
    padding: 11px 10px;
    font-family: 'Outfit', sans-serif;
    font-size: .9rem;
    text-align: center;
  }

  /* ── Section Title ── */
  .section-title {
    font-size: 1rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 14px;
    display: flex; align-items: center; gap: 10px;
  }
  .section-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
  }

  /* ── Log Output ── */
  .log-panel {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 20px 24px;
    margin-bottom: 28px;
    font-family: 'JetBrains Mono', monospace;
    font-size: .82rem;
    max-height: 340px;
    overflow-y: auto;
  }
  .log-line {
    padding: 5px 0;
    border-bottom: 1px solid rgba(255,255,255,.04);
    display: flex;
    gap: 10px;
    align-items: flex-start;
  }
  .log-line:last-child { border-bottom: none; }
  .log-icon { flex-shrink: 0; width: 18px; }
  .log-empty { color: var(--muted); font-style: italic; }

  /* ── Migration Status Table ── */
  .mig-table-wrap {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
  }
  .mig-table {
    width: 100%;
    border-collapse: collapse;
    font-size: .88rem;
  }
  .mig-table thead {
    background: var(--surface2);
    border-bottom: 1px solid var(--border);
  }
  .mig-table th {
    padding: 14px 18px;
    text-align: left;
    font-weight: 600;
    font-size: .78rem;
    letter-spacing: .05em;
    text-transform: uppercase;
    color: var(--muted);
  }
  .mig-table td {
    padding: 14px 18px;
    border-bottom: 1px solid var(--border);
    vertical-align: middle;
  }
  .mig-table tr:last-child td { border-bottom: none; }
  .mig-table tr:hover td { background: rgba(255,255,255,.025); }
  .mig-name { font-family: 'JetBrains Mono', monospace; font-size: .82rem; color: #cbd5e1; }
  .mig-desc { color: var(--muted); font-size: .82rem; }

  .badge {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 4px 10px;
    border-radius: 50px;
    font-size: .75rem;
    font-weight: 600;
  }
  .badge-success { background: rgba(34,197,94,.15); color: var(--success); }
  .badge-warning { background: rgba(245,158,11,.15); color: var(--warning); }
  .badge-dot { width: 6px; height: 6px; border-radius: 50%; background: currentColor; }

  /* ── Danger Zone ── */
  .danger-zone {
    margin-top: 32px;
    border: 1px solid rgba(239,68,68,.25);
    border-radius: var(--radius);
    padding: 20px 24px;
    background: rgba(239,68,68,.04);
  }
  .danger-zone h3 { color: var(--danger); font-size: .95rem; margin-bottom: 8px; }
  .danger-zone p  { color: var(--muted); font-size: .82rem; margin-bottom: 14px; }

  /* ── Responsive ── */
  @media (max-width: 640px) {
    .mig-header { padding: 20px; }
    .mig-container { padding: 20px 16px 0; }
    .actions-bar { flex-direction: column; align-items: flex-start; }
  }
</style>
</head>
<body>

<!-- Header -->
<div class="mig-header">
  <div class="mig-logo">FUD</div>
  <div>
    <h1>Database Migration Runner</h1>
    <p>Federal University Dutse — Academic Result SMS Portal</p>
  </div>
  <a class="mig-header-back" href="../index.php">← Back to Portal</a>
</div>

<div class="mig-container">

  <!-- Stat Cards -->
  <div class="stats-row">
    <div class="stat-card total">
      <div class="stat-value"><?= $totalMigrations ?></div>
      <div class="stat-label">Total Migrations</div>
    </div>
    <div class="stat-card ran">
      <div class="stat-value"><?= $totalRan ?></div>
      <div class="stat-label">Already Ran</div>
    </div>
    <div class="stat-card pending">
      <div class="stat-value"><?= $totalPending ?></div>
      <div class="stat-label">Pending</div>
    </div>
    <div class="stat-card db">
      <div class="stat-value" style="font-size:1.1rem;padding-top:6px;"><?= htmlspecialchars($dbName) ?></div>
      <div class="stat-label">Database Name</div>
    </div>
  </div>

  <!-- Action Buttons -->
  <div class="actions-bar">

    <!-- Migrate -->
    <form method="POST">
      <input type="hidden" name="action" value="migrate">
      <button type="submit" class="btn btn-primary">
        <span>▶</span> Run Migrations
      </button>
    </form>

    <!-- Rollback -->
    <form method="POST" class="rollback-form">
      <input type="hidden" name="action" value="rollback">
      <input type="number" name="steps" value="1" min="1" max="20" title="Number of steps to roll back">
      <button type="submit" class="btn btn-gold">↩ Rollback</button>
    </form>

    <!-- Status refresh -->
    <a href="migrate.php" class="btn btn-muted">⟳ Refresh Status</a>

    <!-- Admin Portal link -->
    <a href="../admin/login.php" class="btn btn-muted" style="margin-left:auto;">Admin Portal →</a>
  </div>

  <!-- Log output (only when something ran) -->
  <?php if (!empty($migrator->log)): ?>
  <p class="section-title">Output Log</p>
  <div class="log-panel">
    <?php foreach ($migrator->log as $entry): ?>
    <div class="log-line" style="color: <?= levelColor($entry['level']) ?>">
      <span class="log-icon"><?= levelIcon($entry['level']) ?></span>
      <span><?= htmlspecialchars($entry['msg']) ?></span>
    </div>
    <?php endforeach; ?>

    <?php if ($action === 'migrate' && $ranCount === 0 && $errCount === 0): ?>
    <div class="log-line">
      <span class="log-icon" style="color:var(--success)">✔</span>
      <span style="color:var(--success)">Database is already fully up to date. Nothing to run.</span>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- Migration Status Table -->
  <p class="section-title">Migration Status</p>
  <div class="mig-table-wrap">
    <table class="mig-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Migration Name</th>
          <th>Description</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($statusList)): ?>
        <tr>
          <td colspan="4" style="text-align:center;color:var(--muted);padding:30px;">
            No migration files found in <code>database/migrations/</code>
          </td>
        </tr>
        <?php else: ?>
        <?php foreach ($statusList as $i => $m): ?>
        <tr>
          <td style="color:var(--muted);font-family:'JetBrains Mono',monospace;font-size:.78rem;">
            <?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?>
          </td>
          <td class="mig-name"><?= htmlspecialchars($m['name']) ?></td>
          <td class="mig-desc"><?= htmlspecialchars($m['desc']) ?></td>
          <td>
            <?php if ($m['status'] === 'ran'): ?>
            <span class="badge badge-success">
              <span class="badge-dot"></span> Ran
            </span>
            <?php else: ?>
            <span class="badge badge-warning">
              <span class="badge-dot"></span> Pending
            </span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Danger Zone -->
  <div class="danger-zone">
    <h3>⚠ Danger Zone</h3>
    <p>
      <strong>Reset Database</strong> — Drops the entire <code><?= htmlspecialchars($dbName) ?></code> database and
      re-runs all migrations from scratch. <em>All existing data will be permanently deleted.</em>
      Only use this during development/testing.
    </p>
    <form method="POST" onsubmit="return confirm('DANGER: This will DELETE all data and rebuild the database from scratch.\n\nAre you absolutely sure?');">
      <input type="hidden" name="action" value="reset">
      <button type="submit" class="btn btn-danger">💣 Reset &amp; Rebuild Database</button>
    </form>
  </div>

</div><!-- /container -->

<script>
  // Auto-scroll log panel to bottom
  document.querySelectorAll('.log-panel').forEach(el => el.scrollTop = el.scrollHeight);
</script>
</body>
</html>
