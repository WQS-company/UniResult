<?php
/**
 * /includes/db.php
 * ─────────────────────────────────────────────────────────────────────────
 * FUD Academic Result SMS Portal — Database Bootstrap
 *
 * On every request this file:
 *   1. Loads the Migrator engine.
 *   2. Creates the `fud_sms_portal` database if it does not exist yet.
 *   3. Runs any pending migrations automatically (idempotent — safe to call
 *      on every request because already-run migrations are skipped).
 *   4. Exposes $pdo for the rest of the application.
 * ─────────────────────────────────────────────────────────────────────────
 */

// ── Connection parameters (update for cPanel / production) ──────────────
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'fud_sms_portal');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');

// ── Load migration engine ────────────────────────────────────────────────
require_once __DIR__ . '/../database/Migrator.php';

// ── Run pending migrations (silent in production) ────────────────────────
try {
    $migrator = new Migrator(DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_PORT);
    $result   = $migrator->migrate();

    // Grab the already-open connection so we don't open a second one
    $pdo = $migrator->getPdo();

    // Optional: log migration activity only when something actually ran
    if ($result['ran'] > 0) {
        error_log("[FUD Migrator] Ran {$result['ran']} migration(s) successfully.");
    }
    if ($result['errors'] > 0) {
        error_log("[FUD Migrator] {$result['errors']} migration(s) failed — check logs.");
    }

} catch (Throwable $e) {
    error_log("[FUD Migrator] Fatal: " . $e->getMessage());
    die(
        "<div style='font-family:sans-serif;padding:40px;background:#0b1a10;color:#f8f9fa;'>" .
        "<h2 style='color:#C9A227'>⚠ FUD Portal — Database Error</h2>" .
        "<p>Could not connect to or initialise the database.</p>" .
        "<p><strong>Check:</strong> Is MySQL running? Are the credentials in <code>includes/db.php</code> correct?</p>" .
        "<pre style='background:#1a2e1e;padding:16px;border-radius:8px;color:#ff6b6b;overflow:auto'>" .
        htmlspecialchars($e->getMessage()) .
        "</pre>" .
        "<p><a href='../database/migrate.php' style='color:#C9A227'>→ Open Migration Runner</a></p>" .
        "</div>"
    );
}
